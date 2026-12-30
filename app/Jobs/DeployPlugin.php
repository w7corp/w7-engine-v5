<?php

namespace App\Jobs;

use App\Models\Plugin;
use App\Models\PluginTask;
use App\Services\PluginCompose;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class DeployPlugin implements ShouldQueue
{
    use Queueable;

    private ?int $port = null;

    public int $tries = 1;

    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(public int $taskId) {}

    public function handle(PluginCompose $compose): void
    {
        if (! PluginTask::whereKey($this->taskId)->where('status', 'queued')->update(['status' => 'running'])) {
            return;
        }
        $task = PluginTask::findOrFail($this->taskId);
        $plugin = Plugin::findOrFail($task->plugin_id);
        $action = $task->action;
        $settings = $task->settings ?? $plugin->config ?? [];
        if ($action === 'uninstall') {
            // Cleanup must also work after an interrupted first installation.
            $settings = array_fill_keys(array_column($plugin->manifest['form'] ?? [], 'name'), null);
        }
        $task->write('正在检查运行配置…');
        $document = $compose->document($plugin, $settings);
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
                $this->run($task, $plugin, $document, $command);
            }
            if ($action !== 'uninstall') {
                $state = $this->state($task, $plugin, $document);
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
                        $this->run($task, $plugin, $document, ['down', '--timeout', '10'], true);
                        $state = 'removed';
                    } else {
                        $old = $compose->document($plugin, $plugin->config ?? []);
                        $this->run($task, $plugin, $old, ['up', '-d', '--pull', 'never', '--wait', '--wait-timeout', '45'], true);
                        $this->port = $plugin->view_port;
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
    private function run(PluginTask $task, Plugin $plugin, string $document, array $args, bool $cleanup = false): string
    {
        if (! $cleanup && $task->refresh()->status === 'cancelling') {
            throw new RuntimeException('cancel');
        }
        $task->write('docker compose '.implode(' ', $args));
        $cmd = ['docker', 'compose', '--env-file', '/dev/null', '--ansi', 'never', '--progress', 'plain',
            '-p', 'prox-plugin-'.$plugin->project_key, '-f', '-', ...$args];
        $secrets = [];
        foreach ($plugin->manifest['form'] ?? [] as $field) {
            if ($field['type'] === 'password') {
                foreach ([$plugin->config, $task->settings] as $settings) {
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

    private function state(PluginTask $task, Plugin $plugin, string $document): string
    {
        $output = trim($this->run($task, $plugin, $document, ['ps', '--all', '--format', 'json']));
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

    private function finish(PluginTask $task, string $result, string $state): void
    {
        DB::transaction(function () use ($task, $result, $state) {
            $plugin = Plugin::lockForUpdate()->findOrFail($task->plugin_id);
            if ($plugin->active_task_id !== $task->id) {
                return;
            }
            $plugin->active_task_id = null;
            $plugin->runtime_status = $state;
            $plugin->view_port = $state === 'running' && $this->port > 0 ? $this->port : null;
            if ($result === 'succeeded') {
                if ($task->action === 'uninstall') {
                    $plugin->install_status = 'uninstalled';
                    $plugin->config = null;
                    $plugin->runtime_status = null;
                } elseif ($task->settings !== null) {
                    $plugin->install_status = 'installed';
                    $plugin->config = $task->settings;
                }
            } elseif ($task->action === 'install') {
                $plugin->install_status = $state === 'removed' ? 'uninstalled' : 'failed';
                $plugin->runtime_status = null;
            }
            $plugin->saveOrFail();
            $task->settings = null;
            $task->status = $result;
            $task->saveOrFail();
        });
    }

    public function failed(?Throwable $exception): void
    {
        if ($task = PluginTask::find($this->taskId)) {
            $task->write('任务超时或异常终止，请检查 Docker 服务和队列');
            $this->finish($task, 'failed', 'unknown');
        }
    }
}
