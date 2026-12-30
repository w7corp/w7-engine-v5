<?php

namespace App\Http\Requests;

use App\Models\Platform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('app_secret') && is_array($this->input('config', []))) {
            $this->merge(['config' => $this->input('config', []) + ['app_secret' => $this->input('app_secret')]]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? ['required'] : ['sometimes', 'required'];
        $vendor = is_string($this->input('vendor')) ? $this->input('vendor') : '';

        $platform = $this->route('platform');
        $type = $platform instanceof Platform ? $platform->getAttribute('type') : $this->input('type');
        $fields = ['app_secret'];
        $extra = [];
        $owner = $platform instanceof Platform ? $platform->getAttribute('vendor') : $vendor;
        if ($owner === 'wechat' && in_array($type, ['official', 'miniapp'], true)) {
            $fields = [...$fields, 'original_id', 'token', 'encoding_aes_key'];
            $extra = WechatRules::rules();
        } elseif ($type === 'miniapp' && $owner === 'douyin') {
            $fields[] = 'webhook_app_secret';
            $extra['config.webhook_app_secret'] = ['nullable', 'string', 'max:2048'];
        }

        return [
            'vendor' => $creating ? ['required', 'string', Rule::in(array_keys(Platform::TYPES))] : ['missing'],
            'type' => $creating ? ['required', 'string', Rule::in(array_keys(Platform::TYPES[$vendor] ?? []))] : ['missing'],
            'name' => [...$required, 'string', 'max:100'],
            'app_id' => [...$required, 'string', 'max:191'],
            'config.app_secret' => [$creating ? 'required' : 'nullable', 'string', 'max:2048'],
            'logo' => ['bail', 'nullable', 'string', 'max:255', is_string($this->input('logo')) && str_starts_with($this->input('logo'), '/')
                ? 'regex:~^/storage/uploads/images/[0-9]{4}/[0-9]{2}/[a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp)$~D'
                : 'url:http,https'],
            'status' => ['boolean'],
            'remark' => ['nullable', 'string', 'max:500'],
            'config' => ['array:'.implode(',', $fields)],
            ...$extra,
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            ...WechatRules::messages(),
            'vendor.in' => '不支持该平台厂商',
            'type.in' => '该厂商不支持此平台类型',
            'name.required' => '请输入平台名称',
            'app_id.required' => '请输入 AppID',
            'config.app_secret.required' => '请输入 AppSecret',
            'config.webhook_app_secret.max' => 'Webhook AppSecret 不能超过 2048 个字符',
            'logo.url' => '请上传有效的 Logo',
            'logo.regex' => 'Logo 路径无效',
            'config.array' => '配置包含当前平台不支持的字段',
            'missing' => '不允许修改此字段',
        ];
    }
}
