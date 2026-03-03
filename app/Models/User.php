<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'role',
        'terms_accepted',
        'connections',
        'posts_count',
        'sponsored',
        'websites',
        'phones',
        'location',
        'additional_locations',
        'additional_emails',
        'additional_phones',
        'profession',
        'profile_image',
        'profile_set_up',
        'handyman_details',
        'shown_informations',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'terms_accepted' => 'boolean',
            'profile_set_up' => 'boolean',
            'sponsored' => 'boolean',
            'websites' => 'array',
            'phones' => 'array',
            'location' => 'array',
            'additional_locations' => 'array',
            'additional_emails' => 'array',
            'additional_phones' => 'array',
            'profession' => 'array',
            'handyman_details' => 'array',
            'shown_informations' => 'array',
        ];
    }

    public function chatRooms(): BelongsToMany
    {
        return $this->belongsToMany(ChatRoom::class);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }
}
