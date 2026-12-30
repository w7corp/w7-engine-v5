<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImageUploadRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=1,min_height=1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => '请选择图片',
            'file.file' => '请选择有效的图片文件',
            'file.uploaded' => '图片上传失败，请检查文件大小是否超过 2MB',
            'file.max' => '图片大小不能超过 2MB',
            'file.mimes' => '仅支持 JPG、PNG 和 WebP 图片',
            'file.dimensions' => '无法识别图片，请检查文件是否有效',
        ];
    }
}
