@extends('layouts.app')

@section('title', $league->name . ' - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .league-banner { border: 1px solid #d1d5db; border-radius: 22px; padding: 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
    .banner-left { display: flex; align-items: center; gap: 20px; min-width: 0; }
    .banner-left h1 { font-size: 26px; font-weight: 700; color: #111827; margin-bottom: 6px; }
    .banner-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
    .info-list { display: grid; grid-template-columns: auto 1fr; gap: 8px 14px; font-size: 13.5px; }
    .info-list dt { color: #6b7280; }
    .info-list dd { color: #111827; font-weight: 500; }
    .rules { white-space: pre-line; font-size: 13.5px; line-height: 1.6; color: #374151; margin-top: 14px; padding-top: 14px; border-top: 1px solid #f3f4f6; }
    .scorers { font-size: 12px; color: #6b7280; margin-top: 4px; }
    .scorer-row { display: flex; justify-content: space-between; align-items: center; padding: 9px 0; border-bottom: 1px solid #f3f4f6; font-size: 13.5px; }
    .scorer-row:last-child { border-bottom: none; }
    .status-note { font-size: 12.5px; color: #374151; text-align: right; }
    .dispute-box summary { list-style: none; }
    .dispute-box summary::-webkit-details-marker { display: none; }
    .dispute-box[open] summary { display: none; }
    .dispute-box textarea { width: 100%; min-height: 70px; resize: vertical; }
    .result-tools { display: flex; gap: 6px; justify-content: flex-end; margin-top: 6px; }
    .result-tools .btn { padding: 5px 10px; font-size: 12px; }
    @media (max-width: 640px) {
      .league-banner { padding: 18px; }
      .banner-left { flex-direction: column; align-items: flex-start; gap: 12px; }
      .banner-left .lg-crest.lg { width: 64px; height: 64px; }
      .banner-left h1 { font-size: 22px; }
      .banner-actions { align-items: stretch; width: 100%; }
      .status-note { text-align: left; }
    }
  </style>
@endpush

@section('content')
<div class="lg-wrap">
  @include('partials.back-button', ['href' => route('leagues.index'), 'label' => 'Back to Leagues'])

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  {{-- Banner --}}
  <div class="league-banner">
    <div class="banner-left">
      @include('leagues.partials.crest', ['league' => $league, 'size' => 'lg'])
      <div style="min-width: 0;">
        <h1>{{ $league->name }}</h1>
        <div class="badges" style="margin-bottom: 6px;">
          <span class="badge green">{{ $league->formatLabel() }}</span>
          @include('leagues.partials.status-badge', ['league' => $league])
          @unless($league->is_public)
            <span class="badge gray">Private</span>
          @endunless
        </div>
        <p class="meta">{{ $league->venue }} • {{ $league->district }}, {{ $league->state }}</p>
      </div>
    </div>

    <div class="banner-actions">
      @if($isAdmin)
        <a href="{{ route('leagues.manage', $league) }}" class="lg-pill"><span class="material-icons">tune</span> Manage League</a>
        <a href="{{ route('leagues.fixtures.index', $league) }}" class="lg-pill light"><span class="material-icons">event</span> Fixtures & Results</a>
        @if($reports->isNotEmpty())
          <a href="#score-reports" class="badge amber" style="font-size: 12.5px; padding: 5px 12px; text-decoration: none;">
            <span class="material-icons" style="font-size: 16px;">fact_check</span> {{ $reports->count() }} {{ Str::plural('result', $reports->count()) }} waiting for approval
          </a>
        @endif
      @endif

      @if($myEntry)
        @php $status = $myEntry->status; @endphp
        @if($status === 'approved')
          <span class="badge lime" style="align-self: flex-end;">{{ $managedTeam->name }} is in this league</span>
          @if($league->isOpen())
            <form method="POST" action="{{ route('leagues.withdraw', $league) }}" onsubmit="return confirm('Withdraw your team from this league?');">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-red btn-block">Withdraw Team</button>
            </form>
          @endif
        @elseif($status === 'pending')
          <p class="status-note"><span class="badge amber">Request pending</span><br>The league admin will review your team.</p>
          <form method="POST" action="{{ route('leagues.withdraw', $league) }}" onsubmit="return confirm('Cancel your join request?');">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-red btn-block">Cancel Request</button>
          </form>
        @elseif($status === 'waitlisted')
          <p class="status-note"><span class="badge blue">Priority Queue #{{ $myEntry->queue_position }}</span><br>You move in automatically when a slot opens.</p>
          <form method="POST" action="{{ route('leagues.withdraw', $league) }}" onsubmit="return confirm('Leave the priority queue?');">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-red btn-block">Leave Queue</button>
          </form>
        @elseif($status === 'rejected')
          <p class="status-note"><span class="badge red">Request declined</span><br>Ask the admin for a join code to try again.</p>
        @endif
      @elseif(! $isAdmin)
        @if(! $managedTeam)
          <a href="{{ route('teams.create') }}" class="lg-pill light">Create a team to join</a>
        @elseif($league->isOpen() && $league->is_public)
          <form method="POST" action="{{ route('leagues.request', $league) }}">
            @csrf
            <button type="submit" class="lg-pill"><span class="material-icons">how_to_reg</span> Request to Join</button>
          </form>
          <span class="meta">{{ $league->slotsLeft() > 0 ? $league->slotsLeft() . ' of ' . $league->max_teams . ' slots left' : 'League is full: requests wait for a free slot' }}</span>
        @elseif(! $league->isOpen())
          <span class="meta">Registration closed</span>
        @endif
      @endif
    </div>
  </div>

  <div class="two-col">
    {{-- Left: table/bracket + fixtures --}}
    <div class="stack">
      @if($reports->isNotEmpty())
        @include('leagues.partials.score-reports', ['league' => $league, 'reports' => $reports])
      @endif

      @if($myChecks->isNotEmpty())
        <section class="panel" id="my-scores" style="border-color: #c6e0b8;">
          <h2><span class="material-icons">scoreboard</span> {{ $managedTeam->name }}: match scores</h2>
          <p class="panel-sub">League scores are checked three ways: one team logs the score, the other team confirms it, then the league admin approves it.</p>
          <div class="stack" style="gap: 10px;">
            @foreach($myChecks as $fixture)
              @php
                $opponent = $fixture->home_team_id === $managedTeam->id ? $fixture->awayTeam : $fixture->homeTeam;
                $mine = $fixture->submitted_by_team_id === $managedTeam->id;
                $scorers = $fixture->goals->whereNotNull('player_id');
              @endphp
              <div class="row" style="align-items: flex-start;">
                <div style="min-width: 0; flex: 1 1 260px;">
                  <div class="row-title">
                    {{ $fixture->homeTeam->name }}
                    @if($fixture->hasScoreReport())
                      <span class="vs-pill" style="margin: 0 4px;">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
                    @else
                      vs
                    @endif
                    {{ $fixture->awayTeam->name }}
                  </div>
                  <p class="meta">{{ $fixture->round_label }} • {{ $fixture->match_date->format('D, d M Y • g:i A') }}</p>
                  @if($fixture->hasScoreReport() && $fixture->home_score === $fixture->away_score && $fixture->winner_team_id)
                    <p class="meta">{{ $fixture->winner_team_id === $fixture->home_team_id ? $fixture->homeTeam->name : $fixture->awayTeam->name }} went through (extra time / penalties)</p>
                  @endif
                  @if($fixture->hasScoreReport() && $scorers->isNotEmpty())
                    <p class="scorers">⚽ {{ $scorers->map(fn ($g) => $g->player->full_name . ($g->goals > 1 ? ' (' . $g->goals . ')' : ''))->join(', ') }}</p>
                  @endif
                  @if($fixture->hasScoreReport())
                    <div style="margin-top: 6px;">@include('leagues.partials.report-chip', ['fixture' => $fixture, 'viewerTeamId' => $managedTeam?->id])</div>
                  @endif
                  @if($fixture->status === 'disputed' && $fixture->dispute_reason)
                    <p style="font-size: 13px; color: #991b1b; margin-top: 6px;">“{{ $fixture->dispute_reason }}”</p>
                  @endif
                </div>

                <div class="row-actions" style="flex-direction: column; align-items: stretch;">
                  @if($fixture->status === 'scheduled')
                    <a href="{{ route('leagues.report.create', [$league, $fixture]) }}" class="btn btn-green"><span class="material-icons">edit_note</span> Log score</a>
                  @elseif($fixture->status === 'pending_confirmation' && ! $mine)
                    <form method="POST" action="{{ route('leagues.report.confirm', [$league, $fixture]) }}">
                      @csrf @method('PATCH')
                      <button type="submit" class="btn btn-green btn-block"><span class="material-icons">check</span> Confirm score</button>
                    </form>
                    <details class="dispute-box" @if($errors->has('dispute_reason') && old('dispute_fixture') == $fixture->id) open @endif>
                      <summary class="btn btn-red" style="width: 100%;"><span class="material-icons">report</span> Dispute</summary>
                      <form method="POST" action="{{ route('leagues.report.dispute', [$league, $fixture]) }}" style="display: flex; flex-direction: column; gap: 6px; min-width: 240px;">
                        @csrf @method('PATCH')
                        <input type="hidden" name="dispute_fixture" value="{{ $fixture->id }}">
                        <label for="dispute_{{ $fixture->id }}" class="meta" style="font-weight: 600; color: #374151;">What is wrong with this score?</label>
                        <textarea id="dispute_{{ $fixture->id }}" name="dispute_reason" class="input" maxlength="255" required placeholder="e.g. It finished 2-2, not 3-2">{{ old('dispute_fixture') == $fixture->id ? old('dispute_reason') : '' }}</textarea>
                        @if($errors->has('dispute_reason') && old('dispute_fixture') == $fixture->id)
                          <span class="error-text">{{ $errors->first('dispute_reason') }}</span>
                        @endif
                        <button type="submit" class="btn btn-red">Send dispute to admin</button>
                      </form>
                    </details>
                  @elseif($fixture->status === 'pending_confirmation')
                    <span class="meta" style="max-width: 200px;">Sent. {{ $opponent->name }} confirms or disputes it next.</span>
                  @elseif($fixture->status === 'pending_approval')
                    <span class="meta" style="max-width: 200px;">Both teams agree. The league admin approves it next.</span>
                  @else
                    <span class="meta" style="max-width: 200px;">The league admin will decide the result.</span>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      <section class="panel">
        @if($league->isKnockout())
          <h2><span class="material-icons">account_tree</span> Knockout Bracket</h2>
          @include('leagues.partials.knockout-bracket', ['bracket' => $bracket, 'isAdmin' => $isAdmin])
        @else
          <h2><span class="material-icons">leaderboard</span> Standings</h2>
          @include('leagues.partials.standings-table', ['table' => $table, 'highlightTeamId' => $managedTeam?->id])
        @endif
      </section>

      <section class="panel">
        <h2><span class="material-icons">event</span> Fixtures & Results</h2>
        @forelse($rounds as $label => $roundFixtures)
          <div class="round-title">{{ $label }}</div>
          @foreach($roundFixtures as $fixture)
            <div class="row">
              <div style="min-width: 0;">
                <div class="row-title">
                  <a href="{{ route('teams.show', $fixture->homeTeam) }}">{{ $fixture->homeTeam->name }}</a>
                  vs
                  <a href="{{ route('teams.show', $fixture->awayTeam) }}">{{ $fixture->awayTeam->name }}</a>
                </div>
                <p class="meta">{{ $fixture->match_date->format('D, d M Y • g:i A') }} • {{ $fixture->venue }}</p>
                @if($fixture->isCompleted() && $fixture->goals->whereNotNull('player_id')->isNotEmpty())
                  <p class="scorers">
                    ⚽ {{ $fixture->goals->whereNotNull('player_id')->map(fn ($g) => $g->player->full_name . ($g->goals > 1 ? ' (' . $g->goals . ')' : ''))->join(', ') }}
                  </p>
                @endif
              </div>
              @if($fixture->isCompleted())
                <div style="text-align: right;">
                  <span class="score-pill">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
                  @if($fixture->home_score === $fixture->away_score && $fixture->winnerTeam)
                    <p class="meta" style="margin-top: 4px;">{{ $fixture->winnerTeam->name }} won on pens</p>
                  @endif
                  @if($isAdmin)
                    <div class="result-tools">
                      <a href="{{ route('leagues.fixtures.result', [$league, $fixture]) }}" class="btn btn-light" aria-label="Edit result of {{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}"><span class="material-icons">edit</span> Edit</a>
                      <form method="POST" action="{{ route('leagues.fixtures.result.clear', [$league, $fixture]) }}"
                            onsubmit="return confirm('Delete this result? The match goes back to scheduled and the {{ $league->isKnockout() ? 'bracket' : 'table' }} is recalculated.');">
                        @csrf @method('DELETE')
                        <input type="hidden" name="return" value="league">
                        <button type="submit" class="btn btn-red" aria-label="Delete result of {{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}"><span class="material-icons">delete</span> Delete</button>
                      </form>
                    </div>
                  @endif
                </div>
              @elseif($fixture->hasScoreReport())
                <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 4px;">
                  <span class="vs-pill" title="Reported score, not counted yet">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
                  @include('leagues.partials.report-chip', ['fixture' => $fixture, 'viewerTeamId' => $managedTeam?->id])
                </div>
              @else
                <span class="vs-pill">{{ $fixture->match_date->format('g:i A') }}</span>
              @endif
            </div>
          @endforeach
        @empty
          <p class="empty">No fixtures yet. They appear here once the league admin creates them.</p>
        @endforelse
      </section>
    </div>

    {{-- Right: info, teams, top scorers --}}
    <div class="stack">
      <section class="panel">
        <h2><span class="material-icons">info</span> League Info</h2>
        <dl class="info-list">
          <dt>Admin</dt><dd>{{ $league->admin->name }}</dd>
          <dt>Teams</dt><dd>{{ $league->approved_teams_count }} / {{ $league->max_teams }}</dd>
          <dt>Format</dt><dd>{{ $league->formatLabel() }}{{ $league->isRoundRobin() && $league->legs === 2 ? ' (home & away)' : '' }}</dd>
          @if($league->isRoundRobin())
            <dt>Points</dt><dd>{{ $league->pointsLabel() }} (W-D-L)</dd>
          @endif
          @if($league->start_date)
            <dt>Starts</dt><dd>{{ $league->start_date->format('d M Y') }}</dd>
          @endif
          <dt>Fee</dt><dd>{{ $league->registration_fee > 0 ? 'RM ' . number_format($league->registration_fee, 0) . ' / team (paid to admin)' : 'Free' }}</dd>
        </dl>
        @if($league->registration_rules)
          <div class="rules"><strong>Registration Rules</strong><br>{{ $league->registration_rules }}</div>
        @endif
      </section>

      <section class="panel">
        <h2><span class="material-icons">groups</span> Teams <span class="count">{{ $approvedTeams->count() }}</span></h2>
        @forelse($approvedTeams as $team)
          <div class="scorer-row">
            <a href="{{ route('teams.show', $team) }}" style="color: #111827; font-weight: 600; text-decoration: none;">{{ $team->name }}</a>
            <span class="meta">{{ $team->district }}</span>
          </div>
        @empty
          <p class="empty">No teams have joined yet.</p>
        @endforelse
      </section>

      <section class="panel">
        <h2><span class="material-icons">sports_soccer</span> Top Goalscorers</h2>
        @forelse($topScorers as $index => $scorer)
          <div class="scorer-row">
            <span><strong>{{ $index + 1 }}.</strong> {{ $scorer->player->full_name }} <span class="meta">• {{ $scorer->team->name }}</span></span>
            <span class="score-pill" style="font-size: 13px; padding: 3px 12px;">{{ $scorer->total_goals }}</span>
          </div>
        @empty
          <p class="empty">No goals recorded yet.</p>
        @endforelse
      </section>
    </div>
  </div>
</div>
@endsection
