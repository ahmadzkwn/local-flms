@extends('layouts.app')

@section('title', $team->name . ' - XI')

@push('styles')
@include('teams.partials.modal-styles')
<style>
  /* Match history rows open the result pop-up */
  .history-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 10px 8px;
    margin: 0 -8px;
    width: calc(100% + 16px);
    border: none;
    border-bottom: 1px solid #f3f4f6;
    border-radius: 8px;
    background: none;
    font-family: inherit;
    font-size: 13.5px;
    color: inherit;
    text-align: left;
    cursor: pointer;
    transition: background-color 0.15s;
  }

  .history-row:hover,
  .history-row:focus-visible {
    background: #f0f7ec;
    outline: none;
  }

  .history-row small {
    display: block;
    font-size: 11.5px;
    color: #6b7280;
    margin-top: 2px;
  }

  .history-score {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 700;
    white-space: nowrap;
  }

  .history-score .material-icons {
    font-size: 18px;
    color: #2e6417;
  }

  .other-wrapper {
    max-width: 1080px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .team-banner {
    border: 1px solid #d1d5db;
    border-radius: 16px;
    padding: 24px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
  }

  .banner-left {
    display: flex;
    align-items: center;
    gap: 18px;
  }

  .crest-lg {
    width: 78px;
    height: 78px;
    border-radius: 50%;
    overflow: hidden;
    background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%);
    border: 1px solid #d1d5db;
    flex-shrink: 0;
  }

  .crest-lg img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .social-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
  }

  .social-pill {
    font-size: 12.5px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 9999px;
    text-decoration: none;
    background: #2e6417;
    color: #ffffff;
  }

  .social-pill.outline {
    background: #f0f7ec;
    color: #2e6417;
    border: 1px solid #c6e0b8;
  }

  .wdl-pills {
    display: flex;
    gap: 10px;
  }

  .wdl-box {
    padding: 10px 18px;
    border-radius: 14px;
    text-align: center;
    font-weight: 700;
  }

  .grid-two {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 24px;
  }

  .panel {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 20px;
  }

  .panel h2 {
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 14px;
  }

  .input-field {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13.5px;
    margin-bottom: 12px;
  }

  .btn-primary {
    background: #2e6417;
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
  }

  .btn-row {
    display: flex;
    gap: 10px;
  }

  .btn-row form {
    flex: 1;
  }

  .btn-danger {
    background: #fee2e2;
    color: #991b1b;
  }

  .proposal-box {
    background: #f0f7ec;
    border: 1px solid #c6e0b8;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 14px;
    font-size: 13px;
    color: #111827;
    line-height: 1.6;
  }

  @media (max-width: 820px) {
    .grid-two {
      grid-template-columns: 1fr;
    }
  }
</style>
@endpush

@section('content')
<div class="other-wrapper">

  <div>
    <a href="{{ route('teams.index') }}" style="color: #2e6417; font-size: 13.5px; font-weight: 600; text-decoration: none;">
      ← Back to Teams
    </a>
  </div>

  @if(session('success'))
    <div style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 10px; font-size: 13.5px;">
      {{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 10px; font-size: 13.5px;">
      {{ session('error') }}
    </div>
  @endif

  <!-- Team Header -->
  <div class="team-banner">
    <div class="banner-left">
      <div class="crest-lg">
        @if($team->crest)
          <img src="{{ asset('storage/' . $team->crest) }}" alt="{{ $team->name }}">
        @endif
      </div>
      <div>
        <h1 style="font-size: 22px; font-weight: 700; color: #111827;">{{ $team->name }}</h1>
        <p style="font-size: 13.5px; color: #6b7280;">
          {{ $team->district }}, {{ $team->state }}
          @if($team->kit_colors) • Kit: {{ $team->kit_colors }} @endif
        </p>
        <div class="social-links">
          @if($team->whatsapp_number)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $team->whatsapp_number) }}" target="_blank" class="social-pill">
              Chat on WhatsApp
            </a>
          @endif
          @if($team->telegram_handle)
            <a href="https://t.me/{{ ltrim($team->telegram_handle, '@') }}" target="_blank" class="social-pill">
              Chat on Telegram
            </a>
          @endif
          @if($team->instagram_handle)
            <a href="https://instagram.com/{{ ltrim($team->instagram_handle, '@') }}" target="_blank" class="social-pill outline">
              {{ '@' . ltrim($team->instagram_handle, '@') }}
            </a>
          @endif
        </div>
      </div>
    </div>

    <div class="wdl-pills">
      <div class="wdl-box" style="background: #b8f763;">{{ $team->wins }}<br>W</div>
      <div class="wdl-box" style="background: #d5dce2;">{{ $team->draws }}<br>D</div>
      <div class="wdl-box" style="background: #ffb3b3;">{{ $team->losses }}<br>L</div>
    </div>
  </div>

  <div class="grid-two">
    <!-- Left: Roster & Match History -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      <div class="panel">
        <h2>Squad Roster ({{ $approvedPlayers->count() }})</h2>
        @forelse($approvedPlayers as $player)
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6; font-size: 13.5px;">
            <span><strong>#{{ $player->pivot->jersey_number ?? '-' }}</strong> {{ $player->full_name }}</span>
            <span style="color: #6b7280;">{{ $player->pivot->position ?? $player->preferred_position ?? 'Player' }}</span>
          </div>
        @empty
          <p style="font-size: 13.5px; color: #6b7280;">No players listed yet.</p>
        @endforelse
      </div>

      <div class="panel">
        <h2>Verified Match History</h2>
        @forelse($pastMatches as $match)
          <button type="button" class="history-row" data-open-modal="result-modal-{{ $match->id }}" aria-haspopup="dialog"
                  aria-label="View result and goalscorers: {{ $match->homeTeam->name }} {{ $match->home_score }} - {{ $match->away_score }} {{ $match->awayTeam->name }}">
            <span>
              {{ $match->homeTeam->name }} vs {{ $match->awayTeam->name }}
              <small>{{ $match->match_date->format('d M Y') }} • {{ $match->league?->name ?? 'Friendly' }}</small>
            </span>
            <span class="history-score">{{ $match->home_score }} - {{ $match->away_score }} <span class="material-icons">chevron_right</span></span>
          </button>
          @include('teams.partials.result-modal', ['fixture' => $match])
        @empty
          <p style="font-size: 13.5px; color: #6b7280;">No verified matches played yet.</p>
        @endforelse
      </div>
    </div>

    <!-- Right: Propose Friendly & Join Squad -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      @if($myTeam && $myTeam->id !== $team->id && $myTeam->manager_id === Auth::id())
        <div class="panel">
          @if($pendingProposal && $pendingProposal->proposerTeamId() === $myTeam->id)
            <!-- State A: We already proposed, waiting for them -->
            <h2>Fixture Proposal Sent</h2>
            <div class="proposal-box">
              <strong>{{ $pendingProposal->match_date->format('D, d M Y • g:i A') }}</strong><br>
              {{ $pendingProposal->venue }}
            </div>
            <p style="font-size: 12.5px; color: #6b7280; margin-bottom: 12px;">
              Waiting for {{ $team->name }} to accept. Once accepted, it will appear in Upcoming Fixtures for both teams.
            </p>
            <form method="POST" action="{{ route('friendlies.cancel', $pendingProposal) }}">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn-primary btn-danger">Cancel Proposal</button>
            </form>

          @elseif($pendingProposal)
            <!-- State B: They proposed to us, we can respond here too -->
            <h2>{{ $team->name }} Wants to Play You</h2>
            <div class="proposal-box">
              <strong>{{ $pendingProposal->match_date->format('D, d M Y • g:i A') }}</strong><br>
              {{ $pendingProposal->venue }}
            </div>
            <div class="btn-row">
              <form method="POST" action="{{ route('friendlies.accept', $pendingProposal) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn-primary">Accept</button>
              </form>
              <form method="POST" action="{{ route('friendlies.decline', $pendingProposal) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn-primary btn-danger">Decline</button>
              </form>
            </div>

          @elseif(! $team->open_for_friendlies)
            <!-- State C: Team is not taking friendlies -->
            <h2>Not Taking Friendlies</h2>
            <p style="font-size: 12.5px; color: #6b7280;">
              {{ $team->name }} has turned off friendly match requests for now. You can still contact them on WhatsApp or Telegram.
            </p>

          @else
            <!-- State D: No pending proposal, show the proposal form -->
            <h2>Propose a Friendly</h2>
            <p style="font-size: 12.5px; color: #6b7280; margin-bottom: 12px;">
              Suggest a match date, time and venue. {{ $team->name }}'s manager will need to accept the proposal before it is added to Upcoming Fixtures.
            </p>
            <form method="POST" action="{{ route('friendlies.propose') }}">
              @csrf
              <input type="hidden" name="opponent_team_id" value="{{ $team->id }}">

              <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 5px;">Match Date & Time</label>
              <input type="datetime-local" name="match_date" class="input-field" value="{{ old('match_date') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
              @error('match_date') <p style="font-size: 12px; color: #991b1b; margin: -6px 0 10px;">{{ $message }}</p> @enderror

              <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 5px;">Venue / Padang</label>
              <input type="text" name="venue" class="input-field" value="{{ old('venue') }}" placeholder="e.g. Padang Astaka Gombak">
              @error('venue') <p style="font-size: 12px; color: #991b1b; margin: -6px 0 10px;">{{ $message }}</p> @enderror

              <button type="submit" class="btn-primary">Send Fixture Proposal</button>
            </form>
          @endif
        </div>
      @endif

      @if(!$alreadyMemberOrPending)
        <div class="panel">
          <h2>Join This Squad</h2>
          <p style="font-size: 13px; color: #6b7280; margin-bottom: 14px;">
            Send a request to join {{ $team->name }} using your linked Player card.
          </p>
          <form method="POST" action="{{ route('teams.join', $team) }}">
            @csrf
            <button type="submit" class="btn-primary" style="background: #f0f7ec; color: #2e6417; border: 1px solid #c6e0b8;">
              Request to Join Squad
            </button>
          </form>
        </div>
      @endif
    </div>
  </div>

</div>
@endsection

@push('scripts')
@include('teams.partials.modal-script')
@endpush
