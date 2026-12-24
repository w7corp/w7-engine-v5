<?php

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

test('success normalizes paginated data and keeps the chosen status', function () {
    $controller = new class extends Controller
    {
        public function index(): JsonResponse
        {
            return $this->success(new LengthAwarePaginator([5 => 'last'], 3, 2, 2));
        }

        public function store(): JsonResponse
        {
            return $this->success(['id' => 7], '创建成功', 201);
        }
    };

    expect($controller->index()->getData(true))->toBe([
        'code' => 0, 'message' => '操作成功',
        'data' => ['list' => ['last'], 'total' => 3, 'page' => 2, 'page_size' => 2, 'last_page' => 2],
    ]);
    $response = $controller->store();
    expect($response->getStatusCode())->toBe(201)
        ->and($response->getData(true))->toBe(['code' => 0, 'message' => '创建成功', 'data' => ['id' => 7]]);
});

test('business errors accept a message with an optional HTTP status and data', function () {
    Route::get('/api/plain', fn () => throw new BusinessException('操作不允许'));
    Route::get('/api/conflict', fn () => throw new BusinessException('重复提交', 409, ['id' => 7]));

    $this->getJson('/api/plain')->assertBadRequest()->assertExactJson([
        'code' => 400, 'message' => '操作不允许', 'data' => null,
    ]);
    $this->getJson('/api/conflict')->assertConflict()->assertExactJson([
        'code' => 409, 'message' => '重复提交', 'data' => ['id' => 7],
    ]);
});

test('framework errors retain HTTP headers and hide internal messages', function () {
    Route::get('/api/failure', fn () => throw new RuntimeException('private details'));
    Route::get('/api/busy', fn () => abort(503, 'private details', ['Retry-After' => '30']));
    $this->getJson('/api/missing')->assertNotFound()->assertJsonPath('code', 404);
    $this->getJson('/api/user/login')->assertStatus(405)->assertHeader('Allow', 'POST')->assertJsonPath('code', 405);
    $this->getJson('/api/busy')->assertStatus(503)->assertJsonPath('code', 503)->assertHeader('Retry-After', '30')->assertDontSee('private details');
    $this->getJson('/api/failure')->assertStatus(500)->assertExactJson([
        'code' => 500, 'message' => '系统内部错误，请稍后重试', 'data' => null,
    ]);
});
