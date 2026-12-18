{{--
  Goalscorers of one team in one match (no minutes, just who scored and how many).
  $fixture (with goals.player loaded), $team, $score (that team's goals).
--}}
@php
  $teamGoals = $fixture->goals->where('team_id', $team->id);
  $playerGoals = $teamGoals->where('is_own_goal', false);
  $ownGoals = (int) $teamGoals->where('is_own_goal', true)->sum('goals');
  $unassigned = max(0, (int) $score - (int) $teamGoals->sum('goals'));
@endphp

<ul class="goal-list">
  @foreach($playerGoals as $goal)
    <li>
      <span class="material-icons">sports_soccer</span>
      <span>{{ $goal->player?->full_name ?? 'Removed player' }}</span>
      @if($goal->goals > 1)
        <span class="goal-count">×{{ $goal->goals }}</span>
      @endif
    </li>
  @endforeach

  @if($ownGoals > 0)
    <li class="muted">
      <span class="material-icons">sports_soccer</span>
      <span>Own goal{{ $ownGoals > 1 ? 's' : '' }} (by opponent)</span>
      @if($ownGoals > 1)
        <span class="goal-count">×{{ $ownGoals }}</span>
      @endif
    </li>
  @endif

  @if($unassigned > 0)
    <li class="muted">{{ $unassigned }} {{ Str::plural('goal', $unassigned) }} without a recorded scorer</li>
  @endif

  @if((int) $score === 0)
    <li class="muted">No goals</li>
  @endif
</ul>
