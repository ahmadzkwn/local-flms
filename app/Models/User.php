<?php

namespace App\Models;

use App\Support\Contact;
use App\Support\Media;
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
        'cover_photo',
        'bio',
        'district',
        'state',
        'whatsapp_number',
        'whatsapp_visible',
        'show_location',
        'discoverable',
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
            'whatsapp_visible' => 'boolean',
            'show_location' => 'boolean',
            'discoverable' => 'boolean',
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

    /** Up to two capital letters for the round avatar when there is no photo. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('') ?: '?';
    }

    public function avatarUrl(): ?string
    {
        return Media::url($this->avatar);
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover_photo);
    }

    public function profileUrl(): string
    {
        return route('profile.show', ['user' => $this->username]);
    }

    public function locationLabel(): ?string
    {
        $parts = array_filter([$this->district, $this->state]);

        return $parts ? implode(', ', $parts) : null;
    }

    /**
     * wa.me link for the profile's WhatsApp button: only when the owner switched it on
     * (the owner always sees their own number).
     */
    public function whatsappLinkFor(?User $viewer): ?string
    {
        if (! $this->whatsapp_visible && $viewer?->id !== $this->id) {
            return null;
        }

        return Contact::whatsapp($this->whatsapp_number);
    }

    /** The team this user plays for or manages (managed team first). */
    public function primaryTeam(): ?Team
    {
        return $this->managedTeams()->first()
            ?? $this->player?->teams()->wherePivot('status', 'approved')->first();
    }
}