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
            'home_score' => 'integer',
            'away_score' => 'integer',
            'round' => 'integer',
            'bracket_slot' => 'integer',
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

    public function officiatingRequests()
    {
        return $this->hasMany(OfficiatingRequest::class);
    }

    // The one request waiting for a referee's answer (one at a time per fixture)
    public function pendingRefereeRequest()
    {
        return $this->hasOne(OfficiatingRequest::class)
            ->where('status', OfficiatingRequest::STATUS_PENDING);
    }

    public function submittedByTeam()
    {
        return $this->belongsTo(Team::class, 'submitted_by_team_id');
    }

    // Knockout: team that advances (set explicitly when the score is level)
    public function winnerTeam()
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function goals()
    {
        return $this->hasMany(FixtureGoal::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Scores can only be logged once the match has started (kick-off time reached).
     */
    public function hasKickedOff(): bool
    {
        return $this->match_date !== null && $this->match_date->lte(now());
    }

    public function kickOffLabel(): string
    {
        return $this->match_date?->format('D, d M Y • g:i A') ?? 'TBD';
    }

    public function involves(int $teamId): bool
    {
        return $this->home_team_id === $teamId || $this->away_team_id === $teamId;
    }

    /**
     * Winner of a completed match (null for a draw without a designated winner).
     */
    public function winnerId(): ?int
    {
        if (! $this->isCompleted()) {
            return null;
        }

        if ($this->home_score > $this->away_score) {
            return $this->home_team_id;
        }

        if ($this->away_score > $this->home_score) {
            return $this->away_team_id;
        }

        return $this->winner_team_id;
    }
}