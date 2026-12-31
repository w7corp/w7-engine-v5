<?php

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleCompose;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function installedViewExample(): Module
{
    Storage::fake('local');
    $token = User::factory()->create()->createToken('view-test')->plainTextToken;
    $file = UploadedFile::fake()->createWithContent('w7-v5-demo-1.0.1.zip', file_get_contents(base_path('tests/Fixtures/w7-v5-demo-1.0.1.zip')));
    $id = test()->withToken($token)->postJson('/api/modules', ['file' => $file])->assertCreated()->json('data.id');
    $module = Module::findOrFail($id);
    $module->forceFill(['project_key' => (string) Str::uuid(), 'install_status' => 'installed', 'runtime_status' => 'running', 'view_port' => 43210])->save();

    return $module;
}

test('page issuance requires login, running module, known entry and explicit Wujie trust', function () {
    $this->postJson('/api/modules/1/views/admin')->assertUnauthorized();
    $module = installedViewExample();
    $base = "/api/modules/$module->id/views/";
    $this->postJson($base.'unknown')->assertNotFound();
    $this->postJson($base.'test')->assertForbidden();
    $this->postJson($base.'test', ['trusted' => true])->assertOk()->assertJsonPath('data.type', 'wujie');
    $this->postJson($base.'admin', [], ['Origin' => 'https://untrusted.example'])->assertForbidden();
    $module->runtime_status = 'stopped';
    $module->save();
    $this->postJson($base.'admin')->assertConflict();
});

test('only the managed gateway publishes a loopback port and each view has a different upstream host', function () {
    $module = installedViewExample();
    $compose = app(ModuleCompose::class);
    $doc = $compose->document($module, $compose->settings($module, []));
    $services = json_decode($doc, true)['services'];
    expect($services['server'])->not->toHaveKey('ports');
    expect($services['prox-gateway']['ports'][0]['host_ip'])->toBe('127.0.0.1');
    expect($module->viewHost('admin'))->not->toBe($module->viewHost('test'));
    $this->getJson('/api/modules')->assertJsonPath('data.list.0.name', 'w7-v5-demo')
        ->assertJsonPath('data.list.0.title', 'w7-v5-demo')->assertJsonPath('data.list.0.version', '1.0.1')
        ->assertJsonPath('data.list.0.views.0.name', 'admin')->assertJsonMissingPath('data.list.0.view_port');
});

test('proxy forwards path and query without credentials and honors token revocation', function () {
    $module = installedViewExample();
    $origin = 'http://127.0.0.1:5173';
    $url = $this->postJson("/api/modules/$module->id/views/admin", [], ['Origin' => $origin])->assertOk()->json('data.url');
    expect(parse_url($url, PHP_URL_HOST))->toStartWith('mv-');
    Http::fake(['*' => Http::response('sample', 200, ['Content-Type' => 'text/html', 'Set-Cookie' => 'demo=1'])]);
    $response = $this->get($url.'static/app.js?rev=1', ['Origin' => $origin, 'Cookie' => 'private=1'])->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $origin)->assertHeaderMissing('Set-Cookie');
    expect($response->streamedContent())->toBe('sample');
    Http::assertSent(fn (Request $request) => $request->url() === 'http://127.0.0.1:43210/static/app.js?rev=1'
        && ! $request->hasHeader('Authorization') && ! $request->hasHeader('Cookie') && $request->hasHeader('Host', $module->viewHost('admin')));
    $this->get($url, ['Origin' => 'https://untrusted.example'])->assertForbidden();
    $this->postJson('http://localhost/api/user/logout')->assertOk()->assertJsonPath('code', 0);
    $this->get($url)->assertUnauthorized();
    $this->travel(31)->minutes();
    $this->get($url)->assertStatus(410);
    Http::assertSentCount(1);
});
