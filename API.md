# w7-engine-v5 普通 JSON API 响应规范

后端和管理端共用本规范。适用范围为主系统的普通 JSON API。平台回调、文件下载、模块代理、事件流和健康检查遵循各自协议。

## 控制器与服务

```php
return $this->success();
return $this->success(new UserResource($user));
return $this->success(['id' => $id], status: 201);
return $this->success(['task_id' => $id], status: 202);
return $this->success(message: '设置已保存，重启后生效');
```

控制器继承 App\Http\Controllers\Controller。成功时统一调用 success，默认 HTTP 200，message 默认为「操作成功」。只有需要补充提示时才传 message。直接传入 Laravel 的 LengthAwarePaginator 时，data 包含 list、total、page、page_size、last_page。空列表返回 []，无数据返回 null。分页前先校验 page 和 page_size，建议默认每页 20 条，上限 100 条。

```php
throw new BusinessException('用户名已存在');
throw new BusinessException('用户名或密码错误', 401);
throw new BusinessException('模块已安装', 409, ['id' => $id]);
```

控制器和服务均可抛 App\Exceptions\BusinessException。第一个参数为提示内容，第二个参数为 HTTP 状态码，限 4xx，默认 400。第三个参数为可选数据。只有可公开的提示和数据可放入业务异常。新增异常可继承该类。系统故障交给 Laravel 记录，禁止将底层异常原文传给客户端。

## 返回字段与状态码

```json
{"code":0,"message":"操作成功","data":null}
```

成功时 HTTP 为 200、201 或 202，code 固定为整数 0。失败时 code 与实际 HTTP 状态码一致。message 用于展示，data 用于传递数据。

| HTTP | 处理约定 |
|---|---|
| 400 | 默认业务异常 |
| 401 | 登录接口就地提示凭证错误，受保护接口清理当前失效会话 |
| 403 | 无操作权限 |
| 404 | 资源不存在 |
| 405 | 方法不允许，保留 Allow |
| 409 | 资源冲突 |
| 422 | 验证失败，字段错误保存在 data.errors |
| 429 | 请求过于频繁，保留 Retry-After |
| 5xx | 系统错误，隐藏内部异常详情 |

## 前端调用

Axios 拦截器返回成功响应体，业务页面用 res.data 读取数据。根据 HTTP 状态和请求接口处理错误，禁止按提示文字判断。错误对象保留 error.response，表单可从 error.response.data.data.errors 读取字段错误。登录错误由登录页展示，其余默认由拦截器提示。Mock 与实际接口使用同一结构。变更协议时同步更新前端、Mock 和接口测试。
