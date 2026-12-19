{{--
  Referee line on a fixture row (Teams > Friendly Matches, League fixtures).
  $fixture: with referee.refereeProfile and pendingRefereeRequest.referee loaded
  $canHire: the viewer may request a referee for this fixture
--}}
@once
  @push('styles')
    <style>
      .ref-chip { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; font-size: 12.5px; margin-top: 6px; color: #374151; }
      .ref-chip .material-icons { font-size: 16px; color: #2e6417; }
      .ref-chip a { color: #2e6417; font-weight: 600; text-decoration: none; }
      .ref-chip a:hover { text-decoration: underline; }
      .ref-chip .waiting { color: #92400e; font-weight: 600; }
      .ref-chip .tick { font-size: 15px; color: #2563eb; }
    </style>
  @endpush
@endonce

@php
  $assigned = $fixture->referee;
  $assignedProfile = $assigned?->refereeProfile;
  $pending = $fixture->pendingRefereeRequest;
  $hireable = ($canHire ?? false) && $fixture->status === 'scheduled' && ! $fixture->hasKickedOff();
@endphp

@if($assigned)
  <div class="ref-chip">
    <span class="material-icons">sports</span> Referee:
    @if($assignedProfile)
      <a href="{{ route('referees.show', $assignedProfile) }}">{{ $assigned->name }}</a>
      <span>({{ $assignedProfile->isCertified() ? 'FAM ' . $assignedProfile->fam_class : 'Uncertified' }})</span>
      @if($assignedProfile->isVerified())
        <span class="material-icons tick" aria-label="Verified Official">verified</span>
      @endif
    @else
      <span>{{ $assigned->name }}</span>
    @endif
  </div>
@elseif($pending && ! $fixture->hasKickedOff())
  <div class="ref-chip">
    <span class="material-icons">hourglass_top</span>
    <span class="waiting">Referee requested: {{ $pending->referee?->name }} (waiting for answer)</span>
  </div>
@elseif($hireable)
  <div class="ref-chip">
    <span class="material-icons">sports</span>
    No referee yet • <a href="{{ route('referees.index', ['fixture' => $fixture->id]) }}">Find a referee</a>
  </div>
@endif
