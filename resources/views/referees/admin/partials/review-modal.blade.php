{{--
  Review one certificate: preview, approve, reject (pending) or revoke (verified).
  $profile: RefereeProfile with user
--}}
@php
  $fileUrl = route('referees.certificate', $profile);
  $isPdf = str_ends_with(strtolower((string) $profile->certificate_path), '.pdf');
@endphp

<dialog class="xi-modal wide" id="review-{{ $profile->id }}" aria-labelledby="review-title-{{ $profile->id }}">
  <div class="modal-head">
    <h3 id="review-title-{{ $profile->id }}"><span class="material-icons">fact_check</span> {{ $profile->user->name }} • FAM {{ $profile->fam_class }}</h3>
    <button type="button" class="modal-close" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
  </div>

  <div class="modal-body">
    @if($profile->certificate_path)
      <p class="small">
        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" style="color: #2e6417; font-weight: 600;">Open certificate in a new tab</a>
      </p>
      @unless($isPdf)
        <img src="{{ $fileUrl }}" alt="Certificate of {{ $profile->user->name }}" loading="lazy"
             style="max-width: 100%; max-height: 420px; object-fit: contain; border: 1px solid #e5e7eb; border-radius: 12px; background: #f9fafb;">
      @endunless
    @else
      <p class="empty">No certificate file.</p>
    @endif

    <p class="small muted">Name on the profile: <strong>{{ $profile->user->name }}</strong> • Class claimed: <strong>{{ $profile->fam_class }}</strong> • {{ $profile->coverageLabel() }}</p>

    @if(! $profile->isVerified() && $profile->certificate_path)
      <form method="POST" action="{{ route('admin.verifications.approve', $profile) }}">
        @csrf @method('PATCH')
        <button type="submit" class="rf-pill"><span class="material-icons">verified</span> Approve: Verified Official</button>
      </form>
    @endif

    @if($profile->isPending() || $profile->isVerified())
      <form method="POST" action="{{ route($profile->isVerified() ? 'admin.verifications.revoke' : 'admin.verifications.reject', $profile) }}"
            style="display: flex; flex-direction: column; gap: 8px; border-top: 1px solid #f3f4f6; padding-top: 14px;">
        @csrf @method('PATCH')
        <label for="reason-{{ $profile->id }}" style="font-size: 13.5px; font-weight: 600;">
          {{ $profile->isVerified() ? 'Revoke the badge' : 'Reject' }}: reason shown to the referee
        </label>
        <textarea name="reason" id="reason-{{ $profile->id }}" class="input" maxlength="255" rows="2" required
                  placeholder="e.g. The name on the certificate does not match, or the class is different."></textarea>
        <div>
          <button type="submit" class="rf-pill danger">{{ $profile->isVerified() ? 'Revoke Verified badge' : 'Reject certificate' }}</button>
        </div>
      </form>
    @endif
  </div>
</dialog>
