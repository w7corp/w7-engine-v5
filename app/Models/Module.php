<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, mixed> $manifest
 * @property array<string,mixed>|null $config
 * @property list<string> $tags
 */
class Module extends Model
{
    protected $hidden = ['manifest', 'package_path', 'readme', 'config', 'project_key', 'compose_project', 'view_port'];

    public function viewHost(string $name): string
    {
        return substr(hash_hmac('sha256', $this->project_key.':'.$name, config('app.key')), 0, 40).'.internal';
    }

    /** @return list<array{name:string,title:string,type:string}> */
    public function pages(): array
    {
        $lang = $this->manifest['module']['defaultLang'] ?? 'zh';
        $pages = [];
        foreach ($this->manifest['view'] ?? [] as $view) {
            $title = $view['title'] ?? $view['name'];
            $pages[] = ['name' => $view['name'], 'title' => is_array($title) ? ($title['zh'] ?? $title[$lang] ?? reset($title)) : $title, 'type' => $view['type']];
        }

        return $pages;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['manifest' => 'array', 'tags' => 'array', 'config' => 'encrypted:array'];
    }
}
