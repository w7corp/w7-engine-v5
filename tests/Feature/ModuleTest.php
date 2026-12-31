<?php

use App\Models\Module;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function demoModuleUpload(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('w7-v5-demo-1.0.0.zip', file_get_contents(base_path('tests/Fixtures/w7-v5-demo-1.0.0.zip')));
}

test('module package management requires login', function ($method, $path) {
    $this->json($method, '/api/modules'.$path)->assertUnauthorized();
})->with([['GET', ''], ['POST', ''], ['GET', '/1'], ['DELETE', '/1']]);

test('uploaded modules can be searched, inspected and removed before installation', function () {
    $disk = Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $id = $this->postJson('/api/modules', ['file' => demoModuleUpload()])->assertCreated()
        ->assertJsonPath('data.install_status', 'uninstalled')->json('data.id');
    $this->postJson('/api/modules', ['file' => demoModuleUpload()])->assertConflict();
    expect($disk->allFiles('modules/packages'))->toHaveCount(1);
    $this->getJson('/api/modules?keyword=demo&tag=工具')->assertOk()->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.list.0.title', 'w7-v5-demo')->assertJsonPath('data.list.0.version', '1.0.0')->assertJsonMissingPath('data.list.0.manifest');
    $this->getJson('/api/modules?tag=其他')->assertJsonPath('data.total', 0);
    $this->getJson('/api/modules?keyword=其他')->assertJsonPath('data.total', 0);
    $info = $this->getJson("/api/modules/$id")->assertOk()->json('data');
    expect($info['logo'])->toStartWith('data:image/png;base64,');
    expect($info['readme'])->toContain('<h1>');
    expect(array_column($info['views'], 'type'))->toBe(['iframe', 'wujie']);
    expect($info['form'][3]['default'])->toBe('••••');
    Module::whereKey($id)->update(['install_status' => 'installed']);
    $this->deleteJson("/api/modules/$id")->assertConflict();
    Module::whereKey($id)->update(['install_status' => 'uninstalled']);
    $this->deleteJson("/api/modules/$id")->assertOk();
    $this->assertDatabaseCount('modules', 0);
    expect($disk->allFiles('modules/packages'))->toBeEmpty();
});

test('bad archives are rejected without keeping any files', function (string $entry, string $content) {
    $disk = Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $file = demoModuleUpload();
    $zip = new ZipArchive;
    $zip->open($file->getPathname());
    $zip->addFromString($entry, $content);
    $zip->close();
    $this->postJson('/api/modules', ['file' => $file])->assertUnprocessable();
    $this->assertDatabaseCount('modules', 0);
    expect($disk->allFiles())->toBeEmpty();
})->with([['w7-v5-demo/../escape', 'bad'], ['other/hello', 'bad'], ['w7-v5-demo/manifest.yaml', 'module: ['], ['w7-v5-demo/docker-compose.yaml', 'services: {}'], ['w7-v5-demo/logo.png', 'not an image']]);

test('package documentation cannot include executable markup or tracking images', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $file = demoModuleUpload();
    $zip = new ZipArchive;
    $zip->open($file->getPathname());
    $zip->addFromString('w7-v5-demo/README.md', "# Demo\n\n<script>alert(1)</script>\n\n[link](javascript:alert(1))\n\n![img](https://example.org/img)");
    $zip->close();
    $id = $this->postJson('/api/modules', ['file' => $file])->assertCreated()->json('data.id');
    $html = $this->getJson("/api/modules/$id")->assertOk()->json('data.readme');
    expect($html)->toContain('<h1>Demo</h1>')->not->toContain('<script', 'javascript:', '<img');
});

test('legacy packages are normalized and conflicting metadata is rejected', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $file = demoModuleUpload();
    $zip = new ZipArchive;
    $path = 'w7-v5-demo/manifest.yaml';
    $zip->open($file->getPathname());
    $manifest = $zip->getFromName($path);
    $legacy = preg_replace('/^module:/', 'plugin:', $manifest);
    $zip->addFromString($path, $legacy."\nmodule: {}\n");
    $zip->close();
    $this->postJson('/api/modules', ['file' => $file])->assertUnprocessable();

    $zip->open($file->getPathname());
    $zip->addFromString($path, $legacy);
    $zip->close();
    $this->postJson('/api/modules', ['file' => $file])->assertCreated();
    expect(Module::sole()->manifest)->toHaveKey('module.name', 'w7-v5-demo')->not->toHaveKey('plugin');
});
