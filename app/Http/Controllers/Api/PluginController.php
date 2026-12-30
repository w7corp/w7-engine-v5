<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Plugin;
use App\Services\PluginCompose;
use App\Services\PluginPackage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PluginController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'keyword' => 'nullable|string|max:191', 'tag' => 'nullable|string|max:64',
            'page' => 'integer|min:1', 'page_size' => 'integer|min:1|max:30',
        ]);
        $query = Plugin::query()->select(['manifest', 'view_port', 'id', 'name', 'title', 'description', 'version', 'logo', 'tags', 'install_status', 'runtime_status', 'active_task_id', 'last_task_id']);
        if (isset($input['keyword'])) {
            $keyword = '%'.$input['keyword'].'%';
            $query->where(fn ($q) => $q->whereLike('name', $keyword)->orWhereLike('title', $keyword));
        }
        if (isset($input['tag'])) {
            $query->whereJsonContains('tags', $input['tag']);
        }
        $page = $query->latest('id')->paginate($input['page_size'] ?? 12);

        return $this->success([
            'list' => array_map(fn (Plugin $plugin) => $plugin->toArray() + ['views' => $plugin->pages(), 'view_ready' => (bool) $plugin->view_port], $page->items()), 'total' => $page->total(), 'page' => $page->currentPage(),
            'page_size' => $page->perPage(), 'last_page' => $page->lastPage(),
            'tags' => Plugin::query()->pluck('tags')->flatten()->uniqueStrict()->sort()->values(),
        ]);
    }

    public function store(Request $request, PluginPackage $package): JsonResponse
    {
        $request->validate(['file' => 'required|file|extensions:zip|max:2048'], [
            'file.required' => '请选择插件包', 'file.extensions' => '请选择 ZIP 文件', 'file.max' => '插件包不能超过 2 MB',
        ]);
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $plugin = new Plugin;
        $plugin->forceFill($package->inspect($file));
        $disk = Storage::disk('local');
        $path = $disk->putFileAs('plugins/packages', $file, Str::uuid().'.zip');
        if (! $path) {
            throw new RuntimeException('无法保存插件包');
        }
        try {
            $plugin->package_path = $path;
            $plugin->install_status = 'uninstalled';
            $plugin->saveOrFail();
        } catch (Throwable $error) {
            $disk->delete($path);
            if ($error instanceof UniqueConstraintViolationException) {
                throw new BusinessException('该插件已存在，请勿重复上传', 409);
            }
            throw $error;
        }

        return $this->success($plugin, status: 201);
    }

    public function show(Plugin $plugin, PluginCompose $compose): JsonResponse
    {
        $form = $compose->fields($plugin);
        $views = $plugin->pages();
        $readme = Str::markdown($plugin->readme, [
            'html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 24, 'max_delimiters_per_line' => 500,
        ]);
        // Do not request external tracking images when opening package details.
        $readme = preg_replace('/<img\b[^>]*>/i', '', $readme);

        return $this->success($plugin->toArray() + ['view_ready' => (bool) $plugin->view_port] + compact('form', 'views', 'readme'));
    }

    public function destroy(Plugin $plugin): JsonResponse
    {
        DB::transaction(function () use ($plugin) {
            $record = Plugin::lockForUpdate()->findOrFail($plugin->id);
            if ($record->active_task_id || $record->install_status !== 'uninstalled') {
                throw new BusinessException('仅允许删除未安装的插件包', 409);
            }
            $record->delete();
            if (! Storage::disk('local')->delete($record->package_path)) {
                throw new RuntimeException('删除插件包失败');
            }
        });

        Storage::disk('local')->deleteDirectory("plugins/logs/{$plugin->id}");

        return $this->success();
    }
}
