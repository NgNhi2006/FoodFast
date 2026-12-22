<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $table = 'taikhoan';

    protected $primaryKey = 'tendangnhap';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['tendangnhap', 'matkhau', 'hoten', 'email', 'enable'];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEnabled(): bool
    {
        return (int) $this->enable === 1;
    }

    protected $hidden = ['matkhau','two_factor_secret','two_factor_recovery_codes'];
}
