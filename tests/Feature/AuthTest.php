<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('login returns a bearer token and logout revokes only that session', function () {
    $user = User::factory()->create(['username' => 'operator']);
    $other = $user->createToken('another device')->plainTextToken;
    $token = $this->postJson('/api/user/login', ['username' => 'operator', 'password' => 'password'])
        ->assertOk()->assertJsonPath('code', 0)->assertJsonPath('message', '操作成功')->json('data.token');

    $this->withToken($token)->postJson('/api/user/info')->assertOk()
        ->assertJsonPath('message', '操作成功')->assertJsonPath('data.username', 'operator')->assertJsonMissingPath('data.password');
    Auth::forgetGuards();
    $this->postJson('/api/user/logout')->assertOk()->assertExactJson(['code' => 0, 'message' => '操作成功', 'data' => null]);
    Auth::forgetGuards();
    $this->postJson('/api/user/info')->assertUnauthorized();
    Auth::forgetGuards();
    $this->withToken($other)->postJson('/api/user/info')->assertOk();
});

test('invalid credentials and disabled accounts cannot log in', function () {
    $user = User::factory()->create();
    $this->postJson('/api/user/login', ['username' => $user->username, 'password' => 'invalid'])->assertUnauthorized()->assertJsonPath('code', 401);
    $user->status = false;
    $user->save();
    $this->postJson('/api/user/login', ['username' => $user->username, 'password' => 'password'])->assertUnauthorized()->assertJsonPath('code', 401);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('expired tokens and disabled users lose access', function () {
    $user = User::factory()->create();
    $token = $user->createToken('expired', ['*'], now()->subMinute());
    $this->withToken($token->plainTextToken)->postJson('/api/user/info')->assertUnauthorized();
    $current = $user->createToken('current');
    $user->status = false;
    $user->save();
    $this->withToken($current->plainTextToken)->postJson('/api/user/info')->assertUnauthorized();
});

test('login requires credentials and limits requests', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/user/login')->assertUnprocessable()->assertJsonPath('code', 422)->assertJsonStructure(['data' => ['errors' => ['username', 'password']]]);
    }
    $this->postJson('/api/user/login')->assertTooManyRequests()->assertJsonPath('code', 429)->assertHeader('Retry-After');
});

test('anonymous requests are rejected', function () {
    $this->postJson('/api/user/info')->assertUnauthorized()->assertJsonPath('code', 401);
    $this->postJson('/api/user/logout')->assertUnauthorized();
});
