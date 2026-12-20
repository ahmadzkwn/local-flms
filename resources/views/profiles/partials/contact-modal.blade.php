{{-- "Contact info" pop-up on a user profile. Never shows a hidden WhatsApp number to visitors. --}}
@php $instagram = \App\Support\Contact::instagram($user->instagram_handle); @endphp
<dialog class="pf-modal narrow" id="contact-info" aria-labelledby="contact-info-title">
  <div class="pf-modal-head">
    <h3 id="contact-info-title">Contact info</h3>
    <button type="button" class="pf-icon-btn" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
  </div>
  <div class="pf-modal-body" style="gap: 0;">
    <div class="pf-contact-row">
      <span class="material-icons">person</span>
      <div><small>XI profile</small><a href="{{ $user->profileUrl() }}">{{ $user->profileUrl() }}</a></div>
    </div>

    @if($whatsappLink)
      <div class="pf-contact-row">
        <span class="material-icons">chat</span>
        <div>
          <small>WhatsApp{{ $isOwner && ! $user->whatsapp_visible ? ' · hidden from visitors' : '' }}</small>
          <a href="{{ $whatsappLink }}" target="_blank" rel="noopener">{{ $user->whatsapp_number }}</a>
        </div>
      </div>
    @endif

    @if($instagram)
      <div class="pf-contact-row">
        <span class="material-icons">photo_camera</span>
        <div><small>Instagram</small><a href="{{ $instagram }}" target="_blank" rel="noopener">{{ '@' . ltrim($user->instagram_handle, '@') }}</a></div>
      </div>
    @endif

    @if($showLocation && $user->locationLabel())
      <div class="pf-contact-row">
        <span class="material-icons">place</span>
        <div><small>Location</small>{{ $user->locationLabel() }}</div>
      </div>
    @endif

    @if(! $whatsappLink && ! $instagram)
      <p class="pf-empty" style="margin-top: 12px;">{{ $isOwner ? 'Add a WhatsApp number or Instagram in Edit profile.' : $user->name . ' has not shared a WhatsApp number or Instagram.' }}</p>
    @endif
  </div>
</dialog>
