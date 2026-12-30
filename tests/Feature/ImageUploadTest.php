<?php

use App\Models\Platform;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('upload requires authentication with 401', function () {
    $this->postJson('/api/upload/image')->assertUnauthorized();
});

test('uploaded image can be saved, replaced by a legacy URL and removed', function (string $extension) {
    $disk = Storage::fake('public');
    $this->actingAs(User::factory()->create());
    $file = UploadedFile::fake()->image("original.$extension", 200, 200);
    $path = $this->postJson('/api/upload/image', ['file' => $file])
        ->assertCreated()->assertJsonPath('code', 0)->json('data.path');
    $this->assertMatchesRegularExpression('~^/storage/uploads/images/\d{4}/\d{2}/[a-zA-Z0-9]{40}\.'.$extension.'$~', $path);
    $disk->assertExists(substr($path, strlen('/storage/')));
    $platform = Platform::factory()->create();
    $uri = '/api/platforms/'.$platform->id;
    foreach ([$path, 'https://example.com/logo.png', null] as $logo) {
        $this->patchJson($uri, compact('logo'))->assertOk();
        $this->getJson($uri)->assertJsonPath('data.logo', $logo);
    }
    $this->patchJson($uri, ['logo' => '/storage/uploads/images/../private.txt'])->assertUnprocessable();
})->with(['jpg', 'png', 'webp']);

test('invalid or oversized images return 422 without writing files', function () {
    $disk = Storage::fake('public');
    $this->actingAs(User::factory()->create());
    foreach ([UploadedFile::fake()->image('large.png')->size(2049), UploadedFile::fake()->image('foo.gif'), UploadedFile::fake()->createWithContent('fake.jpg', 'not an image')] as $file) {
        $this->postJson('/api/upload/image', compact('file'))->assertUnprocessable()->assertJsonStructure(['data' => ['errors' => ['file']]]);
    }
    $this->assertEmpty($disk->allFiles());
});
