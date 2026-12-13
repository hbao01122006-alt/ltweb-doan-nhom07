<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class AccountRules
{
    public static function profile(): array
    {
        return [
            'ho_ten' => ['required', 'string', 'max:120'],
            'so_dien_thoai' => ['nullable', 'string', 'regex:/^(?:0[0-9]{9,10}|\+84[0-9]{9,10})$/D'],
        ];
    }

    public static function password(): array
    {
        return [
            'required', 'string', 'confirmed', Password::min(8)->letters()->numbers(),
            function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Mật khẩu được dùng tối đa 72 byte và phải là văn bản hợp lệ.');
                }
            },
        ];
    }
}
