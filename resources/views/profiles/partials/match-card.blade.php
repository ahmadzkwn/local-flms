{{--
  One verified match in an Activity row.
  $fixture: completed Fixture with homeTeam, awayTeam, league loaded.
  $teamId: the team whose result (W/D/L) is shown, or null.
  $note: text beside the result square.
--}}
@php $res = $teamId ? $fixture->resultFor($teamId) : null; @endphp
<div class="pf-match">
  <div class="pf-match-top">
    <b>{{ $fixture->league?->name ?? 'Friendly' }}</b>
    <span>{{ $fixture->match_date->format('D j M Y') }}</span>
  </div>
  <div class="pf-match-line">
    <span><a href="{{ route('teams.show', $fixture->homeTeam) }}" style="color: inherit; text-decoration: none;">{{ $fixture->homeTeam->name }}</a></span>
    <span>{{ $fixture->home_score }}</span>
  </div>
  <div class="pf-match-line">
    <span><a href="{{ route('teams.show', $fixture->awayTeam) }}" style="color: inherit; text-decoration: none;">{{ $fixture->awayTeam->name }}</a></span>
    <span>{{ $fixture->away_score }}</span>
  </div>
  <div class="pf-match-foot">
    @if($res)
      <span class="pf-res {{ $res }}" aria-label="{{ ['W' => 'Win', 'D' => 'Draw', 'L' => 'Loss'][$res] }}">{{ $res }}</span>
    @endif
    <span>{{ $note }}</span>
  </div>
</div>
