<?php

namespace App\Models;

use App\Support\Contact;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'open_for_friendlies' => 'boolean',
            'whatsapp_visible' => 'boolean',
        ];
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function players()
    {
        return $this->belongsToMany(Player::class)
            ->withPivot('role', 'jersey_number', 'position', 'status', 'appearances', 'goals', 'assists', 'yellow_cards', 'red_cards')
            ->withTimestamps();
    }

    public function leagues()
    {
        return $this->belongsToMany(League::class)
            ->withPivot('status', 'queue_position', 'source', 'draw_slot', 'played', 'won', 'drawn', 'lost', 'goals_for', 'goals_against', 'points')
            ->withTimestamps();
    }

    public function homeFixtures()
    {
        return $this->hasMany(Fixture::class, 'home_team_id');
    }

    public function awayFixtures()
    {
        return $this->hasMany(Fixture::class, 'away_team_id');
    }

    public function crestUrl(): ?string
    {
        return Media::url($this->crest);
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover_photo);
    }

    /** Team WhatsApp button: shown unless the manager hid it (the manager always sees it). */
    public function whatsappLinkFor(?User $viewer, ?string $text = null): ?string
    {
        if (! $this->whatsapp_visible && $viewer?->id !== $this->manager_id) {
            return null;
        }

        return Contact::whatsapp($this->whatsapp_number, $text);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name)))
            ->reject(fn ($word) => in_array(mb_strtoupper($word), ['FC', 'F.C.', 'CF', 'SC', 'UTD'], true))
            ->filter()->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->join('') ?: 'FC';
    }
}
