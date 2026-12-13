<?php

namespace App\Models;

use App\Enums\ShareStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReelShare extends Model
{
    protected $fillable = ['status', 'status_updated_at', 'post_url'];

    protected function casts(): array
    {
        return ['status' => ShareStatus::class, 'status_updated_at' => 'datetime'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FacebookGroup::class, 'facebook_group_id');
    }
}
