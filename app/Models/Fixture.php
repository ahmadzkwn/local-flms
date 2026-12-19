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

    /**
     * Friendlies: the team that sent the proposal (or the new date) that is waiting
     * for the other team's answer. Older proposals did not record it: the home team
     * was always the proposer then.
     */
    public function proposerTeamId(): int
    {
        return $this->submitted_by_team_id ?? $this->home_team_id;
    }

    public function proposerTeam(): ?Team
    {
        return $this->proposerTeamId() === $this->home_team_id ? $this->homeTeam : $this->awayTeam;
    }

    /**
     * The opponent of the given team in this match.
     */
    public function opponentOf(int $teamId): ?Team
    {
        return $this->home_team_id === $teamId ? $this->awayTeam : $this->homeTeam;
    }

    /** Friendly proposals sent by this team. */
    public function scopeProposedBy($query, int $teamId)
    {
        return $query->where(function ($q) use ($teamId) {
            $q->where('submitted_by_team_id', $teamId)
              ->orWhere(fn ($legacy) => $legacy->whereNull('submitted_by_team_id')->where('home_team_id', $teamId));
        });
    }

    /** Friendly proposals this team still has to answer. */
    public function scopeAwaitingAnswerFrom($query, int $teamId)
    {
        return $query->where(function ($q) use ($teamId) {
            $q->where(fn ($p) => $p->whereNotNull('submitted_by_team_id')->where('submitted_by_team_id', '!=', $teamId))
              ->orWhere(fn ($legacy) => $legacy->whereNull('submitted_by_team_id')->where('away_team_id', $teamId));
        })->where(fn ($q) => $q->where('home_team_id', $teamId)->orWhere('away_team_id', $teamId));
    }

    /**
     * Friendly proposals whose date has passed can't be played any more:
     * mark them declined so they leave both teams' lists. Runs when the
     * friendlies pages load and hourly from the scheduler.
     */
    public static function declineExpiredProposals(): int
    {
        return static::whereNull('league_id')
            ->where('status', 'requested')
            ->where('match_date', '<', now())
            ->update(['status' => 'declined', 'updated_at' => now()]);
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