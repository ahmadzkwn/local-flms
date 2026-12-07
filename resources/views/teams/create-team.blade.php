@extends('layouts.app')

@section('title', 'Create Team - XI')

@push('styles')
<style>
  .form-container {
    max-width: 640px;
    margin: 0 auto;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 28px 32px;
    background: #ffffff;
  }

  .form-container h1 {
    font-size: 24px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 6px;
  }

  .form-container p.subtitle {
    font-size: 13.5px;
    color: #6b7280;
    margin-bottom: 22px;
  }

  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
  }

  .form-group {
    margin-bottom: 16px;
  }

  .form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
  }

  .form-group input,
  .form-group select {
    width: 100%;
    padding: 10px 12px;
    font-family: inherit;
    font-size: 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    outline: none;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color: #2e6417;
    box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.15);
  }

  .error-text {
    color: #dc2626;
    font-size: 12px;
    margin-top: 4px;
  }

  .btn-row {
    display: flex;
    gap: 12px;
    margin-top: 10px;
  }

  .btn-save {
    background-color: #2e6417;
    color: #ffffff;
    border: none;
    padding: 11px 22px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-save:hover {
    background-color: #234d11;
  }

  .btn-cancel {
    background-color: #f3f4f6;
    color: #374151;
    padding: 11px 18px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
  }

  @media (max-width: 640px) {
    .form-grid {
      grid-template-columns: 1fr;
      gap: 0;
    }
  }
</style>
@endpush

@section('content')
<div class="form-container">
  <h1>Create Your Team</h1>
  <p class="subtitle">You can manage one team per account. Provide at least a WhatsApp or Telegram contact for match coordination.</p>

  <form method="POST" action="{{ route('teams.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="form-group">
      <label for="name">Team Name *</label>
      <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="e.g. Gombak United FC" required>
      @error('name') <p class="error-text">{{ $message }}</p> @enderror
    </div>

    <div class="form-group">
      <label for="crest">Team Crest / Logo (Optional)</label>
      <input type="file" id="crest" name="crest" accept="image/*">
      @error('crest') <p class="error-text">{{ $message }}</p> @enderror
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="district">District *</label>
        <input type="text" id="district" name="district" value="{{ old('district', Auth::user()->district) }}" placeholder="e.g. Gombak" required>
        @error('district') <p class="error-text">{{ $message }}</p> @enderror
      </div>

      <div class="form-group">
        <label for="state">State *</label>
        <select id="state" name="state" required>
          <option value="">Select State</option>
          @foreach(['Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Putrajaya', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu'] as $stateOption)
            <option value="{{ $stateOption }}" {{ old('state', Auth::user()->state) === $stateOption ? 'selected' : '' }}>
              {{ $stateOption }}
            </option>
          @endforeach
        </select>
        @error('state') <p class="error-text">{{ $message }}</p> @enderror
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="whatsapp_number">WhatsApp Number *</label>
        <input type="text" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', Auth::user()->whatsapp_number) }}" placeholder="e.g. 60123456789">
        @error('whatsapp_number') <p class="error-text">{{ $message }}</p> @enderror
      </div>

      <div class="form-group">
        <label for="telegram_handle">Telegram Username *</label>
        <input type="text" id="telegram_handle" name="telegram_handle" value="{{ old('telegram_handle') }}" placeholder="e.g. gombakunited">
        @error('telegram_handle') <p class="error-text">{{ $message }}</p> @enderror
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="skill_tier">Skill Tier *</label>
        <select id="skill_tier" name="skill_tier" required>
          @foreach(['Casual', 'Intermediate', 'Competitive'] as $tier)
            <option value="{{ $tier }}" {{ old('skill_tier', 'Intermediate') === $tier ? 'selected' : '' }}>{{ $tier }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="kit_colors">Kit Colors</label>
        <input type="text" id="kit_colors" name="kit_colors" value="{{ old('kit_colors') }}" placeholder="e.g. Green / White">
      </div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="instagram_handle">Instagram Handle (Optional)</label>
        <input type="text" id="instagram_handle" name="instagram_handle" value="{{ old('instagram_handle', Auth::user()->instagram_handle) }}" placeholder="e.g. gombakunitedfc">
      </div>

      <div class="form-group">
        <label for="preferred_days">Preferred Playing Schedule</label>
        <input type="text" id="preferred_days" name="preferred_days" value="{{ old('preferred_days') }}" placeholder="e.g. Friday & Saturday Nights">
      </div>
    </div>

    <div class="form-group">
      <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
        <input type="checkbox" name="open_for_friendlies" value="1" checked style="width: auto;">
        Open for friendly matches
      </label>
    </div>

    <div class="btn-row">
      <button type="submit" class="btn-save">Create Team</button>
      <a href="{{ route('teams.index') }}" class="btn-cancel">Cancel</a>
    </div>
  </form>
</div>
@endsection