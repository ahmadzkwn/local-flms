{{--
  Score pop-up for a friendly: final score + goalscorers for both teams (no minutes).
  $fixture: fixture with homeTeam.players and awayTeam.players (approved squad) loaded.
  $mode: "log" (default) logs the score of a played match; "correction" asks the other
         manager to change a verified result (needs goals loaded, starts from the result).
--}}
@php
  $mode = $mode ?? 'log';
  $isCorrection = $mode === 'correction';
  $modalId = ($isCorrection ? 'edit-result-modal-' : 'score-modal-') . $fixture->id;

  // Refill the form only if the last (failed) submission was for this pop-up.
  $isRetry = old('score_modal') ? old('score_modal') === $modalId : (! $isCorrection && (int) old('score_fixture_id') === $fixture->id);
  $current = $isCorrection ? [
      'home_score' => $fixture->home_score,
      'away_score' => $fixture->away_score,
      'home_own_goals' => $fixture->goals->where('team_id', $fixture->home_team_id)->where('is_own_goal', true)->sum('goals') ?: null,
      'away_own_goals' => $fixture->goals->where('team_id', $fixture->away_team_id)->where('is_own_goal', true)->sum('goals') ?: null,
  ] + $fixture->goals->where('is_own_goal', false)->whereNotNull('player_id')
      ->mapWithKeys(fn ($g) => [($g->team_id === $fixture->home_team_id ? 'home' : 'away') . '_goals.' . $g->player_id => $g->goals])->all() : [];
  $val = fn (string $key) => $isRetry ? old($key) : ($current[$key] ?? null);
  $sides = [
      ['side' => 'home', 'team' => $fixture->homeTeam, 'label' => 'Home'],
      ['side' => 'away', 'team' => $fixture->awayTeam, 'label' => 'Away'],
  ];
@endphp

<dialog class="xi-modal wide" id="{{ $modalId }}" aria-labelledby="{{ $modalId }}-title">
  <form method="POST" action="{{ $isCorrection ? route('friendlies.correction.request', $fixture) : route('fixtures.score.submit', $fixture) }}" class="score-form" novalidate>
    @csrf
    <input type="hidden" name="score_fixture_id" value="{{ $fixture->id }}">
    <input type="hidden" name="score_modal" value="{{ $modalId }}">
    @if($isCorrection)
      <input type="hidden" name="type" value="edit">
    @endif

    <div class="modal-head">
      <h3 id="{{ $modalId }}-title"><span class="material-icons">{{ $isCorrection ? 'edit' : 'scoreboard' }}</span> {{ $isCorrection ? 'Request a Change' : 'Log Score' }}</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Close">
        <span class="material-icons">close</span>
      </button>
    </div>

    <div class="modal-body">
      @if($isRetry && ($errors->any() || session('error')))
        <div class="alert alert-error" style="margin-bottom: 14px;">
          {{ session('error') ?? $errors->first() }}
        </div>
      @endif

      <p class="modal-meta">Friendly • {{ $fixture->kickOffLabel() }} • {{ $fixture->venue }}</p>
      @if($isCorrection)
        <p class="modal-hint" style="margin-bottom: 12px;">Change the score or scorers below. {{ $fixture->home_team_id === ($myTeamId ?? null) ? $fixture->awayTeam->name : $fixture->homeTeam->name }} has to accept the change before the result is updated.</p>
      @endif

      <div class="score-board">
        <div class="sb-team">{{ $fixture->homeTeam->name }}<span>Home</span></div>
        <div class="sb-inputs">
          <input type="number" name="home_score" class="score-input" data-side="home" min="0" max="50" required
                 value="{{ $val('home_score') }}" placeholder="0" aria-label="{{ $fixture->homeTeam->name }} goals">
          <span class="sb-dash">-</span>
          <input type="number" name="away_score" class="score-input" data-side="away" min="0" max="50" required
                 value="{{ $val('away_score') }}" placeholder="0" aria-label="{{ $fixture->awayTeam->name }} goals">
        </div>
        <div class="sb-team">{{ $fixture->awayTeam->name }}<span>Away</span></div>
      </div>

      <h4 class="modal-subtitle">Goalscorers <span>(optional)</span></h4>
      <p class="modal-hint">Enter how many goals each player scored. Goals you leave out are saved without a scorer. Own goals count for the team that benefited.</p>

      <div class="scorer-grid">
        @foreach($sides as $col)
          <div>
            <div class="scorer-head">
              <strong>{{ $col['team']->name }}</strong>
              <span class="tally" data-side="{{ $col['side'] }}">0 / 0 assigned</span>
            </div>

            @forelse($col['team']->players as $player)
              <div class="player-line">
                <span>
                  @if($player->pivot->jersey_number)<strong>#{{ $player->pivot->jersey_number }}</strong>@endif
                  {{ $player->full_name }}
                  <span class="pos">{{ $player->pivot->position ?? $player->preferred_position }}</span>
                </span>
                <input type="number" min="0" max="50" class="goal-input" data-side="{{ $col['side'] }}"
                       name="{{ $col['side'] }}_goals[{{ $player->id }}]"
                       value="{{ $val($col['side'] . '_goals.' . $player->id) }}"
                       placeholder="0" aria-label="Goals by {{ $player->full_name }}">
              </div>
            @empty
              <p class="modal-hint" style="padding: 6px 0;">No approved squad players yet. Goals will be saved without a scorer.</p>
            @endforelse

            <div class="player-line">
              <span class="pos" style="margin: 0;">Own goals (scored by opponent)</span>
              <input type="number" min="0" max="50" class="goal-input" data-side="{{ $col['side'] }}"
                     name="{{ $col['side'] }}_own_goals" value="{{ $val($col['side'] . '_own_goals') }}" placeholder="0"
                     aria-label="Own goals in favour of {{ $col['team']->name }}">
            </div>
          </div>
        @endforeach
      </div>

      <p class="form-error" hidden></p>
    </div>

    <div class="modal-foot">
      <button type="button" class="btn-cancel" data-close-modal>Cancel</button>
      <button type="submit" class="btn-submit-score">
        <span class="material-icons">send</span>
        {{ $isCorrection ? 'Send Change Request' : 'Send for Verification' }}
      </button>
    </div>
  </form>
</dialog>
