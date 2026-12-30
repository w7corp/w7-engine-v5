<?php

namespace App\Http\Requests;

use App\Models\WechatConfig;

class WechatRules
{
    /** @return array<string,list<string>> */
    public static function rules(): array
    {
        $rules = ['config.original_id' => ['nullable', 'string', 'max:100']];
        foreach (WechatConfig::LENGTHS as $field => $length) {
            $rules["config.$field"] = ['bail', 'sometimes', 'required', 'string', "size:$length", 'alpha_num:ascii'];
        }

        return $rules;
    }

    /** @return array<string,string> */
    public static function messages(): array
    {
        $messages = ['config.original_id.max' => '原始ID不能超过 100 个字符'];
        foreach (WechatConfig::LENGTHS as $field => $length) {
            $name = $field === 'token' ? 'Token' : 'EncodingAESKey';
            foreach (['required', 'string', 'size', 'alpha_num'] as $rule) {
                $messages["config.$field.$rule"] = "$name 必须为 $length 位数字或大小写字母";
            }
        }

        return $messages;
    }
}
