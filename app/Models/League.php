<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class League extends Model
{
    public const FORMAT_ROUND_ROBIN = 'round_robin';
    public const FORMAT_KNOCKOUT = 'knockout';

    public const STATUS_OPEN = 'open';         // Registration open, no fixtures yet
    public const STATUS_ONGOING = 'ongoing';   // Fixtures exist, team list locked
    public const STATUS_COMPLETED = 'completed';

    public const MIN_TEAMS = 2;
    public const MAX_TEAMS = 32;

    // Unambiguous alphabet (no 0/O, 1/I/L) so codes are easy to read out over WhatsApp.
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const CODE_LENGTH = 10;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'start_date' => 'date',
            'registration_fee' => 'decimal:2',
            'fixtures_generated_at' => 'datetime',
            'points_win' => 'integer',
            'points_draw' => 'integer',
            'points_loss' => 'integer',
            'legs' => 'integer',
            'max_teams' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (League $league) {
            if (empty($league->join_code)) {
                $league->join_code = self::generateUniqueCode();
            }
        });
    }

    /**
     * Cryptographically secure, unique 10-character join code.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (self::where('join_code', $code)->exists());

        return $code;
    }

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    // ---------------------------------------------------------------- Relations

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('status', 'queue_position', 'source', 'draw_slot', 'played', 'won', 'drawn', 'lost', 'goals_for', 'goals_against', 'points')
            ->withTimestamps();
    }

    public function approvedTeams()
    {
        return $this->teams()->wherePivot('status', 'approved');
    }

    public function pendingTeams()
    {
        return $this->teams()->wherePivot('status', 'pending')->orderByPivot('created_at');
    }

    public function waitlistedTeams()
    {
        return $this->teams()->wherePivot('status', 'waitlisted')->orderByPivot('queue_position');
    }

    public function fixtures()
    {
        return $this->hasMany(Fixture::class);
    }

    // ---------------------------------------------------------------- Helpers

    public function isAdministeredBy(?User $user): bool
    {
        return $user !== null && $this->admin_id === $user->id;
    }

    public function isKnockout(): bool
    {
        return $this->format === self::FORMAT_KNOCKOUT;
    }

    public function isRoundRobin(): bool
    {
        return $this->format === self::FORMAT_ROUND_ROBIN;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Once fixtures exist the team list and structural settings are locked.
     */
    public function isLocked(): bool
    {
        return $this->status !== self::STATUS_OPEN;
    }

    public function formatLabel(): string
    {
        return $this->isKnockout() ? 'Knockout Cup' : 'Round-Robin League';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'Registration Open',
            self::STATUS_ONGOING => 'In Progress',
            self::STATUS_COMPLETED => 'Completed',
            default => ucfirst((string) $this->status),
        };
    }

    public function approvedCount(): int
    {
        return $this->approved_teams_count ?? $this->approvedTeams()->count();
    }

    public function slotsLeft(): int
    {
        return max(0, $this->max_teams - $this->approvedCount());
    }

    public function pointsLabel(): string
    {
        return "{$this->points_win}-{$this->points_draw}-{$this->points_loss}";
    }
}
