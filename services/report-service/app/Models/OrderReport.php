<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class OrderReport extends Model
{
    protected $primaryKey = 'order_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['items' => 'array', 'products_ready' => 'boolean'];
    protected $appends = ['id'];

    public function getIdAttribute(): int
    {
        return (int) $this->attributes['order_id'];
    }
}
