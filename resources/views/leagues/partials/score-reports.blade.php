{{--
  League admin: score reports waiting for approval (step 3 of the three-way check).
  $league, $reports (fixtures with homeTeam, awayTeam, submittedByTeam, goals.player)
--}}
<section class="panel" id="score-reports" style="border-color: #fde68a; scroll-margin-top: 90px;">
  <h2><span class="material-icons">fact_check</span> Score reports waiting for you <span class="badge amber">{{ $reports->count() }}</span></h2>
  <p class="panel-sub">Standings only change once you approve. Approve the reported score, edit it first, or reject it so the teams log it again.</p>

  <div class="stack" style="gap: 10px;">
    @foreach($reports as $fixture)
      @php $scorers = $fixture->goals->whereNotNull('player_id'); @endphp
      <div class="row" style="align-items: flex-start;">
        <div style="min-width: 0; flex: 1 1 260px;">
          <div class="row-title">{{ $fixture->homeTeam->name }} <span class="score-pill" style="font-size: 13px; padding: 3px 10px; margin: 0 4px;">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span> {{ $fixture->awayTeam->name }}</div>
          <p class="meta">{{ $fixture->round_label }} • {{ $fixture->match_date->format('D, d M Y • g:i A') }} • Logged by {{ $fixture->submittedByTeam?->name ?? 'a team' }}</p>
          @if($fixture->home_score === $fixture->away_score && $fixture->winner_team_id)
            <p class="meta">{{ $fixture->winner_team_id === $fixture->home_team_id ? $fixture->homeTeam->name : $fixture->awayTeam->name }} went through (extra time / penalties)</p>
          @endif
          @if($scorers->isNotEmpty())
            <p class="meta">⚽ {{ $scorers->map(fn ($g) => $g->player->full_name . ($g->goals > 1 ? ' (' . $g->goals . ')' : ''))->join(', ') }}</p>
          @endif
          <div style="margin-top: 6px;">@include('leagues.partials.report-chip', ['fixture' => $fixture])</div>
          @if($fixture->status === 'disputed' && $fixture->dispute_reason)
            <p style="font-size: 13px; color: #991b1b; margin-top: 6px;">“{{ $fixture->dispute_reason }}”</p>
          @endif
        </div>
        <div class="row-actions">
          <form method="POST" action="{{ route('leagues.report.approve', [$league, $fixture]) }}">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-green"><span class="material-icons">check</span> Approve</button>
          </form>
          <a href="{{ route('leagues.fixtures.result', [$league, $fixture]) }}" class="btn btn-light"><span class="material-icons">edit</span> Edit</a>
          <form method="POST" action="{{ route('leagues.report.reject', [$league, $fixture]) }}"
                onsubmit="return confirm('Reject this score? The teams will need to log it again.');">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-red"><span class="material-icons">close</span> Reject</button>
          </form>
        </div>
      </div>
    @endforeach
  </div>
</section>
