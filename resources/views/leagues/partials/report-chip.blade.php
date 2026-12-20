{{-- Where a league score report stands (shown on fixture rows). $fixture needs homeTeam and awayTeam; $viewerTeamId (optional) is the viewer's team. --}}
@if($fixture->hasScoreReport())
  @php $checker = $fixture->submitted_by_team_id === $fixture->home_team_id ? $fixture->awayTeam : $fixture->homeTeam; @endphp
  @if($fixture->status === 'pending_confirmation')
    <span class="badge amber"><span class="material-icons" style="font-size: 14px;">hourglass_top</span> {{ ($viewerTeamId ?? null) === $checker->id ? 'Waiting for you to confirm' : 'Waiting for ' . $checker->name }}</span>
  @elseif($fixture->status === 'pending_approval')
    <span class="badge blue"><span class="material-icons" style="font-size: 14px;">how_to_reg</span> Waiting for admin approval</span>
  @else
    <span class="badge red"><span class="material-icons" style="font-size: 14px;">report</span> Disputed</span>
  @endif
@endif
