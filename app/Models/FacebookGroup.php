<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacebookGroup extends Model
{
    protected $fillable = ['name', 'url', 'url_key', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
