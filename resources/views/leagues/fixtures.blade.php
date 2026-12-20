@extends('layouts.app')

@section('title', 'Fixtures - ' . $league->name . ' - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .progress { height: 8px; background: #f3f4f6; border-radius: 9999px; overflow: hidden; margin-top: 8px; }
    .progress span { display: block; height: 100%; background: #63b328; }
    .legs { display: flex; gap: 10px; flex-wrap: wrap; }
    .legs label { flex: 1; min-width: 160px; border: 1px solid #d1d5db; border-radius: 10px; padding: 10px 12px; font-size: 13px; cursor: pointer; display: flex; gap: 8px; align-items: flex-start; }
    .legs label:has(input:checked) { border-color: #2e6417; background: #f0f7ec; }
    .bye-note { font-size: 12px; color: #6b7280; margin: -4px 0 8px; }
  </style>
@endpush

@section('content')
@php
  $teamCount = $approvedTeams->count();
  $hasFixtures = $fixtureCount > 0;
@endphp
<div class="lg-wrap">
  @include('partials.back-button', ['href' => route('leagues.manage', $league), 'label' => 'Back to Admin Console'])

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-error">
      <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <h1 class="lg-heading" style="font-size: 28px;">
    Fixtures & Results
    <a href="{{ route('leagues.show', $league) }}" class="lg-pill light"><span class="material-icons">visibility</span> Public Page</a>
  </h1>
  <p class="meta" style="margin: -12px 0 22px;">
    {{ $league->name }} • {{ $league->formatLabel() }} • {{ $teamCount }} approved {{ Str::plural('team', $teamCount) }}
  </p>

  @if(! $hasFixtures)
    {{-- ============ GENERATOR ============ --}}
    <section class="panel" style="margin-bottom: 24px;">
      <h2><span class="material-icons">auto_fix_high</span> {{ $league->isKnockout() ? 'Generate Knockout Bracket' : 'Generate Fixtures Automatically' }}</h2>
      <p class="panel-sub">
        @if($league->isKnockout())
          Teams are drawn at random. If the number of teams is not a power of two (2, 4, 8, 16, 32), some teams get a BYE straight into the next round.
          Later rounds are created automatically as winners are decided.
        @else
          Every team plays every other team. With an odd number of teams, one team sits out (BYE) each matchday.
        @endif
        Generating closes registration and locks the team list.
      </p>

      @if($teamCount < 2)
        <div class="alert alert-error" style="margin-bottom: 0;">
          You need at least 2 approved teams to generate fixtures (currently {{ $teamCount }}).
          <a href="{{ route('leagues.manage', $league) }}" style="color: inherit; font-weight: 700;">Invite or approve teams</a>.
        </div>
      @else
        <form method="POST" action="{{ route('leagues.fixtures.generate', $league) }}"
              onsubmit="return confirm('Generate fixtures now? Registration will close and the team list will be locked.');">
          @csrf
          <div class="form-grid">
            <div class="field">
              <label for="first_match">{{ $league->isKnockout() ? 'First Round' : 'Matchday 1' }} Date & Time *</label>
              <input type="datetime-local" id="first_match" name="first_match" class="input" required
                     value="{{ old('first_match', $league->start_date && $league->start_date->isFuture() ? $league->start_date->format('Y-m-d') . 'T20:00' : now()->addWeek()->format('Y-m-d') . 'T20:00') }}"
                     min="{{ now()->format('Y-m-d\TH:i') }}">
            </div>
            <div class="field">
              <label for="interval_days">Days Between Rounds *</label>
              <input type="number" id="interval_days" name="interval_days" class="input" min="1" max="30" value="{{ old('interval_days', 7) }}" required>
              <span class="hint">7 = same day every week.</span>
            </div>
          </div>

          @if($league->isRoundRobin())
            <div class="field">
              <span class="label">Rounds</span>
              <div class="legs">
                <label><input type="radio" name="legs" value="1" @checked(old('legs', '1') == '1')> <span><strong>Single round-robin</strong><br><span class="meta">Each pair plays once ({{ intdiv($teamCount * ($teamCount - 1), 2) }} matches)</span></span></label>
                <label><input type="radio" name="legs" value="2" @checked(old('legs') == '2')> <span><strong>Double (home & away)</strong><br><span class="meta">Each pair plays twice ({{ $teamCount * ($teamCount - 1) }} matches)</span></span></label>
              </div>
            </div>
          @endif

          <div class="field">
            <label for="venue">Venue for all matches</label>
            <input type="text" id="venue" name="venue" class="input" maxlength="150" value="{{ old('venue', $league->venue) }}">
            <span class="hint">You can reschedule or change the venue of any single match afterwards.</span>
          </div>

          <button type="submit" class="btn btn-green btn-block"><span class="material-icons">auto_fix_high</span> {{ $league->isKnockout() ? 'Draw Bracket' : 'Generate Fixtures' }}</button>
        </form>
      @endif
    </section>
  @else
    <section class="panel" style="margin-bottom: 24px;">
      <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 13.5px;">
        <strong>{{ $completedCount }} of {{ $fixtureCount }} matches played</strong>
        @include('leagues.partials.status-badge', ['league' => $league])
      </div>
      <div class="progress"><span style="width: {{ $fixtureCount ? round($completedCount / $fixtureCount * 100) : 0 }}%;"></span></div>
    </section>
  @endif

  @if($reports->isNotEmpty())
    <div style="margin-bottom: 24px;">
      @include('leagues.partials.score-reports', ['league' => $league, 'reports' => $reports])
    </div>
  @endif

  @if($league->isKnockout() && $hasFixtures)
    <section class="panel" style="margin-bottom: 24px;">
      <h2><span class="material-icons">account_tree</span> Bracket</h2>
      @include('leagues.partials.knockout-bracket', ['bracket' => $bracket, 'isAdmin' => true])
    </section>
  @endif

  <div class="two-col">
    {{-- ============ FIXTURE LIST ============ --}}
    <section class="panel">
      <h2><span class="material-icons">event</span> Schedule</h2>
      @forelse($rounds as $label => $roundFixtures)
        <div class="round-title">
          {{ $label }}
          <span>{{ $roundFixtures->first()->match_date->format('D, d M Y') }}</span>
        </div>
        @if(($byes[$label] ?? collect())->isNotEmpty())
          <p class="bye-note">BYE: {{ $byes[$label]->join(', ') }}</p>
        @endif

        @foreach($roundFixtures as $fixture)
          <div class="row">
            <div style="min-width: 0;">
              <div class="row-title">{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</div>
              <p class="meta">{{ $fixture->match_date->format('D, d M Y • g:i A') }} • {{ $fixture->venue }}</p>
              @include('referees.partials.referee-chip', ['fixture' => $fixture, 'canHire' => true])
            </div>
            <div class="row-actions">
              @if($fixture->isCompleted())
                <span class="score-pill">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
                <a href="{{ route('leagues.fixtures.result', [$league, $fixture]) }}" class="btn btn-light">Edit Result</a>
              @elseif($fixture->hasScoreReport())
                <span class="vs-pill" title="Reported score, not counted yet">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
                @include('leagues.partials.report-chip', ['fixture' => $fixture])
                <a href="{{ $fixture->awaitsAdmin() ? '#score-reports' : route('leagues.fixtures.result', [$league, $fixture]) }}" class="btn btn-light">Review</a>
              @elseif($fixture->hasKickedOff())
                <a href="{{ route('leagues.fixtures.result', [$league, $fixture]) }}" class="btn btn-green">Enter Result</a>
              @else
                <span class="btn btn-light" aria-disabled="true" title="Results can be entered after kick-off" style="opacity: 0.6; cursor: not-allowed;">
                  <span class="material-icons">schedule</span> Result after kick-off
                </span>
              @endif
            </div>

            <details class="inline-edit">
              <summary class="meta" style="color: #2e6417; font-weight: 600;">Reschedule{{ $league->isRoundRobin() && $fixture->status === 'scheduled' ? ' / Delete' : '' }}</summary>
              <form method="POST" action="{{ route('leagues.fixtures.update', [$league, $fixture]) }}" class="inline-form">
                @csrf
                @method('PUT')
                <input type="datetime-local" name="match_date" class="input" value="{{ $fixture->match_date->format('Y-m-d\TH:i') }}" required aria-label="Date and time">
                <input type="text" name="venue" class="input" value="{{ $fixture->venue }}" maxlength="150" required aria-label="Venue">
                @if($league->isRoundRobin())
                  <input type="text" name="round_label" class="input" value="{{ $fixture->round_label }}" maxlength="50" aria-label="Matchday label" style="max-width: 160px;">
                @endif
                <button type="submit" class="btn btn-green">Save</button>
              </form>
              @if($league->isRoundRobin() && $fixture->status === 'scheduled')
                <form method="POST" action="{{ route('leagues.fixtures.destroy', [$league, $fixture]) }}" style="margin-top: 8px;"
                      onsubmit="return confirm('Delete this match from the schedule?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-red">Delete Match</button>
                </form>
              @endif
            </details>
          </div>
        @endforeach
      @empty
        <p class="empty">No fixtures yet.</p>
      @endforelse
    </section>

    <div class="stack">
      {{-- ============ MANUAL SCHEDULING (round-robin) ============ --}}
      @if($league->isRoundRobin() && $teamCount >= 2)
        <section class="panel">
          <h2><span class="material-icons">add_circle_outline</span> Add Match Manually</h2>
          <p class="panel-sub">For extra matches or a custom schedule.{{ $hasFixtures ? '' : ' Adding a match closes registration.' }}</p>
          <form method="POST" action="{{ route('leagues.fixtures.store', $league) }}">
            @csrf
            <div class="field">
              <label for="home_team_id">Home Team *</label>
              <select id="home_team_id" name="home_team_id" class="input" required>
                <option value="">Select team...</option>
                @foreach($approvedTeams as $team)
                  <option value="{{ $team->id }}" @selected(old('home_team_id') == $team->id)>{{ $team->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label for="away_team_id">Away Team *</label>
              <select id="away_team_id" name="away_team_id" class="input" required>
                <option value="">Select team...</option>
                @foreach($approvedTeams as $team)
                  <option value="{{ $team->id }}" @selected(old('away_team_id') == $team->id)>{{ $team->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-grid">
              <div class="field">
                <label for="round">Matchday No. *</label>
                <input type="number" id="round" name="round" class="input" min="1" max="999" value="{{ old('round', $nextRound) }}" required>
              </div>
              <div class="field">
                <label for="round_label">Label</label>
                <input type="text" id="round_label" name="round_label" class="input" maxlength="50" value="{{ old('round_label') }}" placeholder="e.g. Matchday {{ $nextRound }}">
              </div>
            </div>
            <div class="field">
              <label for="match_date">Date & Time *</label>
              <input type="datetime-local" id="match_date" name="match_date" class="input" value="{{ old('match_date') }}" required>
            </div>
            <div class="field">
              <label for="manual_venue">Venue / Pitch</label>
              <input type="text" id="manual_venue" name="venue" class="input" maxlength="150" value="{{ old('venue') }}" placeholder="{{ $league->venue }}">
            </div>
            <button type="submit" class="btn btn-green btn-block">Add Match</button>
          </form>
        </section>
      @endif

      @if($hasFixtures)
        <section class="panel" style="border-color: #fecaca;">
          <h2 style="color: #991b1b;"><span class="material-icons">restart_alt</span> Reset Fixtures</h2>
          <p class="panel-sub">Deletes every fixture, result and goalscorer record, and re-opens registration so you can change teams and regenerate.</p>
          <form method="POST" action="{{ route('leagues.fixtures.reset', $league) }}"
                onsubmit="return confirm('Delete ALL fixtures and results for this league? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-red btn-block">Reset All Fixtures</button>
          </form>
        </section>
      @endif
    </div>
  </div>
</div>
@endsection
