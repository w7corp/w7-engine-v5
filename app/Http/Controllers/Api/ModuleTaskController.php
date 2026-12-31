<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Jobs\DeployModule;
use App\Models\Module;
use App\Models\ModuleTask;
use App\Services\ModuleCompose;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModuleTaskController extends Controller
{
    public function store(Request $request, Module $module, ModuleCompose $compose): JsonResponse
    {
        $input = $request->validate(['action' => 'required|in:install,configure,start,stop,restart,uninstall,logs,status', 'settings' => 'sometimes|array']);
        $action = $input['action'];
        $task = DB::transaction(function () use ($action, $input, $module, $request, $compose) {
            $record = Module::lockForUpdate()->findOrFail($module->id);
            if ($record->active_task_id) {
                throw new BusinessException('模块已有任务正在执行', 409);
            }
            if (($action === 'install' && $record->install_status !== 'uninstalled') ||
                ($action !== 'install' && $record->install_status !== 'installed' && ! ($action === 'uninstall' && $record->install_status === 'failed'))) {
                throw new BusinessException('当前安装状态不允许执行此操作', 409);
            }
            $task = new ModuleTask;
            $task->module_id = $record->id;
            $task->user_id = $request->user()->getAuthIdentifier();
            $task->action = $action;
            $task->status = 'queued';
            if (in_array($action, ['install', 'configure'], true)) {
                $task->settings = $compose->settings($record, $input['settings'] ?? []);
                $compose->document($record, $task->settings);
            }
            $task->saveOrFail();
            $record->project_key ??= (string) Str::uuid();
            $record->compose_project ??= 'prox-module-'.$record->project_key;
            $record->last_task_id = $record->active_task_id = $task->id;
            $record->saveOrFail();
            DeployModule::dispatch($task->id)->onConnection('module_tasks')->onQueue('modules');

            return $task;
        });

        return $this->success($task, status: 202);
    }

    public function show(Request $request, ModuleTask $task): JsonResponse
    {
        $offset = (int) ($request->validate(['offset' => 'integer|min:0|max:2097152'])['offset'] ?? 0);
        $path = $task->logPath();
        clearstatcache(true, $path);
        $log = is_file($path) ? (string) file_get_contents($path, false, null, $offset) : '';

        return $this->success($task->toArray() + ['log' => mb_scrub($log), 'offset' => $offset + strlen($log)])->header('Cache-Control', 'no-store');
    }

    public function cancel(ModuleTask $task): JsonResponse
    {
        DB::transaction(function () use ($task) {
            $record = Module::lockForUpdate()->findOrFail($task->module_id);
            $task = ModuleTask::lockForUpdate()->findOrFail($task->id);
            if ($task->status === 'queued') {
                $record->active_task_id = null;
                $record->save();
                $task->status = 'cancelled';
                $task->settings = null;
                $task->write('任务已取消');
            } elseif ($task->status === 'running') {
                $task->status = 'cancelling';
            } else {
                return;
            }
            $task->save();
        });

        return $this->success($task->refresh());
    }
}
