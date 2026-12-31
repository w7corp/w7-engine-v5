<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\ModuleCompose;
use App\Services\ModulePackage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ModuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'keyword' => 'nullable|string|max:191', 'tag' => 'nullable|string|max:64',
            'page' => 'integer|min:1', 'page_size' => 'integer|min:1|max:30',
        ]);
        $query = Module::query()->select(['manifest', 'view_port', 'id', 'name', 'title', 'description', 'version', 'logo', 'tags', 'install_status', 'runtime_status', 'active_task_id', 'last_task_id']);
        if (isset($input['keyword'])) {
            $keyword = '%'.$input['keyword'].'%';
            $query->where(fn ($q) => $q->whereLike('name', $keyword)->orWhereLike('title', $keyword));
        }
        if (isset($input['tag'])) {
            $query->whereJsonContains('tags', $input['tag']);
        }
        $page = $query->latest('id')->paginate($input['page_size'] ?? 12);

        return $this->success([
            'list' => array_map(fn (Module $module) => $module->toArray() + ['views' => $module->pages(), 'view_ready' => (bool) $module->view_port], $page->items()), 'total' => $page->total(), 'page' => $page->currentPage(),
            'page_size' => $page->perPage(), 'last_page' => $page->lastPage(),
            'tags' => Module::query()->pluck('tags')->flatten()->uniqueStrict()->sort()->values(),
        ]);
    }

    public function store(Request $request, ModulePackage $package): JsonResponse
    {
        $request->validate(['file' => 'required|file|extensions:zip|max:2048'], [
            'file.required' => '请选择模块包', 'file.extensions' => '请选择 ZIP 文件', 'file.max' => '模块包不能超过 2 MB',
        ]);
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $module = new Module;
        $module->forceFill($package->inspect($file));
        $disk = Storage::disk('local');
        $path = $disk->putFileAs('modules/packages', $file, Str::uuid().'.zip');
        if (! $path) {
            throw new RuntimeException('无法保存模块包');
        }
        try {
            $module->package_path = $path;
            $module->install_status = 'uninstalled';
            $module->saveOrFail();
        } catch (Throwable $error) {
            $disk->delete($path);
            if ($error instanceof UniqueConstraintViolationException) {
                throw new BusinessException('该模块已存在，请勿重复上传', 409);
            }
            throw $error;
        }

        return $this->success($module, status: 201);
    }

    public function show(Module $module, ModuleCompose $compose): JsonResponse
    {
        $form = $compose->fields($module);
        $views = $module->pages();
        $readme = Str::markdown($module->readme, [
            'html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 24, 'max_delimiters_per_line' => 500,
        ]);
        // Do not request external tracking images when opening package details.
        $readme = preg_replace('/<img\b[^>]*>/i', '', $readme);

        return $this->success($module->toArray() + ['view_ready' => (bool) $module->view_port] + compact('form', 'views', 'readme'));
    }

    public function destroy(Module $module): JsonResponse
    {
        DB::transaction(function () use ($module) {
            $record = Module::lockForUpdate()->findOrFail($module->id);
            if ($record->active_task_id || $record->install_status !== 'uninstalled') {
                throw new BusinessException('仅允许删除未安装的模块包', 409);
            }
            $record->delete();
            if (! Storage::disk('local')->delete($record->package_path)) {
                throw new RuntimeException('删除模块包失败');
            }
        });

        Storage::disk('local')->deleteDirectory("modules/logs/{$module->id}");

        return $this->success();
    }
}
