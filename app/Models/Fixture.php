<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fixture extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'match_date' => 'datetime',
        ];
    }

    public function league()
    {
        return $this->belongsTo(League::class);
    }

    public function homeTeam()
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam()
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function referee()
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    public function submittedByTeam()
    {
        return $this->belongsTo(Team::class, 'submitted_by_team_id');
    }
}