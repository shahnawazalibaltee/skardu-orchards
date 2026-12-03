<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;

class JournalPost extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'category',
        'excerpt',
        'body',
        'cover_image',
        'cover_alt',
        'author_name',
        'read_time_minutes',
        'meta_title',
        'meta_description',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'read_time_minutes' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getCoverImageUrlAttribute(): string
    {
        return MediaService::url($this->cover_image ?: 'assets/images/origin-skardu-valley.jpg');
    }
}
