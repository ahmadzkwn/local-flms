@extends('layouts.app')

@section('title', 'Result - ' . $fixture->homeTeam->name . ' vs ' . $fixture->awayTeam->name . ' - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .result-wrap { max-width: 900px; margin: 0 auto; }
    .scoreboard { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 16px; text-align: center; }
    .scoreboard .team-name { font-size: 17px; font-weight: 700; color: #111827; }
    .scoreboard input { width: 86px; height: 70px; font-size: 34px; font-weight: 700; text-align: center; border: 2px solid #d1d5db; border-radius: 14px; font-family: inherit; }
    .scoreboard input:focus { outline: none; border-color: #2e6417; }
    .scoreboard .dash { font-size: 30px; font-weight: 700; color: #6b7280; }
    .score-inputs { display: flex; align-items: center; gap: 12px; }
    .scorer-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .player-line { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 7px 0; border-bottom: 1px solid #f3f4f6; font-size: 13.5px; }
    .player-line input { width: 64px; padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 7px; text-align: center; font-family: inherit; }
    .tally { font-size: 12px; font-weight: 700; padding: 2px 9px; border-radius: 9999px; background: #e6f2df; color: #2e6417; }
    .tally.over { background: #fee2e2; color: #991b1b; }
    #winnerBox { display: none; }
    @media (max-width: 640px) {
      .scoreboard { grid-template-columns: 1fr; }
      .scorer-grid { grid-template-columns: 1fr; }
    }
  </style>
@endpush

@section('content')
<div class="result-wrap">
  @include('partials.back-button', ['href' => route('leagues.fixtures.index', $league), 'label' => 'Back to Fixtures'])

  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <h1 class="lg-heading" style="font-size: 28px; margin-bottom: 6px;">{{ $fixture->isCompleted() ? 'Edit Result' : 'Enter Result' }}</h1>
  <p class="meta" style="margin-bottom: 22px;">
    {{ $league->name }} • {{ $fixture->round_label }} • {{ $fixture->match_date->format('D, d M Y • g:i A') }} • {{ $fixture->venue }}
  </p>

  <form method="POST" action="{{ route('leagues.fixtures.result.save', [$league, $fixture]) }}" id="resultForm">
    @csrf
    @method('PUT')

    <section class="panel" style="margin-bottom: 22px;">
      <h2><span class="material-icons">scoreboard</span> Final Score</h2>
      <div class="scoreboard">
        <div class="team-name">{{ $fixture->homeTeam->name }}<br><span class="meta">Home</span></div>
        <div class="score-inputs">
          <input type="number" name="home_score" id="home_score" min="0" max="99" required value="{{ old('home_score', $fixture->home_score) }}" aria-label="{{ $fixture->homeTeam->name }} goals">
          <span class="dash">-</span>
          <input type="number" name="away_score" id="away_score" min="0" max="99" required value="{{ old('away_score', $fixture->away_score) }}" aria-label="{{ $fixture->awayTeam->name }} goals">
        </div>
        <div class="team-name">{{ $fixture->awayTeam->name }}<br><span class="meta">Away</span></div>
      </div>

      @if($league->isKnockout())
        <div id="winnerBox" style="margin-top: 18px;">
          <div class="field" style="margin-bottom: 0;">
            <label for="winner_team_id">Level score: who advances? (extra time / penalties) *</label>
            <select id="winner_team_id" name="winner_team_id" class="input">
              <option value="">Choose the winner...</option>
              <option value="{{ $fixture->home_team_id }}" @selected(old('winner_team_id', $fixture->winner_team_id) == $fixture->home_team_id)>{{ $fixture->homeTeam->name }}</option>
              <option value="{{ $fixture->away_team_id }}" @selected(old('winner_team_id', $fixture->winner_team_id) == $fixture->away_team_id)>{{ $fixture->awayTeam->name }}</option>
            </select>
          </div>
        </div>
      @endif
    </section>

    <section class="panel" style="margin-bottom: 22px;">
      <h2><span class="material-icons">sports_soccer</span> Goalscorers <span class="meta" style="font-weight: 500;">(optional)</span></h2>
      <p class="panel-sub">Enter how many goals each player scored. Goals you don't assign are saved as "unassigned". Own goals count for the team that benefited.</p>

      <div class="scorer-grid">
        @foreach([['side' => 'home', 'team' => $fixture->homeTeam, 'squad' => $homeSquad, 'own' => $homeOwnGoals], ['side' => 'away', 'team' => $fixture->awayTeam, 'squad' => $awaySquad, 'own' => $awayOwnGoals]] as $col)
          <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
              <strong style="font-size: 14px;">{{ $col['team']->name }}</strong>
              <span class="tally" id="{{ $col['side'] }}_tally">0 / 0</span>
            </div>
            @forelse($col['squad'] as $player)
              <div class="player-line">
                <span>
                  @if($player->pivot->jersey_number)<strong>#{{ $player->pivot->jersey_number }}</strong>@endif
                  {{ $player->full_name }}
                  <span class="meta">{{ $player->pivot->position ?? $player->preferred_position }}</span>
                </span>
                <input type="number" min="0" max="99" class="goal-input" data-side="{{ $col['side'] }}"
                       name="{{ $col['side'] }}_goals[{{ $player->id }}]"
                       value="{{ old($col['side'] . '_goals.' . $player->id, $goalsByPlayer[$player->id] ?? '') }}"
                       placeholder="0" aria-label="Goals by {{ $player->full_name }}">
              </div>
            @empty
              <p class="empty" style="padding: 6px 0;">No approved squad players. Goals will be saved as unassigned.</p>
            @endforelse
            <div class="player-line">
              <span class="meta">Own goals (scored by opponent)</span>
              <input type="number" min="0" max="99" class="goal-input" data-side="{{ $col['side'] }}"
                     name="{{ $col['side'] }}_own_goals" value="{{ old($col['side'] . '_own_goals', $col['own'] ?: '') }}" placeholder="0"
                     aria-label="Own goals in favour of {{ $col['team']->name }}">
            </div>
          </div>
        @endforeach
      </div>
    </section>

    <button type="submit" class="lg-pill" style="width: 100%; justify-content: center; padding: 13px;">
      <span class="material-icons">check_circle</span>
      Save Result & Update {{ $league->isKnockout() ? 'Bracket' : 'Standings' }}
    </button>
  </form>

  @if($fixture->isCompleted())
    <form method="POST" action="{{ route('leagues.fixtures.result.clear', [$league, $fixture]) }}" style="margin-top: 14px;"
          onsubmit="return confirm('Clear this result? The match goes back to scheduled and the table is recalculated.');">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-red btn-block">Clear Result</button>
    </form>
  @endif
</div>
@endsection

@push('scripts')
<script>
  (function () {
    const home = document.getElementById('home_score');
    const away = document.getElementById('away_score');
    const winnerBox = document.getElementById('winnerBox');
    const winner = document.getElementById('winner_team_id');

    function refresh() {
      const scores = { home: parseInt(home.value || '0', 10), away: parseInt(away.value || '0', 10) };

      ['home', 'away'].forEach((side) => {
        let assigned = 0;
        document.querySelectorAll('.goal-input[data-side="' + side + '"]').forEach((input) => {
          assigned += parseInt(input.value || '0', 10);
        });
        const tally = document.getElementById(side + '_tally');
        tally.textContent = assigned + ' / ' + scores[side] + ' assigned';
        tally.classList.toggle('over', assigned > scores[side]);
      });

      if (winnerBox) {
        const level = home.value !== '' && away.value !== '' && scores.home === scores.away;
        winnerBox.style.display = level ? 'block' : 'none';
        winner.required = level;
      }
    }

    document.getElementById('resultForm').addEventListener('input', refresh);
    refresh();
  })();
</script>
@endpush
