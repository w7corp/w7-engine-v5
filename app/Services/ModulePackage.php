<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Module;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use ZipArchive;

class ModulePackage
{
    /** @return array<mixed> */
    public function compose(Module $module): array
    {
        $zip = new ZipArchive;
        $path = Storage::disk('local')->path($module->package_path);
        $this->check($zip->open($path, ZipArchive::RDONLY) === true, '模块包不存在或已损坏');
        try {
            return $this->yaml($zip, $module->name.'/docker-compose.yaml');
        } finally {
            $zip->close();
        }
    }

    // Only read explicitly referenced metadata. Never extract user paths to the host.
    /** @return array<string, mixed> */
    public function inspect(UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getPathname(), ZipArchive::RDONLY) !== true) {
            throw new BusinessException('无法打开 ZIP 模块包', 422);
        }
        try {
            $root = $this->checkEntries($zip);
            $manifest = $this->yaml($zip, $root.'/manifest.yaml');
            $compose = $this->yaml($zip, $root.'/docker-compose.yaml');
            // Normalize packages created before the module manifest format.
            if (array_key_exists('plugin', $manifest)) {
                $this->check(! array_key_exists('module', $manifest), '安装包包含重复的模块定义');
                $manifest['module'] = $manifest['plugin'];
                unset($manifest['plugin']);
            }
            $info = $manifest['module'] ?? null;
            $this->check(is_array($info) && ($info['name'] ?? null) === $root, '模块标识必须与顶层目录名一致');
            $lang = $info['defaultLang'] ?? 'zh';
            $this->check(is_string($lang), '模块默认语言无效');
            $title = $this->localized($info['title'] ?? '', $lang);
            $version = $info['version'] ?? null;
            $this->check(trim($title) !== '' && mb_strlen($title) <= 255 && is_string($version) && trim($version) !== '' && mb_strlen($version) <= 64, '请检查模块标题和版本号');
            $description = $this->localized($info['description'] ?? '', $lang);
            $this->check(strlen($description) <= 4096, '模块描述过长');
            $tags = $info['tags'] ?? [];
            $this->check(is_array($tags) && array_is_list($tags) && count($tags) <= 20, '模块标签格式错误');
            foreach ($tags as $tag) {
                $this->check(is_string($tag) && trim($tag) !== '' && mb_strlen($tag) <= 64, '模块标签无效');
            }
            $this->checkSections($manifest, $compose['services'] ?? null, $lang);

            $logo = null;
            if (isset($info['logo'])) {
                $image = $this->resource($zip, $root, $info['logo'], 'image://', 131072);
                $size = @getimagesizefromstring($image);
                $this->check($size && max($size[0], $size[1]) <= 2048 && in_array($size['mime'], ['image/png', 'image/jpeg', 'image/webp'], true), 'Logo 须为 PNG、JPEG 或 WebP 图片');
                $logo = 'data:'.$size['mime'].';base64,'.base64_encode($image);
            }
            $readme = $this->localized($info['readme'] ?? '', $lang);
            if (str_starts_with($readme, 'markdown-file://')) {
                $readme = $this->resource($zip, $root, $readme, 'markdown-file://', 262144);
            }
            $this->check(mb_check_encoding($readme, 'UTF-8'), '模块说明必须使用 UTF-8 编码');

            $name = $root;

            return compact('name', 'title', 'version', 'description', 'tags', 'manifest', 'readme', 'logo');
        } finally {
            $zip->close();
        }
    }

    private function checkEntries(ZipArchive $zip): string
    {
        $this->check($zip->numFiles >= 2 && $zip->numFiles <= 512, '模块包文件数量无效');
        $root = '';
        $seen = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $this->check($stat !== false && $stat['encryption_method'] === 0, '不支持加密或损坏的 ZIP 文件');
            $path = $stat['name'];
            $total += $stat['size'];
            $this->check($total <= 32 * 1024 * 1024, '模块解压后不能超过 32 MB');
            $this->check(strlen($path) <= 255 && ! preg_match('~[\\\\:\x00-\x1f]|(?:^|/)\.{1,2}(?:/|$)|//~', $path)
                && ! isset($seen[$path]) && str_contains($path, '/'), '模块包路径无效或重复');
            $seen[$path] = true;
            if ($i === 0) {
                $root = explode('/', $path, 2)[0];
            }
            $this->check(preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/D', $root) === 1 && str_starts_with($path, $root.'/'), 'ZIP 内必须只有一个以模块标识命名的目录');
            if ($zip->getExternalAttributesIndex($i, $os, $attr) && $os === ZipArchive::OPSYS_UNIX) {
                $this->check(in_array(($attr >> 16) & 0170000, [0, 0100000, 0040000], true), '模块包不能包含链接或特殊文件');
            }
        }

        return $root;
    }

    private function read(ZipArchive $zip, string $path, int $limit): string
    {
        $data = $zip->getFromName($path, $limit + 1);
        $this->check(is_string($data) && strlen($data) <= $limit, "模块文件缺失或过大：$path");

        return $data;
    }

    private function resource(ZipArchive $zip, string $root, mixed $uri, string $scheme, int $limit): string
    {
        $this->check(is_string($uri) && str_starts_with($uri, $scheme), '模块资源引用格式错误');

        return $this->read($zip, $root.'/'.substr($uri, strlen($scheme)), $limit);
    }

    /** @return array<mixed> */
    private function yaml(ZipArchive $zip, string $path): array
    {
        try {
            $data = Yaml::parse($this->read($zip, $path, 65536), Yaml::PARSE_EXCEPTION_ON_ALIAS | Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE, 24);
            $this->check(is_array($data) && json_encode($data) !== false, "模块文件格式错误：$path");

            return $data;
        } catch (ParseException) {
            throw new BusinessException("YAML 解析失败：$path", 422);
        }
    }

    public function localized(mixed $value, string $lang): string
    {
        if (is_array($value)) {
            $value = $value['zh'] ?? $value[$lang] ?? reset($value);
        }
        $this->check(is_string($value), '模块多语言文本格式错误');

        return $value;
    }

    /** @param array<mixed> $manifest */
    private function checkSections(array $manifest, mixed $services, string $lang): void
    {
        $this->check(is_array($services) && $services && ! array_is_list($services), 'Compose 缺少有效服务');
        foreach ($services as $service) {
            $this->check(is_array($service) && is_string($service['image'] ?? null) && trim($service['image']) !== '', 'Compose 服务需要指定镜像');
        }
        foreach (['view', 'form'] as $section) {
            $items = $manifest[$section] ?? [];
            $this->check(is_array($items) && array_is_list($items), "请检查 $section 格式");
            $names = [];
            foreach ($items as $item) {
                $name = $item['name'] ?? null;
                $this->check(is_string($name) && preg_match('/^[a-zA-Z0-9_-]+$/D', $name) && ! isset($names[$name]), "请检查 $section 名称是否有效且唯一");
                $names[$name] = true;
                $type = $item['type'] ?? null;
                if ($section === 'view') {
                    $this->check(in_array($type, ['iframe', 'wujie'], true) && is_string($item['entry'] ?? null)
                        && preg_match('~^tcp://([\w.-]+):([1-9]\d{0,4})$~D', $item['entry'], $match)
                        && isset($services[$match[1]]) && (int) $match[2] <= 65535, '请检查模块页面类型、服务名和端口');
                    $this->localized($item['title'] ?? $name, $lang);
                } else {
                    $this->check(in_array($type, ['text', 'textarea', 'number', 'password', 'select', 'color', 'datetime', 'switch', 'radio', 'checkbox'], true), '不支持的配置项类型');
                    $this->localized($item['label'] ?? $name, $lang);
                    $this->localized($item['description'] ?? '', $lang);
                }
            }
        }
    }

    /** @phpstan-assert true $valid */
    private function check(bool $valid, string $message): void
    {
        if (! $valid) {
            throw new BusinessException($message, 422);
        }
    }
}
