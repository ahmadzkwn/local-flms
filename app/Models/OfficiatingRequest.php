<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OfficiatingRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_CANCELLED = 'cancelled'; // by the requester, or released by a reschedule
    public const STATUS_WITHDRAWN = 'withdrawn'; // referee pulled out after accepting

    // A referee cannot hold two matches whose kick-offs are closer than this.
    public const BOOKING_WINDOW_HOURS = 2;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function referee()
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Pending and kick-off still ahead (expired requests are worked out on read, no scheduler needed).
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereHas('fixture', fn ($q) => $q->where('match_date', '>', now()));
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isExpired(): bool
    {
        return $this->isPending() && $this->fixture?->hasKickedOff();
    }

    /**
     * Accepted match that has not kicked off yet (can still be cancelled / withdrawn).
     */
    public function isUpcomingBooking(): bool
    {
        return $this->isAccepted() && ! $this->fixture?->hasKickedOff();
    }

    public function displayStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->displayStatus()) {
            'expired' => 'Expired',
            self::STATUS_PENDING => 'Waiting for referee',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_DECLINED => 'Declined',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_WITHDRAWN => 'Referee withdrew',
            default => ucfirst($this->status),
        };
    }

    /**
     * Pre-filled WhatsApp text so both sides know which match the chat is about.
     */
    public function chatText(): string
    {
        $fixture = $this->fixture;

        return 'Hi, regarding the XI officiating request: ' . $fixture->homeTeam->name . ' vs ' . $fixture->awayTeam->name
            . ', ' . $fixture->kickOffLabel() . ', ' . $fixture->venue . '.';
    }
}
