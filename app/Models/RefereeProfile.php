<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RefereeProfile extends Model
{
    public const UNCERTIFIED = 'Uncertified';

    // Lowest to highest. The position is the rank used by the "minimum class" filter.
    public const CLASSES = [self::UNCERTIFIED, 'Class 3', 'Class 2', 'Class 1', 'National'];

    public const STATUS_NONE = 'none';         // No certificate uploaded (or uncertified)
    public const STATUS_PENDING = 'pending';   // Waiting for an admin
    public const STATUS_VERIFIED = 'verified'; // "Verified Official" badge
    public const STATUS_REJECTED = 'rejected';

    public const STATES = [
        'Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka', 'Negeri Sembilan', 'Pahang',
        'Penang', 'Perak', 'Perlis', 'Putrajaya', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
    ];

    protected $guarded = ['id', 'verification_status', 'rejection_reason', 'verified_at', 'verified_by'];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'match_fee' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    // ---------------------------------------------------------------- Relations

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Fixtures this referee is assigned to (fixtures.referee_id is the user id)
    public function assignedFixtures()
    {
        return $this->hasMany(Fixture::class, 'referee_id', 'user_id');
    }

    // ---------------------------------------------------------------- Scopes

    /**
     * Listed in the directory: accepting requests.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeMinimumClass(Builder $query, string $class): Builder
    {
        $rank = array_search($class, self::CLASSES, true);

        return $rank === false ? $query : $query->whereIn('fam_class', array_slice(self::CLASSES, $rank));
    }

    /**
     * Verified first, then highest class, then most matches refereed.
     */
    public function scopeDirectoryOrder(Builder $query): Builder
    {
        $classCase = collect(self::CLASSES)
            ->map(fn ($class, $rank) => "WHEN '{$class}' THEN {$rank}")
            ->join(' ');

        return $query
            ->orderByRaw("CASE WHEN verification_status = 'verified' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE fam_class {$classCase} ELSE -1 END DESC")
            ->orderByDesc('matches_refereed')
            ->orderBy('id');
    }

    public function scopeWithMatchesRefereed(Builder $query): Builder
    {
        return $query->withCount(['assignedFixtures as matches_refereed' => fn ($q) => $q->where('status', 'completed')]);
    }

    // ---------------------------------------------------------------- Helpers

    public function isCertified(): bool
    {
        return $this->fam_class !== self::UNCERTIFIED;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::STATUS_VERIFIED;
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->verification_status === self::STATUS_REJECTED;
    }

    public function feeLabel(): string
    {
        return $this->match_fee === null ? 'Negotiable' : 'RM ' . rtrim(rtrim(number_format((float) $this->match_fee, 2), '0'), '.') . ' / match';
    }

    public function coverageLabel(): string
    {
        return $this->coverage_district . ', ' . $this->coverage_state;
    }

    public function verificationLabel(): string
    {
        return match ($this->verification_status) {
            self::STATUS_VERIFIED => 'Verified Official',
            self::STATUS_PENDING => 'Waiting for approval',
            self::STATUS_REJECTED => 'Certificate rejected',
            default => $this->isCertified() ? 'Not verified' : 'Uncertified',
        };
    }
}
