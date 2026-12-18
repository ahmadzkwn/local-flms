<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'open_for_friendlies' => 'boolean',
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
}