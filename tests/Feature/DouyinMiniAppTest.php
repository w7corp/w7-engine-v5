<?php

use App\Models\Platform;
use App\Models\User;
use Sqids\Sqids;

test('douyin defaults require login and use the current API host', function () {
    $url = 'https://api.example.org:8443/api/platforms/douyin/miniapp/defaults';
    $this->getJson($url)->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson($url)->assertOk()->assertJsonPath('data.host', 'api.example.org')->assertJsonPath('data.server_url', null);
});

test('douyin webhook credentials are encrypted and edited separately from the application secret', function () {
    $this->actingAs(User::factory()->create());
    $url = 'https://api.example.org:8443/api/platforms';
    $id = $this->postJson($url, ['vendor' => 'douyin', 'type' => 'miniapp', 'name' => '示例', 'app_id' => 'tt_example', 'config' => ['app_secret' => 'application', 'webhook_app_secret' => 'webhook']])->assertCreated()->assertJsonMissingPath('data.config')->json('data.id');
    $callbackKey = (new Sqids(minLength: 10))->encode([$id]);
    $detail = "$url/$id";
    $model = Platform::findOrFail($id)->loadConfiguration();
    $this->assertNotSame('webhook', $model->getRawOriginal('webhook_app_secret'));
    $this->assertArrayNotHasKey('webhook_app_secret', $model->toArray());
    $this->getJson($detail)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('data.config', [
        'app_secret' => 'application', 'host' => 'api.example.org', 'server_url' => "https://api.example.org:8443/callback/message/$callbackKey", 'webhook_app_secret' => 'webhook',
    ]);
    $this->getJson($url)->assertJsonMissingPath('data.list.0.config');
    $this->patchJson($detail, ['config' => ['webhook_app_secret' => 'replacement']])->assertOk();
    $this->patchJson($detail, ['status' => false])->assertOk();
    $this->getJson($detail)->assertJsonPath('data.config.webhook_app_secret', 'replacement')->assertJsonPath('data.config.app_secret', 'application');
    $this->patchJson($detail, ['config' => ['webhook_app_secret' => '']])->assertOk();
    $this->getJson($detail)->assertJsonPath('data.config.webhook_app_secret', null);
});

test('douyin computed and unsupported fields return 422 and webhook credentials stay scoped to douyin miniapps', function () {
    $this->actingAs(User::factory()->create());
    $platform = Platform::factory()->create(['vendor' => 'douyin']);
    foreach (['request_domains' => [], 'token' => 'x', 'server_url' => 'https://example.com', 'webhook_app_secret' => ['x']] as $key => $value) {
        $this->patchJson('/api/platforms/'.$platform->id, ['config' => [$key => $value]])->assertUnprocessable();
    }
    foreach (['wechat', 'kuaishou'] as $vendor) {
        $other = Platform::factory()->create(compact('vendor'));
        $this->patchJson('/api/platforms/'.$other->id, ['config' => ['webhook_app_secret' => 'x']])->assertUnprocessable();
    }
});
