<?php

use App\Models\Platform;
use App\Models\User;
use Sqids\Sqids;

test('kuaishou defaults require authentication and return only the hostname', function () {
    $url = 'https://ks.example.org:8443/api/platforms/kuaishou/miniapp/defaults';
    $this->getJson($url)->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson($url)->assertOk()
        ->assertJsonPath('data', ['host' => 'ks.example.org']);
});

test('kuaishou keeps its secret encrypted and derives domains from the current request', function () {
    $this->actingAs(User::factory()->create());
    $url = 'https://ks.example.org:8443/api/platforms';
    $id = $this->postJson($url, ['vendor' => 'kuaishou', 'type' => 'miniapp', 'name' => '示例', 'app_id' => 'app', 'config' => ['app_secret' => 'secret']])->assertCreated()->json('data.id');
    $callbackKey = (new Sqids(minLength: 10))->encode([$id]);
    $detail = Platform::findOrFail($id)->loadConfiguration();
    $this->assertNotSame('secret', $detail->getRawOriginal('app_secret'));
    $this->assertSame(['platform_id', 'app_secret'], array_keys($detail->getAttributes()));
    $this->patchJson("$url/$id", ['config' => ['app_secret' => '']])->assertOk();
    $this->getJson("$url/$id")->assertOk()->assertJsonPath('data.config', ['app_secret' => 'secret', 'host' => 'ks.example.org', 'server_url' => "https://ks.example.org:8443/callback/message/$callbackKey"]);
    $this->patchJson("$url/$id", ['config' => ['app_secret' => 'updated']])->assertOk();
    $this->getJson("http://127.0.0.1:8000/api/platforms/$id")->assertJsonPath('data.config', ['app_secret' => 'updated', 'host' => '127.0.0.1', 'server_url' => "http://127.0.0.1:8000/callback/message/$callbackKey"]);
    $this->deleteJson("$url/$id")->assertOk();
    $this->assertDatabaseMissing('platform_kuaishou_miniapp', ['platform_id' => $id]);
});

test('unsupported miniapp settings return 422', function () {
    $this->actingAs(User::factory()->create());
    $platform = Platform::factory()->create(['vendor' => 'kuaishou']);
    foreach (['host', 'request_domains', 'socket_domains', 'upload_file_domains', 'download_file_domains', 'udp_domains', 'server_url', 'token', 'encoding_aes_key'] as $key) {
        $this->patchJson('/api/platforms/'.$platform->id, ['config' => [$key => 'invalid']])
            ->assertUnprocessable()->assertJsonStructure(['data' => ['errors' => ['config']]]);
    }
    $other = Platform::factory()->create(['type' => 'official']);
    $this->patchJson('/api/platforms/'.$other->id, ['config' => ['token' => 'no']])->assertUnprocessable();
});
