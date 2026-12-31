<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $this->checkReady('plugins', 'modules');
        Schema::rename('plugins', 'modules');
        Schema::rename('plugin_tasks', 'module_tasks');
        Schema::table('module_tasks', fn (Blueprint $table) => $table->renameColumn('plugin_id', 'module_id'));
        $this->renameIndexes('plugin', 'module');
        // Compose locates existing containers and volumes by project name.
        Schema::table('modules', fn (Blueprint $table) => $table->string('compose_project')->nullable());
        $this->moveData('plugin', 'module');
    }

    public function down(): void
    {
        $this->checkReady('modules', 'plugins');
        if (DB::table('modules')->where('compose_project', 'like', 'prox-module-%')->exists()) {
            throw new RuntimeException('新模块已分配 Compose 项目，回滚会丢失项目关联。');
        }
        Schema::rename('modules', 'plugins');
        Schema::rename('module_tasks', 'plugin_tasks');
        Schema::table('plugin_tasks', fn (Blueprint $table) => $table->renameColumn('module_id', 'plugin_id'));
        $this->renameIndexes('module', 'plugin');
        $this->moveData('module', 'plugin');
        Schema::table('plugins', fn (Blueprint $table) => $table->dropColumn('compose_project'));
    }

    private function checkReady(string $source, string $target): void
    {
        $disk = Storage::disk('local');
        $move = DB::table($source)->exists() && $disk->directoryExists($source);

        if (DB::table('jobs')->where('queue', $source)->exists() || DB::table($source)->whereNotNull('active_task_id')->exists()) {
            throw new RuntimeException('请先处理完模块队列中的任务再迁移。');
        }
        if ($move && $disk->exists($target)) {
            throw new RuntimeException("存储目录 {$target} 已存在，请先检查目录内容。");
        }
    }

    private function renameIndexes(string $from, string $to): void
    {
        $source = $from.'s';
        $target = $to.'s';
        if (DB::getDriverName() === 'mysql') {
            Schema::table($target, function (Blueprint $table) use ($source, $target) {
                foreach (['name', 'package_path', 'project_key'] as $column) {
                    $table->renameIndex("{$source}_{$column}_unique", "{$target}_{$column}_unique");
                }
            });
            Schema::table($to.'_tasks', function (Blueprint $table) use ($from, $to) {
                $old = "{$from}_tasks_{$from}_id_foreign";
                $table->dropForeign($old);
                $table->renameIndex($old, "{$to}_tasks_{$to}_id_foreign");
                $table->foreign($to.'_id')->references('id')->on($to.'s')->cascadeOnDelete();
            });
        }
    }

    private function moveData(string $from, string $to): void
    {
        $source = $from.'s';
        $target = $to.'s';
        $upgrade = $to === 'module';
        $disk = Storage::disk('local');
        $move = DB::table($target)->exists() && $disk->directoryExists($source);

        foreach (DB::table($target)->lazyById() as $row) {
            $manifest = json_decode($row->manifest, true, flags: JSON_THROW_ON_ERROR);
            $manifest[$to] = $manifest[$from];
            unset($manifest[$from]);
            $data = ['package_path' => preg_replace("#^{$source}/#", $target.'/', $row->package_path)];
            if ($upgrade && $row->project_key) {
                $data['compose_project'] = 'prox-plugin-'.$row->project_key;
            }
            if ($row->name === 'prox-sdk-demo' && $row->title === ($upgrade ? '插件通信示例' : '模块通信示例')) {
                $data['title'] = $manifest[$to]['title'] = $upgrade ? '模块通信示例' : '插件通信示例';
                $data['readme'] = str_replace($upgrade ? '插件' : '模块', $upgrade ? '模块' : '插件', $row->readme);
            }
            $data['manifest'] = json_encode($manifest, JSON_THROW_ON_ERROR);
            DB::table($target)->where('id', $row->id)->update($data);
        }

        if ($move && ! rename($disk->path($source), $disk->path($target))) {
            throw new RuntimeException('模块存储目录迁移失败。');
        }
    }
};
