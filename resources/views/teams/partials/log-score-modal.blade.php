{{--
  Log Score pop-up for a friendly: final score + goalscorers for both teams (no minutes).
  $fixture: scheduled fixture with homeTeam.players and awayTeam.players (approved squad) loaded.
--}}
@php
  // Refill the form only if the last (failed) submission was for this match.
  $isRetry = (int) old('score_fixture_id') === $fixture->id;
  $val = fn (string $key) => $isRetry ? old($key) : null;
  $sides = [
      ['side' => 'home', 'team' => $fixture->homeTeam, 'label' => 'Home'],
      ['side' => 'away', 'team' => $fixture->awayTeam, 'label' => 'Away'],
  ];
@endphp

<dialog class="xi-modal wide" id="score-modal-{{ $fixture->id }}" aria-labelledby="score-title-{{ $fixture->id }}">
  <form method="POST" action="{{ route('fixtures.score.submit', $fixture) }}" class="score-form" novalidate>
    @csrf
    <input type="hidden" name="score_fixture_id" value="{{ $fixture->id }}">

    <div class="modal-head">
      <h3 id="score-title-{{ $fixture->id }}"><span class="material-icons">scoreboard</span> Log Score</h3>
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
        Send for Verification
      </button>
    </div>
  </form>
</dialog>
