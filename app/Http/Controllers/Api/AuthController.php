<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');
        if (! $guard->validate($credentials + ['status' => true])) {
            throw new BusinessException('用户名或密码错误', 401);
        }

        /** @var User $user */
        $user = $guard->getLastAttempted();
        $token = $user->createToken('w7-engine-v5-ui', ['*'], now()->addHours(12));

        return $this->success(['token' => $token->plainTextToken]);
    }

    public function info(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success(new UserResource($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success();
    }
}
