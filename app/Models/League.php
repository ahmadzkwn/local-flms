<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class League extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'start_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (League $league) {
            if (empty($league->join_code)) {
                do {
                    $code = Str::upper(Str::random(10));
                } while (self::where('join_code', $code)->exists());

                $league->join_code = $code;
            }
        });
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('status', 'played', 'won', 'drawn', 'lost', 'goals_for', 'goals_against', 'points')
            ->withTimestamps();
    }

    public function fixtures()
    {
        return $this->hasMany(Fixture::class);
    }
}