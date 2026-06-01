<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    use HasFactory;

    public const STATUSES = ['idea', 'scripted', 'in_production', 'ready', 'published', 'archived'];

    protected $fillable = [
        'title', 'idea', 'audience', 'tone', 'language', 'status', 'notes',
    ];

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }
}
