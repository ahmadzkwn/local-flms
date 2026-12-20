{{-- "Edit profile" pop-up (owner only). Reopens with the errors when a save fails. --}}
@php
  $retry = old('_form') === 'profile';
  $v = fn (string $key, $default = null) => $retry ? old($key, $default) : $default;
@endphp
<dialog class="pf-modal" id="edit-profile" aria-labelledby="edit-profile-title" @if(($retry && $errors->any()) || request()->boolean('edit')) data-auto-open @endif>
  <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="pf-modal-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="_form" value="profile">

    <div class="pf-modal-head">
      <h3 id="edit-profile-title">Edit profile</h3>
      <button type="button" class="pf-icon-btn" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
    </div>

    <div class="pf-modal-body">
      @if($retry && $errors->any())
        <div class="pf-alert error" style="margin: 0;">Please fix the highlighted fields.</div>
      @endif

      <div class="pf-group">
        <h4>Photos</h4>
        <div class="pf-fields">
          <label class="pf-field">Profile photo
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="pf-input" style="padding: 9px 12px;">
            <span class="pf-help">JPG, PNG or WEBP, up to 2 MB.</span>
            @error('avatar') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
          <label class="pf-field">Cover photo
            <input type="file" name="cover_photo" accept="image/jpeg,image/png,image/webp" class="pf-input" style="padding: 9px 12px;">
            <span class="pf-help">Wide photos work best. Up to 4 MB.</span>
            @error('cover_photo') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
        </div>
        @if($user->avatar || $user->cover_photo)
          <div class="pf-file-row">
            @if($user->avatar)
              <label class="pf-help" style="display: flex; gap: 6px; align-items: center;"><input type="checkbox" name="remove_avatar" value="1"> Remove current profile photo</label>
            @endif
            @if($user->cover_photo)
              <label class="pf-help" style="display: flex; gap: 6px; align-items: center;"><input type="checkbox" name="remove_cover" value="1"> Remove current cover photo</label>
            @endif
          </div>
        @endif
      </div>

      <div class="pf-group">
        <h4>Basic info</h4>
        <div class="pf-fields">
          <label class="pf-field">Full name
            <input type="text" name="name" class="pf-input" maxlength="255" required value="{{ $v('name', $user->name) }}">
            @error('name') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
          <label class="pf-field">Username
            <span class="pf-prefix"><span>@</span><input type="text" name="username" class="pf-input" maxlength="50" required value="{{ $v('username', $user->username) }}"></span>
            <span class="pf-help">Your profile link: /u/username</span>
            @error('username') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
        </div>
        <label class="pf-field">Bio
          <textarea name="bio" class="pf-input" rows="3" maxlength="200" placeholder="Where you play, your position, when you are free for a match">{{ $v('bio', $user->bio) }}</textarea>
          <span class="pf-help">Up to 200 characters.</span>
          @error('bio') <span class="pf-error">{{ $message }}</span> @enderror
        </label>
        <div class="pf-fields">
          <label class="pf-field">District
            <input type="text" name="district" class="pf-input" maxlength="100" value="{{ $v('district', $user->district) }}" placeholder="e.g. Gombak">
            @error('district') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
          <label class="pf-field">State
            <select name="state" class="pf-input">
              <option value="">Not set</option>
              @foreach($states as $state)
                <option value="{{ $state }}" @selected($v('state', $user->state) === $state)>{{ $state }}</option>
              @endforeach
            </select>
            @error('state') <span class="pf-error">{{ $message }}</span> @enderror
          </label>
        </div>
      </div>

      <div class="pf-group">
        <h4>Contact</h4>
        <label class="pf-field">WhatsApp number
          <input type="tel" name="whatsapp_number" class="pf-input" maxlength="25" value="{{ $v('whatsapp_number', $user->whatsapp_number) }}" placeholder="012-345 6789">
          @error('whatsapp_number') <span class="pf-error">{{ $message }}</span> @enderror
        </label>
        <label class="pf-switch-row">
          <span class="txt">
            <strong>Show WhatsApp button on my profile</strong>
            <span>When off, only you can see your number. Referees you book with still get it with the booking.</span>
          </span>
          <span class="pf-switch">
            <input type="checkbox" name="whatsapp_visible" value="1" @checked($retry ? old('whatsapp_visible') : $user->whatsapp_visible)>
            <span></span>
          </span>
        </label>
        <label class="pf-field">Instagram (optional)
          <span class="pf-prefix"><span>@</span><input type="text" name="instagram_handle" class="pf-input" maxlength="60" value="{{ ltrim((string) $v('instagram_handle', $user->instagram_handle), '@') }}"></span>
          @error('instagram_handle') <span class="pf-error">{{ $message }}</span> @enderror
        </label>
      </div>

      @if($player)
        <div class="pf-group">
          <h4>Player card</h4>
          <div class="pf-fields">
            <label class="pf-field" style="flex-basis: 180px;">Preferred position
              <select name="position" class="pf-input">
                <option value="">Not set</option>
                @foreach($positions as $code => $label)
                  <option value="{{ $code }}" @selected($v('position', $player->preferred_position) === $code)>{{ $label }} ({{ $code }})</option>
                @endforeach
              </select>
            </label>
            <div class="pf-field" style="flex-basis: 220px;" role="group" aria-label="Dominant foot">Dominant foot
              <div class="pf-seg">
                @foreach(['Right', 'Left', 'Both'] as $foot)
                  <label><input type="radio" name="dominant_foot" value="{{ $foot }}" @checked($v('dominant_foot', $player->dominant_foot) === $foot)> {{ $foot }}</label>
                @endforeach
              </div>
            </div>
            <label class="pf-field small">Age
              <input type="number" name="age" class="pf-input" min="10" max="70" value="{{ $v('age', $player->age) }}">
              @error('age') <span class="pf-error">{{ $message }}</span> @enderror
            </label>
          </div>
          <p class="pf-help">Your link code is <strong style="font-family: ui-monospace, monospace; color: #111827;">{{ $player->link_code }}</strong>. Only you can see it.</p>
        </div>
      @endif
    </div>

    <div class="pf-modal-foot">
      <button type="button" class="pf-btn muted" data-close-modal>Cancel</button>
      <button type="submit" class="pf-btn primary">Save changes</button>
    </div>
  </form>
</dialog>
