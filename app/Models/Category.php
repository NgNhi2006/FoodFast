<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'sanpham_nhom';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];
}
