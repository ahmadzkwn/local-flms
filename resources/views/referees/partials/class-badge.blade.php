{{--
  Certification class + verification badges.
  $profile: RefereeProfile; $showStatus: also show pending / rejected (owner + admin views)
--}}
<span class="badges">
  @if($profile->isCertified())
    <span class="badge class {{ in_array($profile->fam_class, ['Class 1', 'National'], true) ? 'top' : '' }}">
      <span class="material-icons">sports</span> FAM {{ $profile->fam_class }}
    </span>
  @else
    <span class="badge uncertified">Uncertified</span>
  @endif

  @if($profile->isVerified())
    <span class="badge verified" title="Certificate checked by an XI admin"><span class="material-icons">verified</span> Verified Official</span>
  @elseif(! empty($showStatus) && $profile->isPending())
    <span class="badge pending"><span class="material-icons">hourglass_top</span> Waiting for approval</span>
  @elseif(! empty($showStatus) && $profile->isRejected())
    <span class="badge rejected"><span class="material-icons">error</span> Certificate rejected</span>
  @endif

  @if(! empty($showStatus) && ! $profile->is_available)
    <span class="badge off">Not accepting requests</span>
  @endif
</span>
