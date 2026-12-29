<?php

namespace App\Http\Requests;

use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

/** 一般ユーザーと管理者のログインで同じ入力の決まりを使う */
class LoginRequest extends FortifyLoginRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'メールアドレスを入力してください',
            'email.*' => 'メールアドレスの形式で入力してください',
            'password.*' => 'パスワードを入力してください',
        ];
    }
}
