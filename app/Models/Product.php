<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'name',
        'category',
        'badge',
        'thumbnail',
        'preview',
        'tagline',
        'description',
        'devices',
        'scope',
        'support',
        'price',
        'original_price',
        'duration_label',
        'duration_days',
        'app_file_path',
        'app_file_name',
        'download_code',
        'sort_order',
    ];

    protected $casts = [
        'preview' => 'array',
    ];

    public function guides(): HasMany
    {
        return $this->hasMany(Guide::class);
    }
}
