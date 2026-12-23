<?php
namespace App\Support;

class PasswordPolicy
{
    public static function rules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'min:6', 'max:64',
            function ($attribute, $value, $fail) {
                if (is_string($value) && preg_match('/^\s+$/u', $value)) $fail('Mật khẩu không được chỉ gồm khoảng trắng.');
            }];
    }
}
