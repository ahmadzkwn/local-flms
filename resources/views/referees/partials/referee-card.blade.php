{{--
  Directory card. Contact details are never shown here (only after a request is accepted).
  $profile: RefereeProfile with user + matches_refereed
--}}
<article class="rf-card">
  <div class="rf-card-top">
    @include('referees.partials.avatar', ['user' => $profile->user])
    <div style="min-width: 0;">
      <a href="{{ route('referees.show', $profile) }}" class="rf-card-name">
        <span class="text">{{ $profile->user->name }}</span>
        @if($profile->isVerified())
          <span class="material-icons verified-tick" title="Verified Official" aria-label="Verified Official">verified</span>
        @endif
      </a>
      @include('referees.partials.class-badge', ['profile' => $profile])
    </div>
  </div>

  <ul class="rf-card-meta">
    <li><span class="material-icons">place</span> {{ $profile->coverageLabel() }}</li>
    <li><span class="material-icons">payments</span> <span class="fee">{{ $profile->feeLabel() }}</span></li>
    <li><span class="material-icons">sports_score</span> {{ $profile->matches_refereed ?? 0 }} {{ Str::plural('match', $profile->matches_refereed ?? 0) }} refereed on XI</li>
  </ul>

  <div class="rf-card-actions">
    <a href="{{ route('referees.show', $profile) }}" class="rf-pill light sm">Profile</a>
    <button type="button" class="rf-pill sm" data-request-referee="{{ $profile->user_id }}" data-referee-name="{{ $profile->user->name }}">
      <span class="material-icons">send</span> Request
    </button>
  </div>
</article>
