<?php

namespace Database\Seeders;

use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Mina Myoi',
                'username' => 'minamyoi',
                'password' => Hash::make('password123'),
                'district' => 'Gombak',
                'state' => 'Selangor',
            ]
        );

        $player = Player::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => 'Ahmad Zakwan',
                'preferred_position' => 'MID',
                'dominant_foot' => 'Right',
                'age' => 22,
            ]
        );

        $team = Team::updateOrCreate(
            ['name' => 'Gombak United FC'],
            [
                'manager_id' => $user->id,
                'home_venue' => 'Padang Astaka Gombak',
                'district' => 'Gombak',
                'state' => 'Selangor',
                'skill_tier' => 'Intermediate',
                'kit_colors' => 'Green / White',
                'open_for_friendlies' => true,
                'preferred_days' => 'Fri & Sat Nights',
            ]
        );

        // Attach the linked player to the team roster
        $team->players()->syncWithoutDetaching([
            $player->id => [
                'role' => 'captain',
                'jersey_number' => 8,
                'position' => 'MID',
                'status' => 'approved',
            ],
        ]);
    }
}