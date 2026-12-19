{{--
  Edit referee profile pop-up. $profile: RefereeProfile (user loaded via auth()).
  Reopens with errors when a save was rejected.
--}}
<dialog class="xi-modal wide" id="edit-profile-modal" aria-labelledby="edit-profile-title" @if(old('_form') === 'edit-profile') data-reopen @endif>
  <form method="POST" action="{{ route('referees.update') }}" enctype="multipart/form-data" class="modal-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="_form" value="edit-profile">

    <div class="modal-head">
      <h3 id="edit-profile-title"><span class="material-icons">edit</span> Edit referee profile</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
    </div>

    <div class="modal-body">
      @if(old('_form') === 'edit-profile' && session('error'))
        <div class="alert alert-error" style="margin: 0;">{{ session('error') }}</div>
      @endif

      <p class="small muted">Changing your class, or uploading a new certificate, sends your profile for admin approval again.</p>

      @include('referees.partials.profile-fields', [
          'idPrefix' => 'edit_',
          'profile' => $profile,
          'values' => [
              'fam_class' => $profile->fam_class,
              'coverage_state' => $profile->coverage_state,
              'coverage_district' => $profile->coverage_district,
              'match_fee' => $profile->match_fee,
              'whatsapp_number' => auth()->user()->whatsapp_number,
              'telegram_handle' => $profile->telegram_handle,
          ],
      ])
    </div>

    <div class="modal-foot">
      <button type="button" class="rf-pill light" data-close-modal>Cancel</button>
      <button type="submit" class="rf-pill"><span class="material-icons">save</span> Save</button>
    </div>
  </form>
</dialog>
