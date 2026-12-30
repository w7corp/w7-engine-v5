<?php

use App\Models\Plugin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function demoPluginUpload(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('prox-demo.zip', file_get_contents(base_path('tests/Fixtures/prox-demo.zip')));
}

test('plugin package management requires login', function ($method, $path) {
    $this->json($method, '/api/plugins'.$path)->assertUnauthorized();
})->with([['GET', ''], ['POST', ''], ['GET', '/1'], ['DELETE', '/1']]);

test('uploaded plugins can be searched, inspected and removed before installation', function () {
    $disk = Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $id = $this->postJson('/api/plugins', ['file' => demoPluginUpload()])->assertCreated()
        ->assertJsonPath('data.install_status', 'uninstalled')->json('data.id');
    $this->postJson('/api/plugins', ['file' => demoPluginUpload()])->assertConflict();
    expect($disk->allFiles('plugins/packages'))->toHaveCount(1);
    $this->getJson('/api/plugins?keyword=demo&tag=工具')->assertOk()->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.list.0.title', '配置展示示例')->assertJsonMissingPath('data.list.0.manifest');
    $this->getJson('/api/plugins?tag=其他')->assertJsonPath('data.total', 0);
    $this->getJson('/api/plugins?keyword=其他')->assertJsonPath('data.total', 0);
    $info = $this->getJson("/api/plugins/$id")->assertOk()->json('data');
    expect($info['logo'])->toStartWith('data:image/png;base64,');
    expect($info['readme'])->toContain('<h1>');
    expect(array_column($info['views'], 'type'))->toBe(['iframe', 'wujie']);
    expect($info['form'][3]['default'])->toBe('••••');
    Plugin::whereKey($id)->update(['install_status' => 'installed']);
    $this->deleteJson("/api/plugins/$id")->assertConflict();
    Plugin::whereKey($id)->update(['install_status' => 'uninstalled']);
    $this->deleteJson("/api/plugins/$id")->assertOk();
    $this->assertDatabaseCount('plugins', 0);
    expect($disk->allFiles('plugins/packages'))->toBeEmpty();
});

test('bad archives are rejected without keeping any files', function (string $entry, string $content) {
    $disk = Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $file = demoPluginUpload();
    $zip = new ZipArchive;
    $zip->open($file->getPathname());
    $zip->addFromString($entry, $content);
    $zip->close();
    $this->postJson('/api/plugins', ['file' => $file])->assertUnprocessable();
    $this->assertDatabaseCount('plugins', 0);
    expect($disk->allFiles())->toBeEmpty();
})->with([['prox-demo/../escape', 'bad'], ['other/hello', 'bad'], ['prox-demo/manifest.yaml', 'plugin: ['], ['prox-demo/docker-compose.yaml', 'services: {}'], ['prox-demo/logo.png', 'not an image']]);

test('package documentation cannot include executable markup or tracking images', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $file = demoPluginUpload();
    $zip = new ZipArchive;
    $zip->open($file->getPathname());
    $zip->addFromString('prox-demo/README.md', "# Demo\n\n<script>alert(1)</script>\n\n[link](javascript:alert(1))\n\n![img](https://example.org/img)");
    $zip->close();
    $id = $this->postJson('/api/plugins', ['file' => $file])->assertCreated()->json('data.id');
    $html = $this->getJson("/api/plugins/$id")->assertOk()->json('data.readme');
    expect($html)->toContain('<h1>Demo</h1>')->not->toContain('<script', 'javascript:', '<img');
});
