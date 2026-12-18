{{--
  Pop-up with a match result and its goalscorers.
  $fixture: completed (or pending) fixture with homeTeam, awayTeam, goals.player loaded.
--}}
@php
  $home = $fixture->homeTeam;
  $away = $fixture->awayTeam;
  $outcome = $fixture->home_score === $fixture->away_score
      ? 'Draw'
      : (($fixture->home_score > $fixture->away_score ? $home->name : $away->name) . ' won');
@endphp

<dialog class="xi-modal" id="result-modal-{{ $fixture->id }}" aria-labelledby="result-title-{{ $fixture->id }}">
  <div class="modal-head">
    <h3 id="result-title-{{ $fixture->id }}"><span class="material-icons">sports_score</span> Match Result</h3>
    <button type="button" class="modal-close" data-close-modal aria-label="Close">
      <span class="material-icons">close</span>
    </button>
  </div>

  <div class="modal-body">
    <p class="modal-meta">
      {{ $fixture->league_id ? 'League match' : 'Friendly' }} • {{ $fixture->kickOffLabel() }} • {{ $fixture->venue }}
    </p>

    <div class="result-board">
      <div class="rb-team">
        <a href="{{ route('teams.show', $home) }}">{{ $home->name }}</a>
        <span>Home</span>
      </div>
      <div class="rb-score">{{ $fixture->home_score }} <span>-</span> {{ $fixture->away_score }}</div>
      <div class="rb-team">
        <a href="{{ route('teams.show', $away) }}">{{ $away->name }}</a>
        <span>Away</span>
      </div>
    </div>
    <p class="rb-outcome">{{ $outcome }}</p>

    <h4 class="modal-subtitle">Goalscorers</h4>
    <div class="goal-cols">
      <div>
        <strong>{{ $home->name }}</strong>
        @include('teams.partials.goal-list', ['fixture' => $fixture, 'team' => $home, 'score' => $fixture->home_score])
      </div>
      <div>
        <strong>{{ $away->name }}</strong>
        @include('teams.partials.goal-list', ['fixture' => $fixture, 'team' => $away, 'score' => $fixture->away_score])
      </div>
    </div>
  </div>
</dialog>
