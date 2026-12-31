<?php

use App\Models\Platform;
use App\Models\User;
use Sqids\Sqids;

test('wechat defaults require authentication with 401', function (string $type) {
    $this->postJson("/api/platforms/wechat/$type/defaults")->assertUnauthorized();
})->with(['official', 'miniapp']);

test('wechat developer settings use server address and current host and only persist saved keys', function (string $type) {
    $this->actingAs(User::factory()->create());
    $this->withServerVariables(['SERVER_ADDR' => '10.0.0.7', 'REMOTE_ADDR' => '192.0.2.10']);
    $url = 'https://api.example.org:8443/api/platforms';
    $defaults = $this->postJson($url."/wechat/$type/defaults")->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('data.server_ip', '10.0.0.7')
        ->assertJsonPath('data.host', 'api.example.org')->assertJsonPath('data.server_url', null)->json('data');
    $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{32}$/D', $defaults['token']);
    $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{43}$/D', $defaults['encoding_aes_key']);
    $settings = ['original_id' => 'gh_demo', 'token' => $defaults['token'], 'encoding_aes_key' => $defaults['encoding_aes_key']];
    $id = $this->postJson($url, ['vendor' => 'wechat', 'type' => $type, 'name' => '示例', 'app_id' => 'wx_example', 'config' => $settings + ['app_secret' => 'secret']])->assertCreated()->json('data.id');
    $callbackKey = (new Sqids(minLength: 10))->encode([$id]);
    $detail = $url.'/'.$id;
    $this->getJson($detail)->assertOk()->assertJson(['data' => ['config' => $settings]])->assertJsonPath('data.config.server_url', "https://api.example.org:8443/callback/message/$callbackKey");
    $new = $this->postJson($url."/wechat/$type/defaults")->assertOk()->json('data');
    foreach (['token', 'encoding_aes_key'] as $key) {
        $this->assertNotSame($new[$key], $settings[$key]);
        $this->assertDatabaseMissing("platform_wechat_$type", [$key => $settings[$key]]);
    }
    $this->getJson($detail)->assertJson(['data' => ['config' => $settings]]);
    $this->patchJson($detail, ['config' => ['token' => $new['token']]])->assertOk();
    $this->getJson("https://new.example.org/api/platforms/$id")->assertJsonPath('data.config.host', 'new.example.org')
        ->assertJsonPath('data.config.server_url', "https://new.example.org/callback/message/$callbackKey")
        ->assertJsonPath('data.config.token', $new['token'])->assertJsonPath('data.config.encoding_aes_key', $settings['encoding_aes_key']);
    $this->getJson($url)->assertJsonMissingPath('data.list.0.config');
})->with(['official', 'miniapp']);

test('wechat generates missing keys and never substitutes the client IP', function (string $type) {
    $this->actingAs(User::factory()->create());
    $this->withServerVariables(['SERVER_ADDR' => '', 'REMOTE_ADDR' => '192.0.2.2']);
    $platform = Platform::factory()->create(compact('type'));
    $config = $this->getJson('/api/platforms/'.$platform->id)->assertOk()->assertJsonPath('data.config.server_ip', null)->json('data.config');
    $this->assertSame(32, strlen($config['token']));
    $this->assertSame(43, strlen($config['encoding_aes_key']));
})->with(['official', 'miniapp']);

test('invalid secrets and writes to computed wechat settings return 422', function ($key, $value) {
    $this->actingAs(User::factory()->create());
    $platform = Platform::factory()->create();
    $this->patchJson('/api/platforms/'.$platform->id, ['config' => [$key => $value]])->assertUnprocessable();
})->with([
    ['token', 'short'], ['token', str_repeat('_', 32)], ['encoding_aes_key', str_repeat('a', 44)], ['encoding_aes_key', null],
    ['ip_whitelist', ['192.0.2.1']], ['server_ip', '192.0.2.1'], ['request_domains', []], ['server_url', 'https://example.org'], ['host', 'example.org'],
]);

test('other miniapps reject wechat developer fields', function () {
    $this->actingAs(User::factory()->create());
    foreach (['douyin', 'kuaishou'] as $vendor) {
        $other = Platform::factory()->create(compact('vendor'));
        $this->patchJson('/api/platforms/'.$other->id, ['config' => ['original_id' => 'gh_example']])->assertUnprocessable();
    }
});

test('message callbacks only resolve the canonical Sqid for an existing platform', function () {
    $platform = Platform::factory()->create(['id' => 13]);
    $url = '/callback/message/2KY5XM6frI';
    $this->get($url)->assertStatus(501);
    $this->post($url)->assertStatus(501);

    $multiple = (new Sqids(minLength: 10))->encode([13, 1]);
    foreach (['13', 'invalid', '2KY5XM6frX', '2KY5XM6frI123', $multiple] as $invalid) {
        $this->get('/callback/message/'.$invalid)->assertNotFound();
    }

    $platform->delete();
    $this->post($url)->assertNotFound();
});

test('official accounts reject computed addresses and miniapp domain fields with 422', function () {
    $this->actingAs(User::factory()->create());
    $account = Platform::factory()->create(['type' => 'official']);
    foreach (['host', 'server_url', 'server_ip', 'request_domains', 'js_domain'] as $key) {
        $this->patchJson('/api/platforms/'.$account->id, ['config' => [$key => 'invalid']])->assertUnprocessable();
    }
    $this->postJson('/api/platforms/wechat/invalid/defaults')->assertNotFound();
});
