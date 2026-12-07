<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Player extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (Player $player) {
            if (empty($player->link_code)) {
                do {
                    $code = 'PL-' . Str::upper(Str::random(5));
                } while (self::where('link_code', $code)->exists());

                $player->link_code = $code;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('role', 'jersey_number', 'position', 'status', 'appearances', 'goals', 'assists', 'yellow_cards', 'red_cards')
            ->withTimestamps();
    }

    public function isLinked(): bool
    {
        return !is_null($this->user_id);
    }
}