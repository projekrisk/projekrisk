<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineService extends Model
{
    protected $fillable = [
        'name',
        'type',
        'tagline',
        'action_label',
        'url',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
