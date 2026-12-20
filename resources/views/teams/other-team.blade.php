@extends('layouts.app')

@section('title', $team->name . ' - XI')

@push('styles')
  @include('profiles.partials.styles')
  <style>
    .pf-avatar.team { border-radius: 28px; background: #468329; }
    .pf-avatar.team.has-crest { background: #ffffff; }
    .pf-avatar.team.has-crest img { object-fit: contain; padding: 10px; box-sizing: border-box; }
    .pf-proposal { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
    .pf-proposal .when { flex: 1 1 260px; }
    .pf-proposal .when strong { display: block; font-size: 15px; color: #111827; }
    .pf-proposal .when span { display: block; font-size: 13.5px; color: #4b5563; margin-top: 2px; }
    .pf-proposal .btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .pf-next { padding: 6px 20px 20px; }
    .pf-next .vs { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 14.5px; color: #111827; margin-top: 8px; }
    .pf-next .vs small { font-weight: 500; color: #6b7280; }
    .pf-next .info { font-size: 13px; color: #4b5563; margin-top: 10px; display: flex; flex-direction: column; gap: 4px; }
    .pf-next .info span { display: flex; align-items: center; gap: 6px; }
    .pf-next .info .material-icons { font-size: 16px; color: #2e6417; }
    .pf-fixture-date { font-size: 13px; color: #4b5563; margin-top: 12px; display: flex; align-items: center; gap: 6px; }
    .pf-fixture-date .material-icons { font-size: 16px; color: #2e6417; }
  </style>
@endpush

@php
  $squadCount = $approvedPlayers->count();
  $played = (int) $team->wins + (int) $team->draws + (int) $team->losses;
  $profileLink = route('teams.show', $team);
  $headline = collect([
      $team->kit_colors ? $team->kit_colors . ' kit' : null,
      $team->home_venue ? 'Home ground: ' . $team->home_venue : null,
  ])->filter()->join(' · ') ?: 'Amateur football team';
  $leagueNote = function ($fixture) use ($team) {
      if (! $fixture->league) {
          return 'Verified by both teams';
      }
      return $fixture->round_label ?: 'League match';
  };
  $openPropose = $canPropose && ! $pendingProposal && ($errors->has('match_date') || $errors->has('venue'));
@endphp

@section('content')
<div class="pf-page">
  <div style="margin-bottom: 16px;">
    @include('partials.back-button', ['href' => route('teams.index'), 'label' => 'Back to Teams'])
  </div>

  @if(session('success'))
    <div class="pf-alert success" role="status">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="pf-alert error" role="alert">{{ session('error') }}</div>
  @endif
  @if($errors->any() && ! $openPropose)
    <div class="pf-alert error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <div class="pf-layout">
    <div class="pf-main">

      {{-- ================= Header card ================= --}}
      <section class="pf-card" aria-label="Team profile">
        <div class="pf-cover {{ $team->cover_photo ? '' : 'pitch' }}">
          @if($team->cover_photo)
            <img src="{{ $team->coverUrl() }}" alt="" onerror="this.remove()">
          @endif
          @if($isManager)
            <a href="{{ route('teams.my') }}#team-settings" class="pf-icon-btn on-cover" aria-label="Change cover photo">
              <span class="material-icons">photo_camera</span>
            </a>
          @endif
        </div>

        <div class="pf-head">
          <div class="pf-avatar team {{ $team->crest ? 'has-crest' : '' }}" aria-hidden="true">
            {{ $team->initials() }}
            @if($team->crest)
              <img src="{{ $team->crestUrl() }}" alt="" onerror="this.parentElement.classList.remove('has-crest'); this.remove()">
            @endif
          </div>
          @if($isManager)
            <a href="{{ route('teams.my') }}#team-settings" class="pf-icon-btn" aria-label="Edit team">
              <span class="material-icons">edit</span>
            </a>
          @endif

          <div class="pf-row">
            <div class="pf-namebox">
              <h1>{{ $team->name }}</h1>
              <p class="pf-headline">{{ $headline }}</p>
              <p class="pf-meta">
                {{ $team->district }}, {{ $team->state }}
                · <button type="button" class="pf-link" data-open-modal="team-contact">Contact info</button>
              </p>
              <p class="pf-statline">
                {{ $squadCount }} {{ \Illuminate\Support\Str::plural('player', $squadCount) }}
                · {{ $played }} verified {{ \Illuminate\Support\Str::plural('match', $played) }}
                @if($team->open_for_friendlies)
                  <span class="pf-tag">Open for friendlies</span>
                @endif
              </p>
            </div>

            <div class="pf-affils">
              @if($team->manager)
                <a href="{{ $team->manager->profileUrl() }}" class="pf-affil">
                  <span class="pf-affil-logo round" aria-hidden="true">
                    <span style="font-size: 13px; font-weight: 700;">{{ $team->manager->initials() }}</span>
                    @if($team->manager->avatar)<img src="{{ $team->manager->avatarUrl() }}" alt="" onerror="this.remove()">@endif
                  </span>
                  <span><strong>{{ $team->manager->name }}</strong><small>Manager</small></span>
                </a>
              @endif
              @if($currentLeague)
                <a href="{{ route('leagues.show', $currentLeague) }}" class="pf-affil">
                  <span class="pf-affil-logo"><span class="material-icons">emoji_events</span></span>
                  <span><strong>{{ $currentLeague->name }}</strong><small>{{ $currentLeague->pivot->points }} pts · {{ $currentLeague->pivot->played }} played</small></span>
                </a>
              @endif
              <div class="pf-wdl" aria-label="Record: {{ $team->wins }} wins, {{ $team->draws }} draws, {{ $team->losses }} losses">
                <div style="background: #b8f763;">{{ $team->wins }}<br><small>W</small></div>
                <div style="background: #d5dce2;">{{ $team->draws }}<br><small>D</small></div>
                <div style="background: #ffb3b3;">{{ $team->losses }}<br><small>L</small></div>
              </div>
            </div>
          </div>

          <div class="pf-actions">
            @if($isManager)
              <a href="{{ route('teams.my') }}#team-settings" class="pf-btn primary"><span class="material-icons">edit</span> Edit team</a>
              <a href="{{ route('teams.my') }}" class="pf-btn"><span class="material-icons">groups</span> Manage squad</a>
              <button type="button" class="pf-btn muted" data-copy-link="{{ $profileLink }}"><span class="material-icons">link</span> <span class="label">Copy link</span></button>
            @else
              @if($whatsappLink)
                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="pf-btn primary"><span class="material-icons">chat</span> Chat on WhatsApp</a>
              @elseif($telegramLink)
                <a href="{{ $telegramLink }}" target="_blank" rel="noopener" class="pf-btn primary"><span class="material-icons">send</span> Chat on Telegram</a>
              @endif
              @if($canPropose && ! $pendingProposal)
                <button type="button" class="pf-btn" data-open-modal="propose-friendly"><span class="material-icons">sports_soccer</span> Propose friendly</button>
              @endif
              @if($membership === 'approved')
                <span class="pf-btn muted" style="cursor: default;"><span class="material-icons">check</span> In this squad</span>
              @elseif($membership === 'pending')
                <span class="pf-btn muted" style="cursor: default;"><span class="material-icons">schedule</span> Join request sent</span>
              @elseif(! $myTeam || $myTeam->id !== $team->id)
                <form method="POST" action="{{ route('teams.join', $team) }}">
                  @csrf
                  <button type="submit" class="pf-btn muted"><span class="material-icons">person_add</span> Request to join</button>
                </form>
              @endif
            @endif
          </div>

          @if($isManager)
            @if(blank($team->whatsapp_number))
              <div class="pf-hint">
                <span class="material-icons">chat</span>
                <span class="text">Add a WhatsApp number so other managers can arrange friendlies with you.</span>
                <a href="{{ route('teams.my') }}#team-settings" class="pf-link">Add number</a>
              </div>
            @elseif(! $team->whatsapp_visible)
              <div class="pf-hint">
                <span class="material-icons">visibility_off</span>
                <span class="text">The team WhatsApp button is <strong>hidden</strong>. Only you can see it.</span>
                <a href="{{ route('teams.my') }}#team-settings" class="pf-link">Show on profile</a>
              </div>
            @else
              <div class="pf-hint green">
                <span class="material-icons">visibility</span>
                <span class="text">The team WhatsApp button is <strong>visible</strong> to signed-in XI members.</span>
                <a href="{{ route('teams.my') }}#team-settings" class="pf-link">Change</a>
              </div>
            @endif
          @endif
        </div>
      </section>

      {{-- ================= Friendly proposal waiting ================= --}}
      @if($canPropose && $pendingProposal)
        <section class="pf-card pf-section" aria-live="polite">
          @if($pendingProposal->home_team_id === $myTeam->id)
            <h2>Fixture Proposal Sent</h2>
            <div class="pf-proposal" style="margin-top: 12px;">
              <div class="when">
                <strong>{{ $pendingProposal->match_date->format('D, d M Y · g:i A') }}</strong>
                <span>{{ $pendingProposal->venue }} · waiting for {{ $team->name }} to accept</span>
              </div>
              <form method="POST" action="{{ route('friendlies.cancel', $pendingProposal) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="pf-btn danger sm">Cancel Proposal</button>
              </form>
            </div>
          @else
            <h2>{{ $team->name }} Wants to Play You</h2>
            <div class="pf-proposal" style="margin-top: 12px;">
              <div class="when">
                <strong>{{ $pendingProposal->match_date->format('D, d M Y · g:i A') }}</strong>
                <span>{{ $pendingProposal->venue }}</span>
              </div>
              <div class="btns">
                @unless($pendingProposal->match_date->isPast())
                  <form method="POST" action="{{ route('friendlies.accept', $pendingProposal) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="pf-btn primary sm">Accept</button>
                  </form>
                @endunless
                <form method="POST" action="{{ route('friendlies.decline', $pendingProposal) }}">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="pf-btn danger sm">Decline</button>
                </form>
              </div>
            </div>
          @endif
        </section>
      @endif

      {{-- ================= About ================= --}}
      @if($team->about || $team->preferred_days || $isManager)
        <section class="pf-card pf-section">
          <div class="pf-section-head">
            <h2>About</h2>
            @if($isManager)
              <a href="{{ route('teams.my') }}#team-settings" class="pf-icon-btn" aria-label="Edit about"><span class="material-icons">edit</span></a>
            @endif
          </div>
          @if($team->about)
            <p class="pf-body" style="white-space: pre-line;">{{ $team->about }}</p>
          @elseif($isManager)
            <p class="pf-empty">Tell other teams who you are, where you play and what level you play at.</p>
          @endif
          @if($team->preferred_days)
            <p class="pf-sub" style="margin-top: 10px; display: flex; align-items: center; gap: 6px;"><span class="material-icons" style="font-size: 18px; color: #2e6417;">event</span> Usually plays: {{ $team->preferred_days }}</p>
          @endif
        </section>
      @endif

      {{-- ================= Squad ================= --}}
      <section class="pf-card">
        <div class="pf-section" style="padding-bottom: 0;">
          <div class="pf-section-head">
            <h2>Squad <span class="pf-tag gray">{{ $squadCount }}</span></h2>
            @if($isManager)
              <a href="{{ route('teams.my') }}" class="pf-icon-btn" aria-label="Manage squad"><span class="material-icons">edit</span></a>
            @endif
          </div>
        </div>
        @if($approvedPlayers->isNotEmpty())
          <div class="pf-squad">
            @foreach($approvedPlayers as $player)
              @php
                $name = $player->user?->name ?? $player->full_name;
                $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
                $role = trim(($positions[$player->pivot->position ?? $player->preferred_position] ?? 'Player') . ($player->pivot->jersey_number ? ' · #' . $player->pivot->jersey_number : ''));
              @endphp
              @if($player->user)
                <a href="{{ $player->user->profileUrl() }}" class="pf-squad-item">
                  <span class="pf-mini">{{ $initials }}@if($player->user->avatar)<img src="{{ $player->user->avatarUrl() }}" alt="" onerror="this.remove()">@endif</span>
                  <strong>{{ $name }}</strong>
                  <small>{{ $role }}</small>
                  @if($player->pivot->role === 'captain')<span class="pf-captain">Captain</span>@endif
                </a>
              @else
                <div class="pf-squad-item">
                  <span class="pf-mini" style="background: #6b7280;">{{ $initials }}</span>
                  <strong>{{ $name }}</strong>
                  <small>{{ $role }}</small>
                  @if($player->pivot->role === 'captain')<span class="pf-captain">Captain</span>@endif
                </div>
              @endif
            @endforeach
          </div>
        @else
          <p class="pf-empty" style="padding: 10px 24px 22px;">No players listed yet.</p>
        @endif
      </section>

      {{-- ================= Activity ================= --}}
      <section class="pf-card" data-tabgroup>
        <div class="pf-section" style="padding-bottom: 0;">
          <h2>Activity</h2>
          <p class="pf-sub">Verified results and upcoming matches</p>
          <div class="pf-chips" role="tablist" aria-label="Activity">
            <button type="button" class="pf-chip" role="tab" data-tab="results" aria-selected="true">Results</button>
            <button type="button" class="pf-chip" role="tab" data-tab="fixtures" aria-selected="false">Fixtures</button>
            <button type="button" class="pf-chip" role="tab" data-tab="leagues" aria-selected="false">Leagues</button>
          </div>
        </div>

        <div data-panel="results" role="tabpanel">
          @if($pastMatches->isNotEmpty())
            <div class="pf-cards">
              @foreach($pastMatches as $fixture)
                @include('profiles.partials.match-card', ['fixture' => $fixture, 'teamId' => $team->id, 'note' => $leagueNote($fixture)])
              @endforeach
            </div>
          @else
            <p class="pf-empty" style="padding: 4px 24px 22px;">No verified matches played yet.</p>
          @endif
        </div>

        <div data-panel="fixtures" role="tabpanel" hidden>
          @if($upcoming->isNotEmpty())
            <div class="pf-cards">
              @foreach($upcoming as $fixture)
                <div class="pf-match">
                  <div class="pf-match-top">
                    <b>{{ $fixture->league?->name ?? 'Friendly' }}</b>
                    <span>{{ $fixture->round_label }}</span>
                  </div>
                  <div class="pf-match-line"><span>{{ $fixture->homeTeam->name }}</span></div>
                  <div class="pf-match-line"><span>{{ $fixture->awayTeam->name }}</span></div>
                  <p class="pf-fixture-date"><span class="material-icons">event</span> {{ $fixture->match_date->format('D j M · g:i A') }}</p>
                  @if($fixture->venue)
                    <p class="pf-fixture-date" style="margin-top: 4px;"><span class="material-icons">place</span> {{ $fixture->venue }}</p>
                  @endif
                </div>
              @endforeach
            </div>
          @else
            <p class="pf-empty" style="padding: 4px 24px 22px;">No upcoming matches.</p>
          @endif
        </div>

        <div data-panel="leagues" role="tabpanel" hidden>
          @forelse($leagues as $league)
            <a href="{{ route('leagues.show', $league) }}" class="pf-person">
              <span class="pf-mini" style="border-radius: 10px;"><span class="material-icons" style="font-size: 20px;">emoji_events</span></span>
              <span class="who">
                <strong>{{ $league->name }}</strong>
                <small>{{ ucfirst($league->status) }} · {{ $league->pivot->played }} played · {{ $league->pivot->points }} pts</small>
              </span>
              <span class="pf-view">View</span>
            </a>
          @empty
            <p class="pf-empty" style="padding: 4px 24px 22px;">Not in a league yet.</p>
          @endforelse
          <div style="height: 8px;"></div>
        </div>
      </section>
    </div>

    {{-- ================= Right column ================= --}}
    <aside class="pf-aside">
      <section class="pf-card">
        <div class="pf-side-head">
          <h2>Next fixture</h2>
        </div>
        @if($nextFixture)
          @php $opponent = $nextFixture->home_team_id === $team->id ? $nextFixture->awayTeam : $nextFixture->homeTeam; @endphp
          <div class="pf-next">
            <p class="pf-sub" style="margin: 0;">{{ $nextFixture->league?->name ?? 'Friendly' }}{{ $nextFixture->round_label ? ' · ' . $nextFixture->round_label : '' }}</p>
            <div class="vs">
              <small>vs</small>
              @if($opponent)
                <a href="{{ route('teams.show', $opponent) }}" style="color: inherit; text-decoration: none;">{{ $opponent->name }}</a>
              @endif
              <small>({{ $nextFixture->home_team_id === $team->id ? 'home' : 'away' }})</small>
            </div>
            <div class="info">
              <span><span class="material-icons">event</span> {{ $nextFixture->match_date->format('D j M Y · g:i A') }}</span>
              @if($nextFixture->venue)
                <span><span class="material-icons">place</span> {{ $nextFixture->venue }}</span>
              @endif
            </div>
          </div>
        @else
          <p class="pf-empty" style="padding: 6px 20px 20px;">No match scheduled.</p>
        @endif
      </section>

      @if($teamsNear->isNotEmpty())
        <section class="pf-card">
          <div class="pf-side-head">
            <h2>Teams near {{ $isManager ? 'you' : $team->district }}</h2>
            <p>{{ $team->state }}</p>
          </div>
          @foreach($teamsNear as $near)
            <a href="{{ route('teams.show', $near) }}" class="pf-person">
              <span class="pf-mini" style="border-radius: 12px; {{ $near->crest ? 'background: #ffffff; box-shadow: 0 0 0 1px #e5e7eb;' : '' }}">
                {{ $near->crest ? '' : $near->initials() }}
                @if($near->crest)<img src="{{ $near->crestUrl() }}" alt="" style="object-fit: contain;" onerror="this.remove()">@endif
              </span>
              <span class="who">
                <strong>{{ $near->name }}</strong>
                <small>{{ $near->district }}{{ $near->open_for_friendlies ? ' · Open for friendlies' : '' }}</small>
              </span>
              <span class="pf-view">View</span>
            </a>
          @endforeach
          <div style="height: 8px;"></div>
        </section>
      @endif
    </aside>
  </div>
</div>

{{-- ================= Contact info pop-up ================= --}}
<dialog class="pf-modal narrow" id="team-contact" aria-labelledby="team-contact-title">
  <div class="pf-modal-head">
    <h3 id="team-contact-title">Contact {{ $team->name }}</h3>
    <button type="button" class="pf-icon-btn" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
  </div>
  <div class="pf-modal-body" style="gap: 0;">
    <div class="pf-contact-row">
      <span class="material-icons">groups</span>
      <div><small>Team profile</small><a href="{{ $profileLink }}">{{ $profileLink }}</a></div>
    </div>
    @if($team->manager)
      <div class="pf-contact-row">
        <span class="material-icons">person</span>
        <div><small>Manager</small><a href="{{ $team->manager->profileUrl() }}">{{ $team->manager->name }}</a></div>
      </div>
    @endif
    @if($whatsappLink)
      <div class="pf-contact-row">
        <span class="material-icons">chat</span>
        <div><small>WhatsApp{{ $isManager && ! $team->whatsapp_visible ? ' · hidden from visitors' : '' }}</small><a href="{{ $whatsappLink }}" target="_blank" rel="noopener">{{ $team->whatsapp_number }}</a></div>
      </div>
    @endif
    @if($telegramLink)
      <div class="pf-contact-row">
        <span class="material-icons">send</span>
        <div><small>Telegram</small><a href="{{ $telegramLink }}" target="_blank" rel="noopener">{{ '@' . ltrim($team->telegram_handle, '@') }}</a></div>
      </div>
    @endif
    @if($instagramLink)
      <div class="pf-contact-row">
        <span class="material-icons">photo_camera</span>
        <div><small>Instagram</small><a href="{{ $instagramLink }}" target="_blank" rel="noopener">{{ '@' . ltrim($team->instagram_handle, '@') }}</a></div>
      </div>
    @endif
    @if($team->home_venue)
      <div class="pf-contact-row">
        <span class="material-icons">stadium</span>
        <div><small>Home ground</small>{{ $team->home_venue }}</div>
      </div>
    @endif
  </div>
</dialog>

{{-- ================= Propose friendly pop-up ================= --}}
@if($canPropose && ! $pendingProposal)
  <dialog class="pf-modal narrow" id="propose-friendly" aria-labelledby="propose-title" @if($openPropose) data-auto-open @endif>
    <form method="POST" action="{{ route('friendlies.propose') }}" class="pf-modal-form">
      @csrf
      <input type="hidden" name="opponent_team_id" value="{{ $team->id }}">
      <div class="pf-modal-head">
        <h3 id="propose-title">Propose a Friendly</h3>
        <button type="button" class="pf-icon-btn" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
      </div>
      <div class="pf-modal-body" style="gap: 14px;">
        <p class="pf-sub" style="margin: 0;">{{ $myTeam->name }} vs {{ $team->name }}. Their manager accepts it before it goes into Upcoming Fixtures for both teams.</p>
        <label class="pf-field" style="flex: none;">Match date and time
          <input type="datetime-local" name="match_date" class="pf-input" value="{{ old('match_date') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
          @error('match_date') <span class="pf-error">{{ $message }}</span> @enderror
        </label>
        <label class="pf-field" style="flex: none;">Venue / padang
          <input type="text" name="venue" class="pf-input" maxlength="150" value="{{ old('venue', $myTeam->home_venue) }}" placeholder="e.g. Padang Astaka Gombak">
          <span class="pf-help">Leave empty to use {{ $myTeam->district }}, {{ $myTeam->state }}.</span>
          @error('venue') <span class="pf-error">{{ $message }}</span> @enderror
        </label>
      </div>
      <div class="pf-modal-foot">
        <button type="button" class="pf-btn muted" data-close-modal>Cancel</button>
        <button type="submit" class="pf-btn primary">Send Fixture Proposal</button>
      </div>
    </form>
  </dialog>
@endif
@endsection

@push('scripts')
  @include('profiles.partials.scripts')
@endpush
