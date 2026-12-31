<?php

namespace App\Jobs;

use App\Models\Module;
use App\Models\ModuleTask;
use App\Services\ModuleCompose;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class DeployModule implements ShouldQueue
{
    use Queueable;

    private ?int $port = null;

    public int $tries = 1;

    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(public int $taskId) {}

    public function handle(ModuleCompose $compose): void
    {
        if (! ModuleTask::whereKey($this->taskId)->where('status', 'queued')->update(['status' => 'running'])) {
            return;
        }
        $task = ModuleTask::findOrFail($this->taskId);
        $module = Module::findOrFail($task->module_id);
        $action = $task->action;
        $settings = $task->settings ?? $module->config ?? [];
        if ($action === 'uninstall') {
            // Cleanup must also work after an interrupted first installation.
            $settings = array_fill_keys(array_column($module->manifest['form'] ?? [], 'name'), null);
        }
        $task->write('正在检查运行配置…');
        $document = $compose->document($module, $settings);
        $command = match ($action) {
            'install','configure' => ['up', '-d', '--pull', 'missing', '--wait', '--wait-timeout', '90'],
            'uninstall' => ['down', '--timeout', '15'],
            'logs' => ['logs', '--no-color', '--tail', '150'],
            'status' => [],
            default => [$action],
        };
        $state = 'unknown';
        $result = 'succeeded';
        try {
            if ($command) {
                $this->run($task, $module, $document, $command);
            }
            if ($action !== 'uninstall') {
                $state = $this->state($task, $module, $document);
                if (in_array($action, ['install', 'configure', 'start', 'restart'], true) && $state !== 'running') {
                    throw new RuntimeException('not ready');
                }
            }
            $task->write('执行成功');
        } catch (Throwable) {
            $result = $task->refresh()->status === 'cancelling' ? 'cancelled' : 'failed';
            $task->write($result === 'cancelled' ? '已中止执行' : '操作失败，请检查镜像、容器状态和 Docker 服务');
            if (in_array($action, ['install', 'configure'], true)) {
                $task->write('正在恢复原状态…');
                try {
                    if ($action === 'install') {
                        $this->run($task, $module, $document, ['down', '--timeout', '10'], true);
                        $state = 'removed';
                    } else {
                        $old = $compose->document($module, $module->config ?? []);
                        $this->run($task, $module, $old, ['up', '-d', '--pull', 'never', '--wait', '--wait-timeout', '45'], true);
                        $this->port = $module->view_port;
                        $state = 'running';
                    }
                    $task->write('已恢复');
                } catch (Throwable) {
                    $state = 'unknown';
                    $task->write('恢复失败，请检查 Docker 服务后重试');
                }
            }
        }
        $this->finish($task, $result, $state);
    }

    /** @param list<string> $args */
    private function run(ModuleTask $task, Module $module, string $document, array $args, bool $cleanup = false): string
    {
        if (! $cleanup && $task->refresh()->status === 'cancelling') {
            throw new RuntimeException('cancel');
        }
        $task->write('docker compose '.implode(' ', $args));
        $cmd = ['docker', 'compose', '--env-file', '/dev/null', '--ansi', 'never', '--progress', 'plain',
            '-p', $module->compose_project, '-f', '-', ...$args];
        $secrets = [];
        foreach ($module->manifest['form'] ?? [] as $field) {
            if ($field['type'] === 'password') {
                foreach ([$module->config, $task->settings] as $settings) {
                    $value = $settings[$field['name']] ?? null;
                    if (is_string($value) && $value !== '') {
                        $secrets[] = $value;
                    }
                }
            }
        }
        $log = function (string $line) use ($task, $secrets) {
            if (trim($line) !== '') {
                $task->write(str_replace($secrets, '******', $line));
            }
        };
        $buffers = ['out' => '', 'err' => ''];
        $process = Process::path(storage_path('app/private'))->input($document)
            ->timeout($cleanup ? 100 : ($args[0] === 'up' ? 680 : 75))
            ->start($cmd, function (string $type, string $data) use (&$buffers, $log, $args) {
                if ($args[0] === 'ps' && $type === 'out') {
                    return;
                }
                $lines = explode("\n", $buffers[$type].$data);
                $buffers[$type] = array_pop($lines);
                if (strlen($buffers[$type]) > 65536) {
                    throw new RuntimeException('oversized log line');
                }
                foreach ($lines as $line) {
                    $log($line);
                }
            });
        try {
            while ($process->running()) {
                $process->ensureNotTimedOut();
                if (! $cleanup && $task->refresh()->status === 'cancelling') {
                    throw new RuntimeException('cancel');
                }
                usleep(300000);
            }
            $result = $process->wait();
            foreach ($buffers as $buffer) {
                $log($buffer);
            }
            if (! $result->successful()) {
                throw new RuntimeException('compose failed');
            }

            return $result->output();
        } finally {
            if ($process->running()) {
                $process->stop(3);
            }
        }
    }

    private function state(ModuleTask $task, Module $module, string $document): string
    {
        $output = trim($this->run($task, $module, $document, ['ps', '--all', '--format', 'json']));
        $rows = str_starts_with($output, '[') ? json_decode($output, true, flags: JSON_THROW_ON_ERROR) :
            array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), array_filter(explode("\n", $output)));
        $services = json_decode($document, true)['services'];
        $states = [];
        foreach ($rows as $row) {
            if ($row['Service'] === 'prox-gateway') {
                foreach ($row['Publishers'] ?? [] as $port) {
                    if ($port['URL'] === '127.0.0.1' && $port['TargetPort'] === 8080 && $port['Protocol'] === 'tcp') {
                        $this->port = (int) $port['PublishedPort'];
                    }
                }
            }
            $states[$row['Service']] = ($row['Health'] ?? '') === 'unhealthy' ? 'unhealthy' : $row['State'];
        }
        $state = match (true) {
            ! $states => 'missing',
            count(array_intersect_key($services, $states)) < count($services) => 'unhealthy',
            ! array_diff($states, ['running']) => 'running',
            ! array_diff($states, ['exited', 'created']) => 'stopped',
            default => 'unhealthy'
        };
        $task->write('容器状态：'.$state);

        return $state;
    }

    private function finish(ModuleTask $task, string $result, string $state): void
    {
        DB::transaction(function () use ($task, $result, $state) {
            $module = Module::lockForUpdate()->findOrFail($task->module_id);
            if ($module->active_task_id !== $task->id) {
                return;
            }
            $module->active_task_id = null;
            $module->runtime_status = $state;
            $module->view_port = $state === 'running' && $this->port > 0 ? $this->port : null;
            if ($result === 'succeeded') {
                if ($task->action === 'uninstall') {
                    $module->install_status = 'uninstalled';
                    $module->config = null;
                    $module->runtime_status = null;
                } elseif ($task->settings !== null) {
                    $module->install_status = 'installed';
                    $module->config = $task->settings;
                }
            } elseif ($task->action === 'install') {
                $module->install_status = $state === 'removed' ? 'uninstalled' : 'failed';
                $module->runtime_status = null;
            }
            $module->saveOrFail();
            $task->settings = null;
            $task->status = $result;
            $task->saveOrFail();
        });
    }

    public function failed(?Throwable $exception): void
    {
        if ($task = ModuleTask::find($this->taskId)) {
            $task->write('任务超时或异常终止，请检查 Docker 服务和队列');
            $this->finish($task, 'failed', 'unknown');
        }
    }
}
