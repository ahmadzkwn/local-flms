<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'avatar',
        'bio',
        'district',
        'state',
        'whatsapp_number',
        'instagram_handle',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    // Linked Player profile (nullable until user creates or claims a Player card)
    public function player()
    {
        return $this->hasOne(Player::class);
    }

    // Teams created and managed by this user
    public function managedTeams()
    {
        return $this->hasMany(Team::class, 'manager_id');
    }

    // Leagues administered by this user
    public function administeredLeagues()
    {
        return $this->hasMany(League::class, 'admin_id');
    }

    // Optional referee profile
    public function refereeProfile()
    {
        return $this->hasOne(RefereeProfile::class);
    }

    // Officiating requests this user received as a referee
    public function refereeRequests()
    {
        return $this->hasMany(OfficiatingRequest::class, 'referee_id');
    }

    // Officiating requests this user sent as a team manager / league admin
    public function sentRefereeRequests()
    {
        return $this->hasMany(OfficiatingRequest::class, 'requested_by');
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }
}