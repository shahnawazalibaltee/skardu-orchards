<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'type',
        'name',
        'organization',
        'email',
        'phone',
        'location',
        'topic',
        'estimated_quantity',
        'message',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'estimated_quantity' => 'integer',
        ];
    }
}
