<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefereeProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'is_available' => 'boolean',
            'availability' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}