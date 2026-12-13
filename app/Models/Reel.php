<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reel extends Model
{
    protected $fillable = ['title', 'url', 'url_key', 'caption'];

    public function shares(): HasMany
    {
        return $this->hasMany(ReelShare::class);
    }
}
