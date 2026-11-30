<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'short_description',
        'price',
        'offer_price',
        'stock',
        'status',
        'category_id',
        'type',
        'author',
        'publisher',
        'isbn',
        'language',
        'edition',
        'pages',
    ];

    public function scopeBooks($query)
    {
        return $query->where('type', 'book');
    }

    public function scopeStoreItems($query)
    {
        return $query->where('type', 'product');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
