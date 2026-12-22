<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'price', 'tax_percentage', 'stock'];

    protected $casts = [
        'price' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'stock' => 'integer',
    ];

    public function scopeLowStock(Builder $query, int $threshold): void
    {
        $query->where('stock', '<', $threshold);
    }
}
