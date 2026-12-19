<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\League;
use App\Models\OfficiatingRequest;
use App\Models\Player;
use App\Models\RefereeProfile;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefereeModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $homeManager;
    private User $awayManager;
    private Team $homeTeam;
    private Team $awayTeam;
    private Fixture $friendly;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->homeManager = User::factory()->create(['username' => 'home_mgr', 'state' => 'Selangor', 'whatsapp_number' => '0123456789']);
        $this->awayManager = User::factory()->create(['username' => 'away_mgr']);

        $this->homeTeam = Team::create(['manager_id' => $this->homeManager->id, 'name' => 'Gombak United FC', 'district' => 'Gombak', 'state' => 'Selangor']);
        $this->awayTeam = Team::create(['manager_id' => $this->awayManager->id, 'name' => 'Petaling Jaya City FC', 'district' => 'Petaling Jaya', 'state' => 'Selangor']);

        $this->friendly = $this->fixture(now()->addDays(3)->setTime(21, 0));
    }

    // ------------------------------------------------------------------ helpers

    private function fixture($kickOff, array $overrides = []): Fixture
    {
        return Fixture::create(array_merge([
            'home_team_id' => $this->homeTeam->id,
            'away_team_id' => $this->awayTeam->id,
            'match_date' => $kickOff,
            'venue' => 'Padang Astaka Gombak',
            'status' => 'scheduled',
        ], $overrides));
    }

    private function referee(array $profile = [], array $user = []): User
    {
        $referee = User::factory()->create(array_merge([
            'username' => 'ref_' . uniqid(),
            'whatsapp_number' => '019-876 5432',
        ], $user));

        $model = new RefereeProfile(array_merge([
            'fam_class' => 'Class 3',
            'coverage_state' => 'Selangor',
            'coverage_district' => 'Petaling',
            'match_fee' => 80,
            'is_available' => true,
        ], $profile));
        $model->user_id = $referee->id;
        $model->save();

        return $referee;
    }

    private function sendRequest(User $requester, Fixture $fixture, User $referee, array $extra = [])
    {
        return $this->actingAs($requester)
            ->from(route('referees.index'))
            ->post(route('officiating.store'), array_merge([
                'fixture_id' => $fixture->id,
                'referee_id' => $referee->id,
                'requester_whatsapp' => '012-345 6789',
                'message' => '7-a-side',
            ], $extra));
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'fam_class' => 'Class 3',
            'coverage_state' => 'Selangor',
            'coverage_district' => 'Petaling',
            'match_fee' => '80',
            'whatsapp_number' => '012-345 6789',
            'telegram_handle' => '@ref_ali',
        ], $overrides);
    }

    // ------------------------------------------------------------------ registration

    public function test_registering_with_a_certificate_stores_it_privately_and_waits_for_approval(): void
    {
        $user = User::factory()->create(['username' => 'ali']);

        $this->actingAs($user)->post(route('referees.store'), $this->registrationData([
            'certificate' => UploadedFile::fake()->image('fam-card.jpg'),
        ]))->assertRedirect(route('referees.index', ['tab' => 'profile']));

        $profile = $user->fresh()->refereeProfile;
        $this->assertSame('Class 3', $profile->fam_class);
        $this->assertSame(RefereeProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertSame('ref_ali', $profile->telegram_handle);
        $this->assertSame('012-345 6789', $user->fresh()->whatsapp_number);
        Storage::disk('local')->assertExists($profile->certificate_path);
        $this->assertFileDoesNotExist(storage_path('app/public/' . $profile->certificate_path));
    }

    public function test_uncertified_referee_has_no_certificate_and_empty_fee_is_negotiable(): void
    {
        $user = User::factory()->create(['username' => 'newbie']);

        $this->actingAs($user)->post(route('referees.store'), $this->registrationData([
            'fam_class' => 'Uncertified',
            'match_fee' => '',
            'certificate' => UploadedFile::fake()->image('ignored.jpg'),
        ]))->assertRedirect();

        $profile = $user->fresh()->refereeProfile;
        $this->assertNull($profile->certificate_path);
        $this->assertSame(RefereeProfile::STATUS_NONE, $profile->verification_status);
        $this->assertSame('Negotiable', $profile->feeLabel());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_registration_requires_whatsapp_and_a_valid_class_and_only_one_profile(): void
    {
        $user = User::factory()->create(['username' => 'x']);

        $this->actingAs($user)->post(route('referees.store'), $this->registrationData(['whatsapp_number' => '', 'fam_class' => 'Class 9']))
            ->assertSessionHasErrors(['whatsapp_number', 'fam_class']);
        $this->assertNull($user->fresh()->refereeProfile);

        $this->actingAs($user)->post(route('referees.store'), $this->registrationData());
        $this->actingAs($user)->post(route('referees.store'), $this->registrationData())->assertSessionHas('error');
        $this->assertSame(1, RefereeProfile::where('user_id', $user->id)->count());
    }

    public function test_changing_class_or_certificate_resets_an_approved_badge(): void
    {
        $referee = $this->referee(['certificate_path' => 'certificates/old.jpg']);
        Storage::disk('local')->put('certificates/old.jpg', 'x');
        $referee->refereeProfile->forceFill(['verification_status' => 'verified', 'verified_at' => now()])->save();

        $this->actingAs($referee)->put(route('referees.update'), $this->registrationData(['fam_class' => 'Class 2']));
        $this->assertSame(RefereeProfile::STATUS_PENDING, $referee->refereeProfile->fresh()->verification_status);

        // Becoming uncertified deletes the certificate.
        $this->actingAs($referee)->put(route('referees.update'), $this->registrationData(['fam_class' => 'Uncertified']));
        $this->assertNull($referee->refereeProfile->fresh()->certificate_path);
        Storage::disk('local')->assertMissing('certificates/old.jpg');
    }

    public function test_certificate_file_is_only_served_to_its_owner_and_admins(): void
    {
        $referee = $this->referee(['certificate_path' => 'certificates/card.jpg']);
        Storage::disk('local')->put('certificates/card.jpg', 'image-bytes');
        $profile = $referee->refereeProfile;
        $admin = User::factory()->create(['username' => 'admin']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($referee)->get(route('referees.certificate', $profile))->assertOk();
        $this->actingAs($admin)->get(route('referees.certificate', $profile))->assertOk();
        $this->actingAs($this->homeManager)->get(route('referees.certificate', $profile))->assertForbidden();
    }

    // ------------------------------------------------------------------ directory

    public function test_directory_shows_certified_referees_by_default_and_uncertified_on_request(): void
    {
        $certified = $this->referee([], ['name' => 'Certified Carl']);
        $this->referee(['fam_class' => 'Uncertified'], ['name' => 'Uncertified Umar']);
        $this->referee(['is_available' => false], ['name' => 'Hidden Hafiz']);

        $this->actingAs($this->homeManager)->get(route('referees.index'))
            ->assertOk()
            ->assertSee('Referees in Selangor')
            ->assertSee('Certified Carl')
            ->assertDontSee('Uncertified Umar')
            ->assertDontSee('Hidden Hafiz')
            ->assertDontSee($certified->whatsapp_number); // contact never on cards

        $this->actingAs($this->homeManager)->get(route('referees.index', ['include_uncertified' => 1]))
            ->assertSee('Uncertified Umar');

        $this->actingAs($this->homeManager)->get(route('referees.index', ['state' => 'Johor']))
            ->assertSee('No referees match these filters');
    }

    public function test_minimum_class_and_verified_filters(): void
    {
        $this->referee(['fam_class' => 'Class 3'], ['name' => 'Third Class Tan']);
        $this->referee(['fam_class' => 'Class 1'], ['name' => 'First Class Faiz']);

        // No state and no team, so there is no "Referees in ..." row: only Browse results.
        $viewer = User::factory()->create(['username' => 'viewer']);

        $this->actingAs($viewer)->get(route('referees.index', ['state' => '', 'min_class' => 'Class 2']))
            ->assertDontSee('Referees in')
            ->assertSee('First Class Faiz')
            ->assertDontSee('Third Class Tan');

        $this->actingAs($viewer)->get(route('referees.index', ['state' => '', 'verified_only' => 1]))
            ->assertDontSee('First Class Faiz');
    }

    public function test_hiring_for_a_fixture_hides_busy_and_conflicted_referees(): void
    {
        $busy = $this->referee([], ['name' => 'Busy Badrul']);
        $free = $this->referee([], ['name' => 'Free Fauzi']);
        $squadPlayer = $this->referee([], ['name' => 'Squad Syafiq']);

        // Busy: already assigned to another match 1 hour after this one.
        $otherTeam = Team::create(['manager_id' => User::factory()->create(['username' => 'o'])->id, 'name' => 'Other FC', 'district' => 'Klang', 'state' => 'Selangor']);
        Fixture::create([
            'home_team_id' => $otherTeam->id, 'away_team_id' => $this->awayTeam->id,
            'match_date' => $this->friendly->match_date->copy()->addHour(), 'venue' => 'Klang', 'status' => 'scheduled',
            'referee_id' => $busy->id,
        ]);

        // Conflict of interest: plays for the away team.
        $player = Player::create(['full_name' => 'Squad Syafiq', 'user_id' => $squadPlayer->id]);
        $this->awayTeam->players()->attach($player->id, ['role' => 'player', 'status' => 'approved']);

        $this->actingAs($this->homeManager)->get(route('referees.index', ['fixture' => $this->friendly->id]))
            ->assertOk()
            ->assertSee('Free Fauzi')
            ->assertDontSee('Busy Badrul')
            ->assertDontSee('data-referee-name="Squad Syafiq"', false);
    }

    // ------------------------------------------------------------------ requests

    public function test_friendly_manager_requests_and_referee_accepts_then_contacts_are_shared(): void
    {
        $referee = $this->referee([], ['name' => 'Ref Rahim']);

        $this->actingAs($this->homeManager)->get(route('referees.index'))->assertDontSee('wa.me/60198765432');

        $this->sendRequest($this->homeManager, $this->friendly, $referee)->assertSessionHas('success');
        $request = OfficiatingRequest::firstOrFail();
        $this->assertTrue($request->isPending());

        // Referee sees it with a badge; contact still hidden from the manager.
        $this->actingAs($referee)->get(route('referees.index', ['tab' => 'profile']))
            ->assertSee('Requests waiting for you')
            ->assertSee('Gombak United FC vs Petaling Jaya City FC')
            ->assertDontSee('wa.me/60123456789');
        $this->actingAs($this->homeManager)->get(route('referees.index'))->assertDontSee('wa.me/60198765432');

        $this->actingAs($referee)->patch(route('officiating.accept', $request))->assertSessionHas('success');

        $this->assertSame($referee->id, $this->friendly->fresh()->referee_id);
        $this->assertTrue($request->fresh()->isAccepted());

        $this->actingAs($this->homeManager)->get(route('referees.index'))->assertSee('wa.me/60198765432', false);
        $this->actingAs($referee)->get(route('referees.index', ['tab' => 'profile']))->assertSee('wa.me/60123456789', false);
        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))->assertSee('Referee:')->assertSee('Ref Rahim');
    }

    public function test_only_fixture_managers_can_request_and_only_for_scheduled_future_matches(): void
    {
        $referee = $this->referee();
        $stranger = User::factory()->create(['username' => 'stranger']);

        $this->sendRequest($stranger, $this->friendly, $referee)->assertForbidden();
        $this->sendRequest($this->awayManager, $this->friendly, $referee)->assertSessionHas('success'); // either team's manager

        $past = $this->fixture(now()->subHour());
        $this->sendRequest($this->homeManager, $past, $referee)->assertSessionHas('error', 'This match has already kicked off.');

        $proposal = $this->fixture(now()->addDays(5), ['status' => 'requested']);
        $this->sendRequest($this->homeManager, $proposal, $referee)->assertSessionHas('error', 'Only scheduled matches can get a referee.');
    }

    public function test_league_fixture_requests_are_for_the_league_admin_only(): void
    {
        $admin = User::factory()->create(['username' => 'league_admin']);
        $league = League::create([
            'admin_id' => $admin->id, 'name' => 'Liga Gombak', 'format' => 'round_robin', 'max_teams' => 8,
            'venue' => 'Padang Astaka', 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => true,
        ]);
        $leagueMatch = $this->fixture(now()->addDays(4), ['league_id' => $league->id]);
        $referee = $this->referee();

        $this->sendRequest($this->homeManager, $leagueMatch, $referee)->assertForbidden();
        $this->sendRequest($admin, $leagueMatch, $referee)->assertSessionHas('success');

        $this->actingAs($admin)->get(route('leagues.fixtures.index', $league))
            ->assertOk()
            ->assertSee('Referee requested:');
    }

    public function test_one_pending_request_per_fixture_and_no_self_or_squad_requests(): void
    {
        $first = $this->referee();
        $second = $this->referee();

        $this->sendRequest($this->homeManager, $this->friendly, $first)->assertSessionHas('success');
        $this->sendRequest($this->homeManager, $this->friendly, $second)->assertSessionHas('error');
        $this->assertSame(1, OfficiatingRequest::count());

        // The home manager is also a referee: they cannot referee their own team's match.
        $managerProfile = new RefereeProfile(['fam_class' => 'Class 3', 'coverage_state' => 'Selangor', 'coverage_district' => 'Gombak', 'is_available' => true]);
        $managerProfile->user_id = $this->homeManager->id;
        $managerProfile->save();
        $other = $this->fixture(now()->addDays(10));
        $this->sendRequest($this->awayManager, $other, $this->homeManager)->assertSessionHas('error');

        $unavailable = $this->referee(['is_available' => false]);
        $this->sendRequest($this->awayManager, $other, $unavailable)->assertSessionHas('error', 'This referee is not accepting requests right now.');
    }

    public function test_double_booking_is_blocked_when_accepting_within_two_hours(): void
    {
        $referee = $this->referee();
        $soon = $this->fixture($this->friendly->match_date->copy()->addMinutes(90));
        $later = $this->fixture($this->friendly->match_date->copy()->addHours(2)); // exactly 2h apart: allowed

        // Both requests sent before either is accepted.
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $this->sendRequest($this->homeManager, $soon, $referee);
        $this->sendRequest($this->homeManager, $later, $referee);
        [$first, $clash, $ok] = OfficiatingRequest::orderBy('id')->get()->all();

        $this->actingAs($referee)->patch(route('officiating.accept', $first))->assertSessionHas('success');
        $this->actingAs($referee)->from(route('referees.index', ['tab' => 'profile']))
            ->patch(route('officiating.accept', $clash))
            ->assertSessionHas('error');
        $this->assertTrue($clash->fresh()->isPending());
        $this->assertNull($soon->fresh()->referee_id);

        $this->actingAs($referee)->patch(route('officiating.accept', $ok))->assertSessionHas('success');
        $this->assertSame($referee->id, $later->fresh()->referee_id);

        // A busy referee cannot even be requested for a clashing match.
        $clash->update(['status' => OfficiatingRequest::STATUS_DECLINED]);
        $this->sendRequest($this->homeManager, $soon, $referee)->assertSessionHas('error');
    }

    public function test_only_the_referee_can_answer_and_expired_requests_cannot_be_accepted(): void
    {
        $referee = $this->referee();
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $request = OfficiatingRequest::firstOrFail();

        $this->actingAs($this->homeManager)->patch(route('officiating.accept', $request))->assertForbidden();

        $this->travelTo($this->friendly->match_date->copy()->addMinute());
        $this->assertTrue($request->fresh()->isExpired());
        $this->actingAs($referee)->from(route('referees.index'))->patch(route('officiating.accept', $request))->assertSessionHas('error');
        $this->assertNull($this->friendly->fresh()->referee_id);
        $this->travelBack();
    }

    public function test_decline_cancel_remove_and_withdraw(): void
    {
        $referee = $this->referee();

        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $request = OfficiatingRequest::firstOrFail();
        $this->actingAs($referee)->patch(route('officiating.decline', $request));
        $this->assertSame('declined', $request->fresh()->status);

        // Declined frees the fixture for a new request, which the requester cancels.
        $this->sendRequest($this->homeManager, $this->friendly, $referee)->assertSessionHas('success');
        $second = OfficiatingRequest::latest('id')->first();
        $this->actingAs($this->awayManager)->patch(route('officiating.cancel', $second))->assertForbidden();
        $this->actingAs($this->homeManager)->patch(route('officiating.cancel', $second));
        $this->assertSame('cancelled', $second->fresh()->status);

        // Accepted, then the requester removes the referee.
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $third = OfficiatingRequest::latest('id')->first();
        $this->actingAs($referee)->patch(route('officiating.accept', $third));
        $this->actingAs($this->homeManager)->patch(route('officiating.cancel', $third));
        $this->assertSame('cancelled', $third->fresh()->status);
        $this->assertNull($this->friendly->fresh()->referee_id);

        // Accepted, then the referee withdraws.
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $fourth = OfficiatingRequest::latest('id')->first();
        $this->actingAs($referee)->patch(route('officiating.accept', $fourth));
        $this->actingAs($referee)->patch(route('officiating.withdraw', $fourth));
        $this->assertSame('withdrawn', $fourth->fresh()->status);
        $this->assertNull($this->friendly->fresh()->referee_id);
    }

    public function test_no_withdrawing_after_kick_off(): void
    {
        $referee = $this->referee();
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $request = OfficiatingRequest::firstOrFail();
        $this->actingAs($referee)->patch(route('officiating.accept', $request));

        $this->travelTo($this->friendly->match_date->copy()->addMinutes(10));
        $this->actingAs($referee)->from(route('referees.index'))->patch(route('officiating.withdraw', $request))->assertSessionHas('error');
        $this->assertSame($referee->id, $this->friendly->fresh()->referee_id);
        $this->travelBack();
    }

    public function test_rescheduling_a_league_fixture_releases_its_referee(): void
    {
        $admin = User::factory()->create(['username' => 'league_admin']);
        $league = League::create([
            'admin_id' => $admin->id, 'name' => 'Liga Gombak', 'format' => 'round_robin', 'max_teams' => 8,
            'venue' => 'Padang Astaka', 'district' => 'Gombak', 'state' => 'Selangor', 'is_public' => true,
        ]);
        $match = $this->fixture(now()->addDays(4)->setTime(20, 0), ['league_id' => $league->id, 'round' => 1, 'round_label' => 'Matchday 1']);
        $referee = $this->referee();

        $this->sendRequest($admin, $match, $referee);
        $request = OfficiatingRequest::firstOrFail();
        $this->actingAs($referee)->patch(route('officiating.accept', $request));

        // Saving the same time and venue keeps the booking.
        $this->actingAs($admin)->put(route('leagues.fixtures.update', [$league, $match]), [
            'match_date' => $match->match_date->format('Y-m-d\TH:i'),
            'venue' => $match->venue,
        ]);
        $this->assertSame($referee->id, $match->fresh()->referee_id);

        $this->actingAs($admin)->put(route('leagues.fixtures.update', [$league, $match]), [
            'match_date' => $match->match_date->copy()->addDay()->format('Y-m-d\TH:i'),
            'venue' => $match->venue,
        ])->assertSessionHas('success');

        $this->assertNull($match->fresh()->referee_id);
        $this->assertSame('cancelled', $request->fresh()->status);
    }

    public function test_rescheduling_a_friendly_releases_its_referee(): void
    {
        $referee = $this->referee();
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $request = OfficiatingRequest::firstOrFail();
        $this->actingAs($referee)->patch(route('officiating.accept', $request));
        $this->assertSame($referee->id, $this->friendly->fresh()->referee_id);

        $this->actingAs($this->awayManager)->patch(route('friendlies.reschedule', $this->friendly), [
            'match_date' => now()->addDays(6)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $this->assertNull($this->friendly->fresh()->referee_id);
        $this->assertSame('cancelled', $request->fresh()->status);
    }

    public function test_leaving_the_directory_is_blocked_by_upcoming_matches_and_declines_pending_requests(): void
    {
        $referee = $this->referee();
        $this->sendRequest($this->homeManager, $this->friendly, $referee);
        $request = OfficiatingRequest::firstOrFail();
        $this->actingAs($referee)->patch(route('officiating.accept', $request));

        $this->actingAs($referee)->delete(route('referees.destroy'))->assertSessionHas('error');
        $this->assertNotNull($referee->fresh()->refereeProfile);

        $this->actingAs($referee)->patch(route('officiating.withdraw', $request));
        $other = $this->fixture(now()->addDays(8));
        $this->sendRequest($this->awayManager, $other, $referee);

        $this->actingAs($referee)->delete(route('referees.destroy'))->assertSessionHas('success');
        $this->assertNull($referee->fresh()->refereeProfile);
        $this->assertSame('declined', OfficiatingRequest::where('fixture_id', $other->id)->value('status'));
    }

    public function test_availability_toggle_hides_the_referee(): void
    {
        $referee = $this->referee([], ['name' => 'Toggle Taufik']);

        $this->actingAs($referee)->patch(route('referees.availability'));
        $this->assertFalse($referee->refereeProfile->fresh()->is_available);
        $this->actingAs($this->homeManager)->get(route('referees.index'))->assertDontSee('Toggle Taufik');
    }

    // ------------------------------------------------------------------ admin approval

    public function test_admin_pages_are_admin_only_and_approval_gives_the_badge(): void
    {
        $referee = $this->referee(['certificate_path' => 'certificates/card.jpg']);
        $profile = $referee->refereeProfile;
        $profile->forceFill(['verification_status' => 'pending'])->save();

        $this->actingAs($this->homeManager)->get(route('admin.verifications.index'))->assertForbidden();
        $this->actingAs($this->homeManager)->patch(route('admin.verifications.approve', $profile))->assertForbidden();

        $admin = User::factory()->create(['username' => 'admin']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.verifications.index'))->assertOk()->assertSee($referee->name);
        $this->actingAs($admin)->patch(route('admin.verifications.reject', $profile), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->actingAs($admin)->patch(route('admin.verifications.approve', $profile))->assertSessionHas('success');
        $profile->refresh();
        $this->assertTrue($profile->isVerified());
        $this->assertSame($admin->id, $profile->verified_by);

        $this->actingAs($this->homeManager)->get(route('referees.index'))->assertSee('Verified Official');

        $this->actingAs($admin)->patch(route('admin.verifications.revoke', $profile), ['reason' => 'Expired card'])->assertSessionHas('success');
        $this->assertSame('rejected', $profile->fresh()->verification_status);

        $this->actingAs($referee->fresh())->get(route('referees.index', ['tab' => 'profile']))->assertSee('Expired card');
    }

    public function test_admin_cannot_review_their_own_certificate_and_profiles_cannot_self_verify(): void
    {
        $admin = $this->referee(['certificate_path' => 'certificates/mine.jpg']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->patch(route('admin.verifications.approve', $admin->refereeProfile))->assertForbidden();

        // verification_status is not mass assignable from the profile form.
        $this->actingAs($admin)->put(route('referees.update'), $this->registrationData(['verification_status' => 'verified']));
        $this->assertNotSame('verified', $admin->refereeProfile->fresh()->verification_status);
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create(['username' => 'boss', 'email' => 'boss@example.com']);

        $this->artisan('flms:make-admin', ['email' => 'boss@example.com'])->assertExitCode(0);
        $this->assertTrue($user->fresh()->isAdmin());

        $this->artisan('flms:make-admin', ['email' => 'boss@example.com', '--revoke' => true])->assertExitCode(0);
        $this->assertFalse($user->fresh()->isAdmin());

        $this->artisan('flms:make-admin', ['email' => 'nobody@example.com'])->assertExitCode(1);
    }

    // ------------------------------------------------------------------ pages

    public function test_pages_render(): void
    {
        $referee = $this->referee();

        $this->actingAs($this->awayManager)->get(route('referees.index', ['tab' => 'profile']))->assertOk()->assertSee('Register as Referee');
        $this->actingAs($this->awayManager)->get(route('referees.create'))->assertOk()->assertSee('Join the directory');
        $this->actingAs($referee)->get(route('referees.index', ['tab' => 'profile']))->assertOk()->assertSee('My Referee Profile');
        $this->actingAs($this->homeManager)->get(route('referees.show', $referee->refereeProfile))->assertOk()->assertSee('Request referee');
        $this->actingAs($this->homeManager)->get(route('referees.index', ['fixture' => $this->friendly->id]))->assertOk()->assertSee('Hiring for');
        $this->actingAs($this->homeManager)->get(route('teams.index', ['tab' => 'friendlies']))->assertOk()->assertSee('Find a referee');
    }
}
