<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'sanpham1';

    protected $primaryKey = 'masp';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    public function scopeSellable($query)
    {
        return $query->where('enable',1)->whereNull('deleted_at')->whereIn('nhom_id', \App\Models\Category::where('visible',true)->select('id'));
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'nhom_id');
    }
}
