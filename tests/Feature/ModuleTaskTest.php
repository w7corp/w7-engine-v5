<?php

use App\Jobs\DeployModule;
use App\Models\Module;
use App\Models\ModuleTask;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Queue::fake();
    Process::preventStrayProcesses();
});

function uploadRuntimeExample(?string $compose = null): string
{
    $file = UploadedFile::fake()->createWithContent('w7-v5-demo-1.0.0.zip', file_get_contents(base_path('tests/Fixtures/w7-v5-demo-1.0.0.zip')));
    if ($compose !== null) {
        $zip = new ZipArchive;
        $zip->open($file->getPathname());
        $zip->addFromString('w7-v5-demo/docker-compose.yaml', $compose);
        $zip->close();
    }
    test()->actingAs(User::factory()->create());
    $id = test()->postJson('/api/modules', ['file' => $file])->assertCreated()->json('data.id');

    return "/api/modules/$id";
}

test('module operations require authentication', function () {
    $this->postJson('/api/modules/1/tasks')->assertUnauthorized();
    $this->getJson('/api/module-tasks/1')->assertUnauthorized();
    $this->postJson('/api/module-tasks/1/cancel')->assertUnauthorized();
});

test('unsafe compose declarations are never dispatched', function ($field) {
    $path = uploadRuntimeExample("services:\n  server:\n    image: nginx:alpine\n    ".$field);
    $this->postJson("$path/tasks", ['action' => 'install', 'settings' => ['DISPLAY_MESSAGE' => 'test']])->assertUnprocessable();
    Queue::assertNothingPushed();
})->with(['privileged: true', 'network_mode: host', 'volumes: ["/var/run/docker.sock:/docker.sock"]', 'environment: {SECRET: "$APP_KEY"}', 'build: .']);

test('module settings validate and jobs are exclusive and cancellable', function () {
    $path = uploadRuntimeExample();
    $this->postJson("$path/tasks", ['action' => 'stop'])->assertConflict();
    $this->postJson("$path/tasks", ['action' => 'install'])->assertUnprocessable();
    $this->postJson("$path/tasks", ['action' => 'install', 'settings' => ['DISPLAY_MESSAGE' => 'hi', 'DISPLAY_MODE' => 'bogus']])->assertUnprocessable();
    $input = ['action' => 'install', 'settings' => ['DISPLAY_MESSAGE' => 'hello', 'DISPLAY_PASSWORD' => 'sensitive-1']];
    $id = $this->postJson("$path/tasks", $input)->assertAccepted()->assertJsonMissingPath('data.settings')->json('data.id');
    Queue::assertPushedOn('modules', DeployModule::class);
    expect(Module::sole()->compose_project)->toStartWith('prox-module-');
    expect(ModuleTask::find($id)->getRawOriginal('settings'))->not->toContain('sensitive-1');
    $this->postJson("$path/tasks", $input)->assertConflict();
    $this->deleteJson($path)->assertConflict();
    $this->postJson("/api/module-tasks/$id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    app()->call([new DeployModule($id), 'handle']);
    $this->deleteJson($path)->assertOk();
});

test('successful deployment persists encrypted configuration, logs redact passwords and uninstall preserves package', function () {
    $path = uploadRuntimeExample();
    $ps = '[{"Service":"server","State":"running"},{"Service":"prox-gateway","State":"running","Publishers":[{"URL":"127.0.0.1","TargetPort":8080,"PublishedPort":45555,"Protocol":"tcp"}]}]';
    Process::fake(['*' => Process::sequence(['working sensitive-1', $ps, 'changed', $ps, 'removed'])]);
    $input = ['action' => 'install', 'settings' => ['DISPLAY_MESSAGE' => 'text', 'DISPLAY_PASSWORD' => 'sensitive-1']];
    $id = $this->postJson("$path/tasks", $input)->assertAccepted()->json('data.id');
    app()->call([new DeployModule($id), 'handle']);
    $task = $this->getJson("/api/module-tasks/$id")->assertOk()->assertJsonPath('data.status', 'succeeded')->json('data');
    expect($task['log'])->toContain('working ******')->not->toContain('sensitive-1');
    $this->getJson("/api/module-tasks/$id?offset=".$task['offset'])->assertJsonPath('data.log', '');
    $this->getJson($path)->assertJsonPath('data.runtime_status', 'running')->assertJsonPath('data.form.3.saved', true)->assertJsonPath('data.form.3.value', null)->assertJsonMissingPath('data.config');
    $change = $this->postJson("$path/tasks", ['action' => 'configure', 'settings' => ['DISPLAY_MESSAGE' => 'changed']])->assertAccepted()->json('data.id');
    app()->call([new DeployModule($change), 'handle']);
    $module = Module::first();
    expect($module->config['DISPLAY_PASSWORD'])->toBe('sensitive-1');
    expect($module->config['DISPLAY_MESSAGE'])->toBe('changed');
    expect($module->getRawOriginal('config'))->not->toContain('sensitive-1');
    $remove = $this->postJson("$path/tasks", ['action' => 'uninstall'])->assertAccepted()->json('data.id');
    app()->call([new DeployModule($remove), 'handle']);
    expect($module->refresh()->install_status)->toBe('uninstalled');
    Storage::disk('local')->assertExists($module->package_path);
});

test('failed deployment cleans up and releases module for retry', function () {
    $path = uploadRuntimeExample();
    Process::fake(['*' => Process::sequence([Process::result(exitCode: 1), 'removed'])]);
    $id = $this->postJson("$path/tasks", ['action' => 'install', 'settings' => ['DISPLAY_MESSAGE' => 'test']])->assertAccepted()->json('data.id');
    app()->call([new DeployModule($id), 'handle']);
    $this->getJson("/api/module-tasks/$id")->assertJsonPath('data.status', 'failed');
    $this->getJson($path)->assertJsonPath('data.install_status', 'uninstalled')->assertJsonPath('data.active_task_id', null);
});
