<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fixture extends Model
{
    public const STATUS_REQUESTED = 'requested';                       // Friendly proposal sent
    public const STATUS_SCHEDULED = 'scheduled';                       // Accepted friendly / league match to play
    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation'; // One team logged the score, waiting for the other team
    public const STATUS_PENDING_APPROVAL = 'pending_approval';         // League: both teams agree, waiting for the league admin
    public const STATUS_DISPUTED = 'disputed';                         // League: the other team disputed, the league admin decides
    public const STATUS_COMPLETED = 'completed';                       // Verified final result
    public const STATUS_DECLINED = 'declined';

    /** A score has been reported but is not final yet (it does not count anywhere). */
    public const REPORT_STATUSES = [self::STATUS_PENDING_CONFIRMATION, self::STATUS_PENDING_APPROVAL, self::STATUS_DISPUTED];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'match_date' => 'datetime',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'round' => 'integer',
            'bracket_slot' => 'integer',
            'correction' => 'array',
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

    // Friendly: the team that asked to edit or delete this verified result
    public function correctionByTeam()
    {
        return $this->belongsTo(Team::class, 'correction_by_team_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFriendly(): bool
    {
        return $this->league_id === null;
    }

    /** A team reported a score that is still being checked (by the opponent or the league admin). */
    public function hasScoreReport(): bool
    {
        return in_array($this->status, self::REPORT_STATUSES, true);
    }

    /** League: the score report is waiting for the league admin (agreed or disputed). */
    public function awaitsAdmin(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING_APPROVAL, self::STATUS_DISPUTED], true);
    }

    public function hasPendingCorrection(): bool
    {
        return ! empty($this->correction);
    }

    public function opponentOf(int $teamId): int
    {
        return $this->home_team_id === $teamId ? $this->away_team_id : $this->home_team_id;
    }

    /**
     * Result for one team of a completed match: W, D or L (a level score is D, as in the team record).
     */
    public function resultFor(int $teamId): ?string
    {
        if (! $this->isCompleted() || ! $this->involves($teamId)) {
            return null;
        }

        $for = $this->home_team_id === $teamId ? $this->home_score : $this->away_score;
        $against = $this->home_team_id === $teamId ? $this->away_score : $this->home_score;

        return $for > $against ? 'W' : ($for < $against ? 'L' : 'D');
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