<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixtureGoal extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_own_goal' => 'boolean',
            'goals' => 'integer',
        ];
    }

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    // Team credited with the goal(s)
    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    // Null when it is an own goal or the scorer was not recorded
    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}
