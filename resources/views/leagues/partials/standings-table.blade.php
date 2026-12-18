{{-- Live round-robin table. $table from StandingsService::table(), optional $highlightTeamId. --}}
@if($table->isEmpty())
  <p class="empty">No approved teams yet.</p>
@else
  <div class="table-scroll">
    <table class="standings">
      <thead>
        <tr>
          <th>Pos</th>
          <th class="team">Team</th>
          <th title="Played">P</th>
          <th title="Won">W</th>
          <th title="Drawn">D</th>
          <th title="Lost">L</th>
          <th title="Goals For">GF</th>
          <th title="Goals Against">GA</th>
          <th title="Goal Difference">GD</th>
          <th title="Points">Pts</th>
        </tr>
      </thead>
      <tbody>
        @foreach($table as $row)
          <tr class="{{ isset($highlightTeamId) && $row->team->id === $highlightTeamId ? 'mine' : '' }}">
            <td><span class="pos {{ $row->position === 1 && $row->played > 0 ? 'top' : '' }}">{{ $row->position }}</span></td>
            <td class="team"><a href="{{ route('teams.show', $row->team) }}">{{ $row->team->name }}</a></td>
            <td>{{ $row->played }}</td>
            <td>{{ $row->won }}</td>
            <td>{{ $row->drawn }}</td>
            <td>{{ $row->lost }}</td>
            <td>{{ $row->goals_for }}</td>
            <td>{{ $row->goals_against }}</td>
            <td>{{ $row->goal_difference > 0 ? '+' : '' }}{{ $row->goal_difference }}</td>
            <td class="pts">{{ $row->points }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <p class="meta" style="margin-top: 10px;">Sorted by Points, Goal Difference, Goals For, then Team Name. Points: {{ $league->pointsLabel() }}.</p>
@endif
