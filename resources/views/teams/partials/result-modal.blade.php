{{--
  Pop-up with a match result and its goalscorers.
  $fixture: completed (or pending) fixture with homeTeam, awayTeam, goals.player loaded.
  $canChange (optional): the viewer manages one of the teams, so they can ask to edit or delete it.
  $myTeamId (optional): the viewer's team.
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

    @if(($canChange ?? false) && $fixture->isFriendly() && $fixture->isCompleted())
      <div class="change-box">
        @if($fixture->hasPendingCorrection())
          @php $byMe = $fixture->correction_by_team_id === ($myTeamId ?? null); @endphp
          <p>
            <span class="material-icons">pending_actions</span>
            {{ $byMe ? 'You asked' : $fixture->correctionByTeam?->name . ' asked' }} to
            {{ $fixture->correction['type'] === 'delete' ? 'delete this result' : 'change it to ' . $fixture->correction['home_score'] . ' - ' . $fixture->correction['away_score'] }}.
            {{ $byMe ? 'Waiting for the other manager.' : 'Answer it under Score Verification.' }}
          </p>
        @else
          <p><span class="material-icons">info</span> Something wrong? Either manager can ask to change or delete this result. It only changes if the other manager accepts.</p>
          <div class="change-actions">
            <button type="button" class="btn-green" data-swap-modal="edit-result-modal-{{ $fixture->id }}">
              <span class="material-icons" style="font-size: 16px;">edit</span> Request a change
            </button>
            <details class="delete-request">
              <summary class="btn-red"><span class="material-icons" style="font-size: 16px;">delete</span> Request delete</summary>
              <form method="POST" action="{{ route('friendlies.correction.request', $fixture) }}">
                @csrf
                <input type="hidden" name="type" value="delete">
                <label for="delete-reason-{{ $fixture->id }}">Why should it be deleted? (optional)</label>
                <input type="text" id="delete-reason-{{ $fixture->id }}" name="reason" maxlength="255" placeholder="e.g. The match was not played">
                <button type="submit" class="btn-red">Send delete request</button>
              </form>
            </details>
          </div>
        @endif
      </div>
    @endif
  </div>
</dialog>
