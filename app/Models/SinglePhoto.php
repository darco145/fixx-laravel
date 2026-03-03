<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SinglePhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'path',
        'description',
        'upload_time',
    ];

    protected function casts(): array
    {
        return [
            'upload_time' => 'datetime',
        ];
    }
}
