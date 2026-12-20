<?php
// Demo data for report screenshots. Run from the project root: php /path/demo_seed.php
// All names, teams and numbers are fictional.

require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Fixture;
use App\Models\FixtureGoal;
use App\Models\League;
use App\Models\OfficiatingRequest;
use App\Models\Player;
use App\Models\RefereeProfile;
use App\Models\Team;
use App\Models\User;
use App\Services\FixtureGenerator;
use App\Services\GoalSheet;
use App\Services\ResultRecorder;
use App\Services\TeamRecordService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

mt_srand(42);
$pw = Hash::make('password123');
$n = 0;

function mkUser(string $name, string $username, string $district, string $state, array $extra = []): User
{
    global $pw, $n;
    $n++;
    return User::create(array_merge([
        'name' => $name,
        'username' => $username,
        'email' => $username . '@example.com',
        'password' => $pw,
        'district' => $district,
        'state' => $state,
        'whatsapp_number' => '0123' . str_pad((string) (450000 + $n * 137), 6, '0', STR_PAD_LEFT),
        'whatsapp_visible' => true,
    ], $extra));
}

$POS = ['GK', 'DEF', 'DEF', 'DEF', 'DEF', 'MID', 'MID', 'MID', 'FWD', 'FWD', 'MID', 'DEF'];
$FIRST = ['Aiman', 'Haziq', 'Irfan', 'Danish', 'Luqman', 'Syahmi', 'Arif', 'Fakhrul', 'Hariz', 'Zikri', 'Amsyar',
    'Naufal', 'Firash', 'Adam', 'Imran', 'Rayyan', 'Aqil', 'Iqbal', 'Hafizuddin', 'Faiz', 'Afiq', 'Khalish', 'Ariff', 'Umar'];
$LAST = ['Rosli', 'Kamarul', 'Hisham', 'Azmi', 'Roslan', 'Fauzi', 'Mazlan', 'Shukri', 'Zainal', 'Ghazali', 'Ismail',
    'Saiful', 'Noordin', 'Halim', 'Jamil', 'Rahim', 'Yahya', 'Salleh'];

function squad(Team $team, int $size, int $seed): array
{
    global $POS, $FIRST, $LAST;
    $ids = [];
    for ($i = 0; $i < $size; $i++) {
        $name = $FIRST[($seed * 7 + $i * 5) % count($FIRST)] . ' ' . $LAST[($seed * 3 + $i * 7) % count($LAST)];
        $p = Player::create([
            'full_name' => $name,
            'preferred_position' => $POS[$i % count($POS)],
            'dominant_foot' => ['Right', 'Right', 'Left', 'Both'][($i + $seed) % 4],
            'age' => 19 + (($i * 3 + $seed) % 14),
        ]);
        $team->players()->attach($p->id, [
            'role' => $i === 5 ? 'captain' : 'player',
            'jersey_number' => $i === 0 ? 1 : $i + 2,
            'position' => $POS[$i % count($POS)],
            'status' => 'approved',
        ]);
        $ids[] = $p->id;
    }
    return $ids;
}

DB::transaction(function () use ($pw) {
    global $SQ;
    // ------------------------------------------------------------------ people
    $hafiz = mkUser('Hafiz Rahman', 'hafiz', 'Gombak', 'Selangor', [
        'bio' => 'Manager of Gombak Rangers FC. Weekend footballer since 2015.',
    ]);
    $admin = mkUser('XI Admin', 'xiadmin', 'Gombak', 'Selangor');
    $admin->forceFill(['is_admin' => true])->save();
    $organiser = mkUser('Zulhilmi Osman', 'zulhilmi', 'Gombak', 'Selangor', ['bio' => 'Organiser of Liga Komuniti Gombak.']);

    $teamsSpec = [
        ['Gombak Rangers FC', $hafiz, 'Padang Astaka Gombak', 'Gombak', 'Selangor', 'Green / White', 'Fri & Sat nights'],
        ['Taman Melati FC', mkUser('Danial Iskandar', 'danial', 'Gombak', 'Selangor'), 'Padang Taman Melati', 'Gombak', 'Selangor', 'Blue / White', 'Saturday evening'],
        ['Batu Caves United', mkUser('Syafiq Azman', 'syafiq', 'Gombak', 'Selangor'), 'Stadium Mini Batu Caves', 'Gombak', 'Selangor', 'Red / Black', 'Sunday morning'],
        ['Selayang City FC', mkUser('Irfan Zulkifli', 'irfanz', 'Gombak', 'Selangor'), 'Padang MPS Selayang', 'Gombak', 'Selangor', 'Sky Blue', 'Friday night'],
        ['Rawang Warriors', mkUser('Amirul Hakim', 'amirul', 'Gombak', 'Selangor'), 'Padang Bandar Country Homes', 'Gombak', 'Selangor', 'Orange / Black', 'Sat & Sun'],
        ['Setapak Stars', mkUser('Hakimi Yusof', 'hakimi', 'Setapak', 'Kuala Lumpur'), 'Padang Setapak Jaya', 'Setapak', 'Kuala Lumpur', 'Yellow / Navy', 'Weekday nights'],
        ['Wangsa Maju Athletic', mkUser('Nabil Haris', 'nabil', 'Wangsa Maju', 'Kuala Lumpur'), 'Padang Wangsa Maju', 'Wangsa Maju', 'Kuala Lumpur', 'Maroon', 'Saturday night'],
        ['Ampang Jaya FC', mkUser('Faris Kamal', 'faris', 'Hulu Langat', 'Selangor'), 'Padang Ampang Jaya', 'Hulu Langat', 'Selangor', 'Purple / White', 'Friday night'],
    ];
    $T = [];
    foreach ($teamsSpec as $i => [$name, $mgr, $venue, $district, $state, $kit, $days]) {
        $T[$i] = Team::create([
            'manager_id' => $mgr->id, 'name' => $name, 'home_venue' => $venue, 'district' => $district,
            'state' => $state, 'kit_colors' => $kit, 'preferred_days' => $days, 'open_for_friendlies' => true,
            'whatsapp_number' => $mgr->whatsapp_number, 'whatsapp_visible' => true,
            'telegram_handle' => $i % 3 === 0 ? strtolower(str_replace(' ', '', $name)) : null,
            'instagram_handle' => $i % 2 === 0 ? strtolower(str_replace(' ', '_', $name)) : null,
            'about' => $i === 0 ? 'Community side from Gombak playing friendlies every weekend. New players welcome - request to join!' : null,
        ]);
    }
    $SQ = [];
    foreach ($T as $i => $team) {
        $SQ[$i] = squad($team, $i === 0 ? 12 : 9, $i + 1);
    }
    // Hafiz's own player card in his squad
    $hp = Player::create(['user_id' => $hafiz->id, 'full_name' => 'Hafiz Rahman', 'preferred_position' => 'MID', 'dominant_foot' => 'Right', 'age' => 27]);
    $T[0]->players()->attach($hp->id, ['role' => 'player', 'jersey_number' => 10, 'position' => 'MID', 'status' => 'approved']);
    $SQ[0][] = $hp->id;

    // Players with accounts: one linked member, two pending join requests
    $aiman = mkUser('Aiman Syahmi', 'aiman', 'Gombak', 'Selangor', ['bio' => 'Left-footed winger.']);
    $ap = Player::create(['user_id' => $aiman->id, 'full_name' => 'Aiman Syahmi', 'preferred_position' => 'FWD', 'dominant_foot' => 'Left', 'age' => 22]);
    $T[0]->players()->attach($ap->id, ['role' => 'player', 'jersey_number' => 11, 'position' => 'FWD', 'status' => 'approved']);
    $SQ[0][] = $ap->id;
    foreach ([['Haziq Ridzuan', 'haziq', 'DEF', 24], ['Luqman Hakim', 'luqman', 'GK', 21]] as [$nm, $un, $pos, $age]) {
        $u = mkUser($nm, $un, 'Gombak', 'Selangor');
        $p = Player::create(['user_id' => $u->id, 'full_name' => $nm, 'preferred_position' => $pos, 'dominant_foot' => 'Right', 'age' => $age]);
        $T[0]->players()->attach($p->id, ['role' => 'player', 'position' => $pos, 'status' => 'pending']);
    }

    // ------------------------------------------------------------------ friendlies
    $now = Carbon::now();
    $sheet = app(GoalSheet::class);
    $records = app(TeamRecordService::class);
    $pick = function (int $ti, int $goals) use ($SQ) {
        $pool = $ti === 0 ? [$SQ[0][13], $SQ[0][12], $SQ[0][8], $SQ[0][7]] : [$SQ[$ti][8], $SQ[$ti][7], $SQ[$ti][6]];
        $out = [];
        for ($g = 0; $g < $goals; $g++) {
            $pid = $pool[$g % count($pool)];
            $out[$pid] = ($out[$pid] ?? 0) + 1;
        }
        return $out;
    };
    $idx = [];
    foreach ($T as $i => $t) { $idx[$t->id] = $i; }
    $friendly = function (int $h, int $a, Carbon $when, string $venue, string $status, ?array $score = null, ?int $submittedBy = null) use ($T, $SQ, $pick, $sheet, $records) {
        $f = Fixture::create([
            'league_id' => null, 'home_team_id' => $T[$h]->id, 'away_team_id' => $T[$a]->id, 'match_date' => $when,
            'venue' => $venue, 'status' => $status,
            'home_score' => $score[0] ?? null, 'away_score' => $score[1] ?? null,
            'submitted_by_team_id' => $submittedBy !== null ? $T[$submittedBy]->id : null,
        ]);
        if ($score) {
            $sheet->replace($f, $pick($h, $score[0]), 0, $pick($a, $score[1]), 0);
            if ($status === 'completed') {
                $records->recalculatePlayerGoals($sheet->playerPairs($f));
            }
        }
        return $f;
    };
    $friendly(0, 1, $now->copy()->subDays(23)->setTime(21, 0), 'Padang Astaka Gombak', 'completed', [3, 1]);
    $friendly(2, 0, $now->copy()->subDays(16)->setTime(9, 0), 'Stadium Mini Batu Caves', 'completed', [2, 2]);
    $friendly(0, 3, $now->copy()->subDays(9)->setTime(21, 30), 'Padang Astaka Gombak', 'completed', [1, 0]);
    $friendly(4, 6, $now->copy()->subDays(12)->setTime(20, 0), 'Padang Bandar Country Homes', 'completed', [2, 3]);
    $friendly(7, 0, $now->copy()->subDays(2)->setTime(21, 0), 'Padang Ampang Jaya', 'pending_confirmation', [2, 1], 7); // Hafiz must confirm
    $friendly(0, 4, $now->copy()->addDays(6)->setTime(21, 0), 'Padang Astaka Gombak', 'scheduled');
    $friendly(5, 0, $now->copy()->addDays(13)->setTime(20, 30), 'Padang Setapak Jaya', 'requested');       // incoming proposal
    $friendly(0, 6, $now->copy()->addDays(20)->setTime(21, 0), 'Padang Astaka Gombak', 'requested');       // outgoing proposal
    $records->recalculate(...array_map(fn ($t) => $t->id, $T));

    // ------------------------------------------------------------------ league (round robin, ongoing)
    $league = League::create([
        'admin_id' => $organiser->id, 'name' => 'Liga Komuniti Gombak 2027', 'format' => 'round_robin', 'max_teams' => 6,
        'venue' => 'Padang Astaka Gombak', 'district' => 'Gombak', 'state' => 'Selangor', 'registration_fee' => 150,
        'registration_rules' => "Squad of 9-16 players. Matches are 2 x 35 minutes. Kick-off 9:00 pm sharp.",
        'is_public' => true, 'status' => 'open', 'start_date' => $now->copy()->subDays(24)->toDateString(),
    ]);
    foreach ([0, 1, 2, 3, 4, 7] as $i) {
        $league->teams()->attach($T[$i]->id, ['status' => 'approved', 'source' => 'request']);
    }
    app(FixtureGenerator::class)->generate($league, $now->copy()->subDays(24)->setTime(21, 0), 7, 1);
    $recorder = app(ResultRecorder::class);
    $results = [[2, 1], [0, 0], [3, 2], [1, 1], [4, 0], [2, 3], [1, 0], [2, 2], [0, 1], [3, 1], [2, 0], [1, 2]];
    $k = 0;
    $leagueFixtures = $league->fixtures()->orderBy('round')->orderBy('id')->get();
    foreach ($leagueFixtures as $f) {
        if ($f->match_date->lt($now->copy()->subDays(5)) && isset($results[$k])) {
            [$hs, $as] = $results[$k++];
            $recorder->record($f, $hs, $as, null, $pick($idx[$f->home_team_id], $hs), $pick($idx[$f->away_team_id], $as));
        }
    }
    // Round 4 (last week): one report waiting for the organiser, one disputed
    $last = $leagueFixtures->filter(fn ($f) => $f->fresh()->status === 'scheduled' && $f->match_date->isPast())->values();
    if ($last->count() >= 2) {
        $last[0]->update(['home_score' => 2, 'away_score' => 1, 'status' => 'pending_approval', 'submitted_by_team_id' => $last[0]->home_team_id]);
        $last[1]->update(['home_score' => 0, 'away_score' => 3, 'status' => 'disputed', 'submitted_by_team_id' => $last[1]->away_team_id,
            'dispute_reason' => 'Final score was 1-3; our goal in the 60th minute was not counted.']);
    }

    // ------------------------------------------------------------------ league 2 (knockout, registration open)
    $cup = League::create([
        'admin_id' => $organiser->id, 'name' => 'Piala Rakan Selangor', 'format' => 'knockout', 'max_teams' => 8,
        'venue' => 'Stadium Mini Batu Caves', 'district' => 'Gombak', 'state' => 'Selangor', 'registration_fee' => 100,
        'registration_rules' => 'Single elimination. Level scores go to penalties.',
        'is_public' => true, 'status' => 'open', 'start_date' => $now->copy()->addDays(21)->toDateString(),
    ]);
    $cup->teams()->attach($T[2]->id, ['status' => 'approved', 'source' => 'code']);
    $cup->teams()->attach($T[3]->id, ['status' => 'approved', 'source' => 'request']);
    $cup->teams()->attach($T[5]->id, ['status' => 'pending', 'source' => 'request']);
    $cup->teams()->attach($T[6]->id, ['status' => 'pending', 'source' => 'request']);
    $cup->teams()->attach($T[7]->id, ['status' => 'approved', 'source' => 'code']);
    $cup->teams()->attach($T[4]->id, ['status' => 'approved', 'source' => 'request']);

    // league 3 (knockout, completed bracket) organised by Hafiz's rival for bracket screenshot
    $ko = League::create([
        'admin_id' => $organiser->id, 'name' => 'Gombak Super Cup 2026', 'format' => 'knockout', 'max_teams' => 8,
        'venue' => 'Padang MPS Selayang', 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => true, 'status' => 'open',
        'start_date' => $now->copy()->subDays(60)->toDateString(),
    ]);
    foreach ([0, 1, 2, 3, 4, 5, 6, 7] as $i) {
        $ko->teams()->attach($T[$i]->id, ['status' => 'approved', 'source' => 'request']);
    }
    app(FixtureGenerator::class)->generate($ko, $now->copy()->subDays(60)->setTime(20, 30), 7, 1);
    $koScores = [[2, 0], [1, 3], [2, 1], [0, 1], [2, 1], [1, 1]];
    $q = 0;
    for ($round = 1; $round <= 3; $round++) {
        $round_fx = $ko->fixtures()->where('round', $round)->orderBy('bracket_slot')->get();
        foreach ($round_fx as $f) {
            $f = $f->fresh();
            if (! $f->home_team_id || ! $f->away_team_id || $f->status === 'completed' || ! isset($koScores[$q])) {
                continue;
            }
            if ($f->match_date->isFuture()) {
                $f->update(['match_date' => $now->copy()->subDays(60 - 7 * $round)->setTime(20, 30)]);
            }
            [$hs, $as] = $koScores[$q++];
            $recorder->record($f->fresh(), $hs, $as, $hs === $as ? $f->home_team_id : null, $pick($idx[$f->home_team_id], $hs), $pick($idx[$f->away_team_id], $as));
        }
    }

    // ------------------------------------------------------------------ referees
    $refs = [
        ['Khairul Anuar', 'khairul', 'Class 1', 'Gombak', 'Selangor', 80, 'verified'],
        ['Rizal Hamdan', 'rizal', 'Class 2', 'Gombak', 'Selangor', 60, 'verified'],
        ['Shamsul Bahri', 'shamsul', 'Class 3', 'Petaling', 'Selangor', 50, 'verified'],
        ['Firdaus Malik', 'firdaus', 'Class 3', 'Hulu Langat', 'Selangor', null, 'pending'],
        ['Nazrul Effendi', 'nazrul', 'National', 'Kuala Lumpur', 'Kuala Lumpur', 150, 'verified'],
        ['Shahrul Nizam', 'shahrul', 'Uncertified', 'Gombak', 'Selangor', 30, 'none'],
    ];
    $R = [];
    foreach ($refs as [$nm, $un, $cls, $dist, $state, $fee, $status]) {
        $u = mkUser($nm, $un, $dist, $state, ['bio' => 'FAM-registered referee.']);
        $p = RefereeProfile::create([
            'user_id' => $u->id, 'fam_class' => $cls, 'coverage_district' => $dist, 'coverage_state' => $state,
            'match_fee' => $fee, 'is_available' => true,
            'certificate_path' => $status === 'none' ? null : 'certificates/demo-' . $un . '.pdf',
        ]);
        $p->forceFill([
            'verification_status' => $status,
            'verified_at' => $status === 'verified' ? $now->copy()->subDays(20) : null,
            'verified_by' => $status === 'verified' ? $admin->id : null,
        ])->save();
        $R[$un] = $u;
    }
    // Officiating: upcoming friendly gets a pending request; a league fixture is booked
    $upcoming = Fixture::whereNull('league_id')->where('status', 'scheduled')->first();
    OfficiatingRequest::create([
        'fixture_id' => $upcoming->id, 'referee_id' => $R['rizal']->id, 'requested_by' => $hafiz->id, 'status' => 'pending',
        'message' => 'Friendly at Padang Astaka, 9pm. Fee as listed is fine.', 'requester_whatsapp' => $hafiz->whatsapp_number,
    ]);
    $nextLeague = $league->fixtures()->where('status', 'scheduled')->where('match_date', '>', $now)->orderBy('match_date')->first();
    if ($nextLeague) {
        OfficiatingRequest::create([
            'fixture_id' => $nextLeague->id, 'referee_id' => $R['khairul']->id, 'requested_by' => $organiser->id,
            'status' => 'accepted', 'responded_at' => $now->copy()->subDay(), 'requester_whatsapp' => $organiser->whatsapp_number,
        ]);
        $nextLeague->update(['referee_id' => $R['khairul']->id]);
    }
});

echo "Demo data ready.\n";
foreach (\App\Models\League::all() as $l) {
    echo $l->id . ' ' . $l->name . ' [' . $l->status . '] fixtures=' . $l->fixtures()->count() . "\n";
}
