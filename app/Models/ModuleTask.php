<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** @property array<string,mixed>|null $settings */
class ModuleTask extends Model
{
    protected $hidden = ['settings'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['settings' => 'encrypted:array'];
    }

    public function logPath(): string
    {
        return Storage::disk('local')->path("modules/logs/{$this->module_id}/{$this->id}.log");
    }

    public function write(string $line): void
    {
        $path = $this->logPath();
        if (! is_dir(dirname($path))) {
            Storage::disk('local')->makeDirectory("modules/logs/{$this->module_id}");
        }
        clearstatcache(true, $path);
        if (! is_file($path) || filesize($path) < 1024 * 1024) {
            file_put_contents($path, trim(mb_scrub($line)).PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
