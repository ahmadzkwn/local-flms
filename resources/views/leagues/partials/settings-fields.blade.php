{{--
  League settings fields, shared by Create League and the admin console.
  $league is null when creating. $locked = fixtures exist (format / slots fixed).
--}}
@php
  $league = $league ?? null;
  $locked = $locked ?? false;
  $minSlots = $minSlots ?? 2;
@endphp

<div class="field">
  <label for="name">League Name *</label>
  <input type="text" id="name" name="name" class="input" value="{{ old('name', $league?->name) }}" maxlength="100" placeholder="e.g. Gombak Futsal League" required>
  @error('name') <p class="error-text">{{ $message }}</p> @enderror
</div>

<div class="field">
  <label for="logo">League Logo (Optional)</label>
  <input type="file" id="logo" name="logo" class="input" accept="image/png,image/jpeg,image/webp">
  <span class="hint">JPG, PNG or WEBP, up to 2 MB.</span>
  @error('logo') <p class="error-text">{{ $message }}</p> @enderror
</div>

<div class="form-grid">
  <div class="field">
    <label for="format">Format *</label>
    @if($locked)
      <input type="hidden" name="format" value="{{ $league->format }}">
      <select id="format" class="input" disabled><option>{{ $league->formatLabel() }}</option></select>
      <span class="hint">Locked: fixtures exist.</span>
    @else
      <select id="format" name="format" class="input" required>
        <option value="round_robin" @selected(old('format', $league?->format ?? 'round_robin') === 'round_robin')>Round-Robin League Table</option>
        <option value="knockout" @selected(old('format', $league?->format) === 'knockout')>Knockout Cup</option>
      </select>
    @endif
    @error('format') <p class="error-text">{{ $message }}</p> @enderror
  </div>

  <div class="field">
    <label for="max_teams">Max Team Slots *</label>
    @if($locked)
      <input type="hidden" name="max_teams" value="{{ $league->max_teams }}">
      <input type="number" id="max_teams" class="input" value="{{ $league->max_teams }}" disabled>
      <span class="hint">Locked: fixtures exist.</span>
    @else
      <input type="number" id="max_teams" name="max_teams" class="input" min="{{ $minSlots }}" max="32" value="{{ old('max_teams', $league?->max_teams ?? 8) }}" required>
      <span class="hint">Between {{ $minSlots }} and 32. Extra teams with a code join the priority queue.</span>
    @endif
    @error('max_teams') <p class="error-text">{{ $message }}</p> @enderror
  </div>
</div>

<div class="field">
  <label for="venue">Main Venue / Padang *</label>
  <input type="text" id="venue" name="venue" class="input" value="{{ old('venue', $league?->venue) }}" maxlength="150" placeholder="e.g. Padang Astaka Gombak" required>
  @error('venue') <p class="error-text">{{ $message }}</p> @enderror
</div>

<div class="form-grid">
  <div class="field">
    <label for="district">District *</label>
    <input type="text" id="district" name="district" class="input" value="{{ old('district', $league?->district ?? Auth::user()->district) }}" maxlength="100" required>
    @error('district') <p class="error-text">{{ $message }}</p> @enderror
  </div>
  <div class="field">
    <label for="state">State *</label>
    <input type="text" id="state" name="state" class="input" value="{{ old('state', $league?->state ?? Auth::user()->state) }}" maxlength="100" required>
    @error('state') <p class="error-text">{{ $message }}</p> @enderror
  </div>
</div>

<div class="form-grid">
  <div class="field">
    <label for="start_date">Planned Start Date</label>
    <input type="date" id="start_date" name="start_date" class="input" value="{{ old('start_date', $league?->start_date?->format('Y-m-d')) }}">
    @error('start_date') <p class="error-text">{{ $message }}</p> @enderror
  </div>
  <div class="field">
    <label for="registration_fee">Registration Fee (RM per team)</label>
    <input type="number" id="registration_fee" name="registration_fee" class="input" min="0" step="1" value="{{ old('registration_fee', $league ? (float) $league->registration_fee : 0) }}">
    <span class="hint">Collected outside XI (cash / bank transfer).</span>
    @error('registration_fee') <p class="error-text">{{ $message }}</p> @enderror
  </div>
</div>

<div class="field">
  <label for="registration_rules">Registration Rules</label>
  <textarea id="registration_rules" name="registration_rules" class="input" maxlength="3000" placeholder="e.g. Max 12 players per squad. Fee due before Matchday 1. Futsal shoes only.">{{ old('registration_rules', $league?->registration_rules) }}</textarea>
  @error('registration_rules') <p class="error-text">{{ $message }}</p> @enderror
</div>

<div class="field">
  <span class="label">Points System (Win - Draw - Loss)</span>
  <div class="form-grid three">
    <input type="number" name="points_win" class="input" min="0" max="10" value="{{ old('points_win', $league?->points_win ?? 3) }}" aria-label="Points for a win">
    <input type="number" name="points_draw" class="input" min="0" max="10" value="{{ old('points_draw', $league?->points_draw ?? 1) }}" aria-label="Points for a draw">
    <input type="number" name="points_loss" class="input" min="0" max="10" value="{{ old('points_loss', $league?->points_loss ?? 0) }}" aria-label="Points for a loss">
  </div>
  <span class="hint">Standard is 3-1-0. Changing it later re-calculates the table instantly.</span>
  @error('points_draw') <p class="error-text">{{ $message }}</p> @enderror
  @error('points_loss') <p class="error-text">{{ $message }}</p> @enderror
</div>

<label class="check" style="margin-bottom: 18px;">
  <input type="hidden" name="is_public" value="0">
  <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $league?->is_public ?? true))>
  <span>
    <strong>Promote publicly</strong><br>
    <span class="meta">Show this league in Browse Leagues so any team can send a join request. Turn off for a private, invite-only league (join code only).</span>
  </span>
</label>
