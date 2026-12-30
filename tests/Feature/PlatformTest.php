<?php

use App\Models\Platform;
use App\Models\User;

test('platform management requires authentication with 401', function (string $method, string $path) {
    $this->json($method, '/api/platforms'.$path)->assertUnauthorized();
})->with([['GET', ''], ['GET', '/1'], ['GET', '/types'], ['POST', ''], ['PATCH', '/1'], ['DELETE', '/1']]);

test('all eight platform types support encrypted credentials and safe updates', function () {
    $this->actingAs(User::factory()->create());
    $types = $this->getJson('/api/platforms/types')->assertOk()->json('data');
    $this->assertCount(8, array_merge(...array_map('array_values', array_values($types))));
    foreach ($types as $vendor => $items) {
        foreach ($items as $type => $name) {
            $input = compact('vendor', 'type', 'name') + ['app_id' => 'example', 'app_secret' => 'initial-secret'];
            $id = $this->postJson('/api/platforms', $input)->assertCreated()->assertJsonMissingPath('data.app_secret')->json('data.id');
            $this->getJson("/api/platforms/$id")->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertJsonPath('data.config.app_secret', 'initial-secret');
            $this->postJson('/api/platforms', $input)->assertConflict();
        }
    }
    $record = Platform::findOrFail($id);
    $this->assertNotSame('initial-secret', $record->loadConfiguration()->getRawOriginal('app_secret'));
    $this->patchJson("/api/platforms/$id", ['name' => '测试', 'status' => false, 'app_secret' => ''])->assertOk();
    $this->assertSame('initial-secret', $record->loadConfiguration()->getAttribute('app_secret'));
    $this->getJson('/api/platforms?status=0&vendor=kuaishou&type=livegame&keyword=example&page_size=1')
        ->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.list.0.name', '测试')
        ->assertJsonMissingPath('data.list.0.app_secret')->assertJsonMissingPath('data.list.0.config');
    $this->patchJson("/api/platforms/$id", ['app_secret' => 'replacement'])->assertOk();
    $this->assertSame('replacement', $record->loadConfiguration()->getAttribute('app_secret'));
    $this->deleteJson("/api/platforms/$id")->assertOk();
    $this->assertModelMissing($record);
    $this->deleteJson("/api/platforms/$id")->assertNotFound();
});

test('invalid platform fields and unsafe changes return 422', function () {
    $this->actingAs(User::factory()->create());
    $record = Platform::factory()->create();
    $this->postJson('/api/platforms', ['vendor' => 'wechat', 'type' => 'livegame'])->assertUnprocessable()
        ->assertJsonStructure(['data' => ['errors' => ['type', 'app_id', 'config.app_secret', 'name']]]);
    $this->patchJson('/api/platforms/'.$record->id, ['vendor' => 'douyin', 'config' => ['key' => 'x']])
        ->assertUnprocessable()->assertJsonStructure(['data' => ['errors' => ['vendor', 'config']]]);
    $this->getJson('/api/platforms?page_size=101')->assertUnprocessable();
});
