@extends('layouts.app')

@section('title', 'Manage Squad - ' . $team->name)

@push('styles')
<style>
  .manage-container {
    max-width: 1140px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .card-box {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 22px 24px;
    background: #ffffff;
  }

  .card-box h2 {
    font-size: 18px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  /* Left Squad Roster stretches vertically to match Right Stack */
  .two-col {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 24px;
    align-items: stretch;
  }

  .two-col.single-col {
    grid-template-columns: 1fr;
  }

  .right-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .roster-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
  }

  .roster-table th {
    text-align: left;
    padding: 10px 8px;
    border-bottom: 1px solid #e5e7eb;
    color: #6b7280;
    font-weight: 600;
  }

  .roster-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f3f4f6;
  }

  .code-pill {
    font-family: monospace;
    font-size: 12px;
    background: #f0f7ec;
    color: #2e6417;
    padding: 2px 7px;
    border-radius: 5px;
    font-weight: 700;
  }

  .count-badge {
    font-size: 12px;
    font-weight: 700;
    background: #e6f2df;
    color: #2e6417;
    padding: 2px 10px;
    border-radius: 9999px;
  }

  /* Join Request Items */
  .request-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .request-item {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #fafafa;
  }

  .request-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 4px;
    font-size: 12px;
    color: #4b5563;
  }

  .meta-tag {
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 1px 7px;
    font-weight: 600;
    color: #111827;
  }

  .input-sm {
    width: 100%;
    padding: 9px 11px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    font-family: inherit;
    font-size: 13.5px;
    margin-bottom: 10px;
  }

  .btn-green {
    background: #2e6417;
    color: #ffffff;
    border: none;
    padding: 9px 16px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-green:hover {
    background: #234d11;
  }

  .btn-danger {
    background: #dc2626;
    color: #ffffff;
    border: none;
    padding: 9px 16px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-reject-soft {
    background: #fee2e2;
    color: #991b1b;
    border: none;
    padding: 6px 11px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-reject-soft:hover {
    background: #fecaca;
  }

  .error-text {
    color: #dc2626;
    font-size: 12px;
    margin: -6px 0 10px;
  }

  @media (max-width: 900px) {
    .two-col {
      grid-template-columns: 1fr;
    }
  }
</style>
@endpush

@section('content')
<div class="manage-container">

  <div>
    @include('partials.back-button', ['href' => route('teams.index'), 'label' => 'Back to Teams'])
  </div>

  @if(session('success'))
    <div style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 10px; font-size: 13.5px;">
      {{ session('success') }}
    </div>
  @endif

  <!-- 1. Squad Roster (Left) + Add Player Manually & Join Requests (Right Stack) -->
  <div class="two-col {{ !$isManager ? 'single-col' : '' }}">
    <!-- Left: Elongated Squad Roster -->
    <div class="card-box">
      <h2>
        <span>Squad Roster ({{ $approvedPlayers->count() }})</span>
      </h2>

      <table class="roster-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Player</th>
            <th>Pos</th>
            <th>Link Code</th>
            <th>G / A</th>
            @if($isManager) <th></th> @endif
          </tr>
        </thead>
        <tbody>
          @forelse($approvedPlayers as $player)
            <tr>
              <td>{{ $player->pivot->jersey_number ?? '-' }}</td>
              <td>
                @if($player->user)
                  <a href="{{ $player->user->profileUrl() }}" style="color: inherit;"><strong>{{ $player->user->name }}</strong></a>
                @else
                  <strong>{{ $player->full_name }}</strong>
                @endif
                @if($player->pivot->role === 'captain')
                  <span style="font-size: 11px; color: #2e6417; font-weight: 700;">(C)</span>
                @endif
              </td>
              <td>{{ $player->pivot->position ?? $player->preferred_position ?? '-' }}</td>
              <td>
                @if($player->isLinked())
                  <span style="font-size: 12px; color: #059669; font-weight: 600;">Linked</span>
                @elseif($isManager)
                  <span class="code-pill" title="Share this code so the player can link their XI account from their profile">{{ $player->link_code }}</span>
                @else
                  <span style="font-size: 12px; color: #6b7280;">Not on XI yet</span>
                @endif
              </td>
              <td>{{ $player->pivot->goals }}G / {{ $player->pivot->assists }}A</td>
              @if($isManager)
                <td>
                  <form method="POST" action="{{ route('teams.players.remove', [$team, $player]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-size: 12px;">Remove</button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align: center; color: #6b7280; padding: 24px;">No players in squad yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Right Stack: Add Player Manually + Join Requests -->
    @if($isManager)
      <div class="right-stack">
        <!-- Top Right: Add Player Manually (Unchanged Size) -->
        <div class="card-box">
          <h2>Add Player Manually</h2>
          <p style="font-size: 12.5px; color: #6b7280; margin-bottom: 14px;">
            Add players who haven't registered yet. Share their generated <strong>Link Code</strong> so they can claim their stats later.
          </p>

          <form method="POST" action="{{ route('teams.players.add', $team) }}">
            @csrf
            <input type="text" name="full_name" class="input-sm" placeholder="Player Full Name *" required>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
              <input type="number" name="jersey_number" class="input-sm" placeholder="Jersey #" min="1" max="99">
              <select name="position" class="input-sm">
                <option value="">Position</option>
                <option value="GK">GK - Goalkeeper</option>
                <option value="DEF">DEF - Defender</option>
                <option value="MID">MID - Midfielder</option>
                <option value="FWD">FWD - Forward</option>
              </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
              <select name="dominant_foot" class="input-sm">
                <option value="">Dominant Foot</option>
                <option value="Right">Right</option>
                <option value="Left">Left</option>
                <option value="Both">Both</option>
              </select>
              <input type="number" name="age" class="input-sm" placeholder="Age" min="10" max="70">
            </div>
            <button type="submit" class="btn-green" style="width: 100%;">Add to Squad</button>
          </form>
        </div>

        <!-- Bottom Right: Join Requests -->
        <div class="card-box">
          <h2>
            <span>Join Requests</span>
            @if($pendingPlayers->isNotEmpty())
              <span class="count-badge">{{ $pendingPlayers->count() }}</span>
            @endif
          </h2>

          @if($pendingPlayers->isNotEmpty())
            <div class="request-list">
              @foreach($pendingPlayers as $pending)
                <div class="request-item">
                  <div>
                    <strong style="font-size: 14px; color: #111827;">{{ $pending->full_name }}</strong>
                    <div class="request-meta">
                      <span class="meta-tag">{{ $pending->pivot->position ?? $pending->preferred_position ?? 'No Pos' }}</span>
                      <span class="meta-tag">#{{ $pending->pivot->jersey_number ?? $pending->jersey_number ?? '-' }}</span>
                    </div>
                  </div>

                  <div style="display: flex; gap: 6px; flex-shrink: 0;">
                    <form method="POST" action="{{ route('teams.players.approve', [$team, $pending]) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn-green" style="padding: 6px 11px; font-size: 12px;">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('teams.players.remove', [$team, $pending]) }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn-reject-soft">Reject</button>
                    </form>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <p style="font-size: 13px; color: #6b7280;">No pending join requests right now.</p>
          @endif
        </div>
      </div>
    @endif
  </div>

  <!-- 2. Edit Team Details & Delete Team -->
  @if($isManager)
    <div class="card-box" id="team-settings" style="scroll-margin-top: 90px;">
      <h2>Team Settings</h2>
      <p style="font-size: 12.5px; color: #6b7280; margin: -8px 0 16px;">
        At least one messaging contact (<strong>WhatsApp</strong> or <strong>Telegram</strong>) is required so other managers can arrange matches with you.
      </p>

      <form method="POST" action="{{ route('teams.update', $team) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Team Name *</label>
            <input type="text" name="name" value="{{ old('name', $team->name) }}" class="input-sm" required>
            @error('name') <p class="error-text">{{ $message }}</p> @enderror
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Update Crest</label>
            <input type="file" name="crest" class="input-sm" accept="image/jpeg,image/png,image/webp">
            @error('crest') <p class="error-text">{{ $message }}</p> @enderror
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Cover Photo (wide, up to 4 MB)</label>
            <input type="file" name="cover_photo" class="input-sm" accept="image/jpeg,image/png,image/webp">
            @error('cover_photo') <p class="error-text">{{ $message }}</p> @enderror
            @if($team->cover_photo)
              <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; color: #4b5563; margin-top: -4px;">
                <input type="checkbox" name="remove_cover" value="1"> Remove current cover photo
              </label>
            @endif
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Home Ground</label>
            <input type="text" name="home_venue" value="{{ old('home_venue', $team->home_venue) }}" class="input-sm" maxlength="150" placeholder="e.g. Padang Astaka Gombak">
            @error('home_venue') <p class="error-text">{{ $message }}</p> @enderror
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">District *</label>
            <input type="text" name="district" value="{{ old('district', $team->district) }}" class="input-sm" required>
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">State *</label>
            <input type="text" name="state" value="{{ old('state', $team->state) }}" class="input-sm" required>
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">WhatsApp Number (Mandatory if no Telegram)</label>
            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $team->whatsapp_number) }}" class="input-sm" placeholder="e.g. 60123456789">
            @error('whatsapp_number') <p class="error-text">{{ $message }}</p> @enderror
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Telegram Username (Mandatory if no WhatsApp)</label>
            <input type="text" name="telegram_handle" value="{{ old('telegram_handle', $team->telegram_handle) }}" class="input-sm" placeholder="e.g. gombakunited">
            @error('telegram_handle') <p class="error-text">{{ $message }}</p> @enderror
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Kit Colors</label>
            <input type="text" name="kit_colors" value="{{ old('kit_colors', $team->kit_colors) }}" class="input-sm">
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Instagram Handle (Optional)</label>
            <input type="text" name="instagram_handle" value="{{ old('instagram_handle', $team->instagram_handle) }}" class="input-sm">
          </div>
          <div>
            <label style="font-size: 12.5px; font-weight: 600;">Preferred Playing Days</label>
            <input type="text" name="preferred_days" value="{{ old('preferred_days', $team->preferred_days) }}" class="input-sm" placeholder="e.g. Friday & Saturday Nights">
          </div>
        </div>

        <div>
          <label style="font-size: 12.5px; font-weight: 600;">About the Team (shown on the team profile)</label>
          <textarea name="about" class="input-sm" rows="3" maxlength="500" style="resize: vertical; font-family: inherit;" placeholder="Who you are, where you play, what level you play at">{{ old('about', $team->about) }}</textarea>
          @error('about') <p class="error-text">{{ $message }}</p> @enderror
        </div>

        <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; margin: 6px 0 8px;">
          <input type="checkbox" name="open_for_friendlies" value="1" {{ $team->open_for_friendlies ? 'checked' : '' }}>
          Open for friendly matches
        </label>
        <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; margin: 0 0 16px;">
          <input type="checkbox" name="whatsapp_visible" value="1" {{ old('name') !== null ? (old('whatsapp_visible') ? 'checked' : '') : ($team->whatsapp_visible ? 'checked' : '') }}>
          Show "Chat on WhatsApp" on the team profile
        </label>

        <button type="submit" class="btn-green">Save Changes</button>
      </form>

      <hr style="border: none; border-top: 1px solid #f3f4f6; margin: 20px 0;">

      <form method="POST" action="{{ route('teams.destroy', $team) }}" onsubmit="return confirm('Delete {{ $team->name }} permanently? You will be able to create a new team afterwards.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">Delete Team</button>
      </form>
    </div>
  @endif

</div>
@endsection