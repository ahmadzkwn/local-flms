{{--
  Referee profile fields, shared by the registration page and the edit pop-up.
  $values: current values (array); $profile: existing RefereeProfile or null
--}}
@php
  $value = fn ($key) => old($key, $values[$key] ?? '');
  $classValue = $value('fam_class') ?: 'Class 3';
  // "80.00" from the database is shown as "80"; typed values are kept as they are.
  $fee = (string) $value('match_fee');
  $fee = str_contains($fee, '.') ? rtrim(rtrim($fee, '0'), '.') : $fee;
@endphp

<div class="form-grid">
  <div class="field full">
    <label for="{{ $idPrefix }}fam_class">FAM certification class</label>
    <select name="fam_class" id="{{ $idPrefix }}fam_class" class="select" required data-class-select>
      @foreach(array_reverse(\App\Models\RefereeProfile::CLASSES) as $class)
        <option value="{{ $class }}" @selected($classValue === $class)>
          {{ $class === \App\Models\RefereeProfile::UNCERTIFIED ? 'Uncertified (no FAM certificate yet)' : 'FAM ' . $class }}
        </option>
      @endforeach
    </select>
    <span class="help">Managers see certified referees by default. Uncertified referees appear when a manager chooses to include them.</span>
    @error('fam_class') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field full" data-certificate-field>
    <label for="{{ $idPrefix }}certificate">
      Certificate or FAM referee card <span class="muted" style="font-weight: 500;">(optional, for the Verified badge)</span>
    </label>
    <input type="file" name="certificate" id="{{ $idPrefix }}certificate" class="input" accept=".jpg,.jpeg,.png,.pdf">
    <span class="help">
      JPG, PNG or PDF, up to 2 MB. Only you and XI admins can see this file.
      <strong>Please cover your IC number</strong> before uploading.
      @if($profile?->certificate_path)
        <br>Current file: <a href="{{ route('referees.certificate', $profile) }}" target="_blank" rel="noopener" style="color: #2e6417; font-weight: 600;">view certificate</a>.
        Uploading a new one sends it for approval again.
      @endif
    </span>
    @error('certificate') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <label for="{{ $idPrefix }}coverage_state">State you cover</label>
    <select name="coverage_state" id="{{ $idPrefix }}coverage_state" class="select" required>
      <option value="">Choose a state…</option>
      @foreach(\App\Models\RefereeProfile::STATES as $state)
        <option value="{{ $state }}" @selected($value('coverage_state') === $state)>{{ $state }}</option>
      @endforeach
    </select>
    @error('coverage_state') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <label for="{{ $idPrefix }}coverage_district">District</label>
    <input type="text" name="coverage_district" id="{{ $idPrefix }}coverage_district" class="input" maxlength="100" required
           value="{{ $value('coverage_district') }}" placeholder="e.g. Petaling">
    @error('coverage_district') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <label for="{{ $idPrefix }}match_fee">Match fee <span class="muted" style="font-weight: 500;">(optional)</span></label>
    <div class="prefix-input">
      <span>RM</span>
      <input type="number" name="match_fee" id="{{ $idPrefix }}match_fee" class="input" min="0" max="9999" step="1"
             value="{{ $fee }}" placeholder="Negotiable">
    </div>
    <span class="help">Per match. Leave empty to show "Negotiable". Payment is arranged directly, not through XI.</span>
    @error('match_fee') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <label for="{{ $idPrefix }}whatsapp_number">WhatsApp number</label>
    <input type="tel" name="whatsapp_number" id="{{ $idPrefix }}whatsapp_number" class="input" maxlength="25" required
           value="{{ $value('whatsapp_number') }}" placeholder="012-345 6789">
    <span class="help">Only shown to an organiser after you accept their request.</span>
    @error('whatsapp_number') <span class="error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <label for="{{ $idPrefix }}telegram_handle">Telegram username <span class="muted" style="font-weight: 500;">(optional)</span></label>
    <div class="prefix-input">
      <span>@</span>
      <input type="text" name="telegram_handle" id="{{ $idPrefix }}telegram_handle" class="input" maxlength="33"
             value="{{ $value('telegram_handle') }}" placeholder="username">
    </div>
    @error('telegram_handle') <span class="error">{{ $message }}</span> @enderror
  </div>
</div>
