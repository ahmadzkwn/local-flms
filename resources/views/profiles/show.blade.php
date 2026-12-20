@extends('layouts.app')

@section('title', $user->name . ' - XI')

@push('styles')
  @include('profiles.partials.styles')
@endpush

@php
  $firstName = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;
  $managedIds = $managedTeam ? [$managedTeam->id] : [];
  $resultTeam = fn ($fixture) => $teamIds->first(fn ($id) => $fixture->involves($id));
  $scoredNote = function ($fixture) use ($goalsByFixture, $isOwner, $firstName) {
      $goals = $goalsByFixture[$fixture->id] ?? 0;
      if ($goals > 0) {
          return ($isOwner ? 'You' : $firstName) . ' scored ' . $goals . ' ' . \Illuminate\Support\Str::plural('goal', $goals);
      }
      return $fixture->league ? $fixture->round_label : 'Verified by both teams';
  };
  $profileLink = $user->profileUrl();
@endphp

@section('content')
<div class="pf-page">
  @if(session('success'))
    <div class="pf-alert success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="pf-alert error">{{ session('error') }}</div>
  @endif
  @if($errors->any() && old('_form') !== 'profile')
    <div class="pf-alert error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <div class="pf-layout">
    <div class="pf-main">

      {{-- ================= Header card ================= --}}
      <section class="pf-card" aria-label="Profile">
        <div class="pf-cover {{ $user->cover_photo ? '' : 'pitch' }}">
          @if($user->cover_photo)
            <img src="{{ $user->coverUrl() }}" alt="" onerror="this.remove()">
          @endif
          @if($isOwner)
            <button type="button" class="pf-icon-btn on-cover" data-open-modal="edit-profile" aria-label="Change cover photo">
              <span class="material-icons">photo_camera</span>
            </button>
          @endif
        </div>

        <div class="pf-head">
          <div class="pf-avatar" aria-hidden="true">
            {{ $user->initials() }}
            @if($user->avatar)
              <img src="{{ $user->avatarUrl() }}" alt="" onerror="this.remove()">
            @endif
          </div>
          @if($isOwner)
            <button type="button" class="pf-icon-btn" data-open-modal="edit-profile" aria-label="Edit profile">
              <span class="material-icons">edit</span>
            </button>
          @endif

          <div class="pf-row">
            <div class="pf-namebox">
              <h1>{{ $user->name }}</h1>
              <p class="pf-headline">{{ $headline }}</p>
              <p class="pf-meta">
                {{ '@' . $user->username }}
                @if($showLocation && $user->locationLabel())
                  · {{ $user->locationLabel() }}
                  @if($isOwner && ! $user->show_location) <span class="pf-tag gray">Hidden from others</span> @endif
                @endif
                · <button type="button" class="pf-link" data-open-modal="contact-info">Contact info</button>
              </p>
              <p class="pf-statline">
                {{ $stats['matches'] }} team {{ \Illuminate\Support\Str::plural('match', $stats['matches']) }}
                · {{ $stats['goals'] }} {{ \Illuminate\Support\Str::plural('goal', $stats['goals']) }}
              </p>
            </div>

            @if($managedTeam || $playerTeams->isNotEmpty() || $leagues->isNotEmpty() || $referee)
              <div class="pf-affils">
                @if($managedTeam)
                  @php $asPlayer = $playerTeams->firstWhere('id', $managedTeam->id); @endphp
                  <a href="{{ route('teams.show', $managedTeam) }}" class="pf-affil">
                    @if($managedTeam->crest)<span class="pf-affil-logo crest"><img src="{{ $managedTeam->crestUrl() }}" alt="" onerror="this.remove()"></span>@else<span class="pf-affil-logo initials" aria-hidden="true">{{ $managedTeam->initials() }}</span>@endif
                    <span><strong>{{ $managedTeam->name }}</strong><small>Manager{{ $asPlayer ? ' · ' . trim(($asPlayer->pivot->jersey_number ? '#' . $asPlayer->pivot->jersey_number . ' ' : '') . ($positions[$asPlayer->pivot->position ?? $player?->preferred_position] ?? 'Player')) : '' }}</small></span>
                  </a>
                @endif
                @foreach($playerTeams->whereNotIn('id', $managedIds)->take(2) as $team)
                  <a href="{{ route('teams.show', $team) }}" class="pf-affil">
                    @if($team->crest)<span class="pf-affil-logo crest"><img src="{{ $team->crestUrl() }}" alt="" onerror="this.remove()"></span>@else<span class="pf-affil-logo initials" aria-hidden="true">{{ $team->initials() }}</span>@endif
                    <span><strong>{{ $team->name }}</strong><small>{{ $team->pivot->role === 'captain' ? 'Captain · ' : '' }}{{ trim(($team->pivot->jersey_number ? '#' . $team->pivot->jersey_number . ' ' : '') . ($positions[$team->pivot->position ?? $player?->preferred_position] ?? 'Player')) }}</small></span>
                  </a>
                @endforeach
                @foreach($leagues->take(2) as $league)
                  <a href="{{ route('leagues.show', $league) }}" class="pf-affil">
                    <span class="pf-affil-logo"><span class="material-icons">emoji_events</span></span>
                    <span><strong>{{ $league->name }}</strong><small>League admin</small></span>
                  </a>
                @endforeach
                @if($referee)
                  <a href="{{ route('referees.show', $referee) }}" class="pf-affil">
                    <span class="pf-affil-logo"><span class="material-icons">sports</span></span>
                    <span><strong>Referee</strong><small>{{ $referee->fam_class }}{{ $referee->isVerified() ? ' · Verified' : '' }}</small></span>
                  </a>
                @endif
              </div>
            @endif
          </div>

          <div class="pf-actions">
            @if($isOwner)
              <button type="button" class="pf-btn primary" data-open-modal="edit-profile"><span class="material-icons">edit</span> Edit profile</button>
              <button type="button" class="pf-btn" data-copy-link="{{ $profileLink }}"><span class="material-icons">link</span> <span class="label">Copy profile link</span></button>
              <a href="{{ route('settings.index') }}" class="pf-btn muted"><span class="material-icons">settings</span> Settings</a>
            @else
              @if($whatsappLink)
                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="pf-btn primary"><span class="material-icons">chat</span> Chat on WhatsApp</a>
              @endif
              <button type="button" class="pf-btn {{ $whatsappLink ? 'muted' : '' }}" data-copy-link="{{ $profileLink }}"><span class="material-icons">link</span> <span class="label">Copy profile link</span></button>
            @endif
          </div>

          @if($isOwner)
            @if(blank($user->whatsapp_number))
              <div class="pf-hint">
                <span class="material-icons">chat</span>
                <span class="text">Add your WhatsApp number so managers and teammates can reach you. It stays hidden until you switch it on.</span>
                <button type="button" class="pf-link" data-open-modal="edit-profile">Add number</button>
              </div>
            @elseif(! $user->whatsapp_visible)
              <div class="pf-hint">
                <span class="material-icons">visibility_off</span>
                <span class="text">Your WhatsApp number is <strong>hidden</strong>. Only you can see it, and visitors get no WhatsApp button.</span>
                <button type="button" class="pf-link" data-open-modal="edit-profile">Show on profile</button>
              </div>
            @else
              <div class="pf-hint green">
                <span class="material-icons">visibility</span>
                <span class="text">Your WhatsApp button is <strong>visible</strong> to signed-in XI members.</span>
                <button type="button" class="pf-link" data-open-modal="edit-profile">Change</button>
              </div>
            @endif
          @endif
        </div>
      </section>

      {{-- ================= About ================= --}}
      @if($user->bio || $isOwner)
        <section class="pf-card pf-section">
          <div class="pf-section-head">
            <h2>About</h2>
            @if($isOwner)
              <button type="button" class="pf-icon-btn" data-open-modal="edit-profile" aria-label="Edit about"><span class="material-icons">edit</span></button>
            @endif
          </div>
          @if($user->bio)
            <p class="pf-body">{{ $user->bio }}</p>
          @else
            <p class="pf-empty">Tell people where you play, your position and when you are free for a match.</p>
          @endif
        </section>
      @endif

      {{-- ================= Player card ================= --}}
      @if($player)
        <section class="pf-card pf-section">
          <div class="pf-section-head">
            <h2>Player card <span class="pf-tag">Linked</span></h2>
            @if($isOwner)
              <button type="button" class="pf-icon-btn" data-open-modal="edit-profile" aria-label="Edit player card"><span class="material-icons">edit</span></button>
            @endif
          </div>
          <div class="pf-tiles">
            <div class="pf-tile"><small>Position</small><strong>{{ $positions[$player->preferred_position] ?? 'Not set' }}</strong></div>
            <div class="pf-tile"><small>Dominant foot</small><strong>{{ $player->dominant_foot ?? 'Not set' }}</strong></div>
            <div class="pf-tile"><small>Age</small><strong>{{ $player->age ?? 'Not set' }}</strong></div>
            @if($isOwner)
              <div class="pf-tile private"><small>Link code · only you</small><strong><code>{{ $player->link_code }}</code></strong></div>
            @endif
          </div>
          <h3 class="pf-h3">Record</h3>
          <div class="pf-statboxes">
            <div class="pf-statbox"><strong>{{ $stats['matches'] }}</strong><span>Team matches</span></div>
            <div class="pf-statbox"><strong>{{ $stats['goals'] }}</strong><span>Goals</span></div>
            <div class="pf-statbox"><strong>{{ $stats['teams'] }}</strong><span>{{ \Illuminate\Support\Str::plural('Team', $stats['teams']) }}</span></div>
          </div>
          <p class="pf-sub" style="margin-top: 10px;">Team matches are verified results of the teams {{ $isOwner ? 'you are' : $firstName . ' is' }} in.</p>
        </section>
      @elseif($isOwner)
        <section class="pf-card pf-section">
          <h2>Player card</h2>
          <p class="pf-sub">You need a player card to request to join a squad. Create one, or claim the card a team manager already made for you.</p>
          <div class="pf-fields" style="margin-top: 16px; align-items: flex-end;">
            <form method="POST" action="{{ route('profile.player.create') }}" class="pf-fields" style="flex: 1 1 320px; align-items: flex-end;">
              @csrf
              <label class="pf-field" style="flex: 1 1 150px;">Position
                <select name="position" class="pf-input">
                  <option value="">Not set</option>
                  @foreach($positions as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                  @endforeach
                </select>
              </label>
              <button type="submit" class="pf-btn primary">Create my player card</button>
            </form>
            <form method="POST" action="{{ route('profile.player.link') }}" class="pf-fields" style="flex: 1 1 320px; align-items: flex-end;">
              @csrf
              <label class="pf-field" style="flex: 1 1 150px;">Link code from your manager
                <input type="text" name="link_code" class="pf-input" placeholder="PL-XXXXX" maxlength="20" required style="font-family: ui-monospace, monospace;">
              </label>
              <button type="submit" class="pf-btn">Link card</button>
            </form>
          </div>
        </section>
      @endif

      {{-- ================= Activity ================= --}}
      <section class="pf-card" data-tabgroup>
        <div class="pf-section" style="padding-bottom: 0;">
          <h2>Activity</h2>
          <p class="pf-sub">Verified results only</p>
          <div class="pf-chips" role="tablist" aria-label="Activity">
            <button type="button" class="pf-chip" role="tab" data-tab="matches" aria-selected="true">Matches</button>
            <button type="button" class="pf-chip" role="tab" data-tab="goals" aria-selected="false">Goals</button>
            <button type="button" class="pf-chip" role="tab" data-tab="teams" aria-selected="false">Teams</button>
          </div>
        </div>

        <div data-panel="matches" role="tabpanel">
          @if($matches->isNotEmpty())
            <div class="pf-cards">
              @foreach($matches as $fixture)
                @include('profiles.partials.match-card', ['fixture' => $fixture, 'teamId' => $resultTeam($fixture), 'note' => $scoredNote($fixture)])
              @endforeach
            </div>
          @else
            <p class="pf-empty" style="padding: 4px 24px 22px;">No verified matches yet.</p>
          @endif
        </div>

        <div data-panel="goals" role="tabpanel" hidden>
          @if($goalMatches->isNotEmpty())
            <div class="pf-cards">
              @foreach($goalMatches as $fixture)
                @include('profiles.partials.match-card', ['fixture' => $fixture, 'teamId' => $resultTeam($fixture), 'note' => $scoredNote($fixture)])
              @endforeach
            </div>
          @else
            <p class="pf-empty" style="padding: 4px 24px 22px;">No goals recorded yet.</p>
          @endif
        </div>

        <div data-panel="teams" role="tabpanel" hidden>
          @php $allTeams = $playerTeams->concat($managedTeam && ! $playerTeams->contains('id', $managedTeam->id) ? [$managedTeam] : []); @endphp
          @forelse($allTeams as $team)
            <a href="{{ route('teams.show', $team) }}" class="pf-person">
              <span class="pf-mini" style="border-radius: 12px; {{ $team->crest ? 'background: #ffffff; box-shadow: 0 0 0 1px #e5e7eb;' : '' }}">{{ $team->crest ? '' : $team->initials() }}@if($team->crest)<img src="{{ $team->crestUrl() }}" alt="" style="object-fit: contain;" onerror="this.remove()">@endif</span>
              <span class="who">
                <strong>{{ $team->name }}</strong>
                <small>{{ $team->id === $managedTeam?->id ? 'Manager' : ($team->pivot?->role === 'captain' ? 'Captain' : 'Player') }} · {{ $team->district }}, {{ $team->state }}</small>
              </span>
              <span class="pf-view">View</span>
            </a>
          @empty
            <p class="pf-empty" style="padding: 4px 24px 22px;">Not in a squad yet.</p>
          @endforelse
          <div style="height: 8px;"></div>
        </div>

        @if($primaryTeam)
          <a href="{{ route('teams.show', $primaryTeam) }}" class="pf-foot-link">See {{ $primaryTeam->name }} →</a>
        @endif
      </section>
    </div>

    {{-- ================= Right column ================= --}}
    <aside class="pf-aside">
      @if($primaryTeam && $teammates->isNotEmpty())
        <section class="pf-card">
          <div class="pf-side-head">
            <h2>Teammates</h2>
            <p>{{ $primaryTeam->name }}</p>
          </div>
          @foreach($teammates as $mate)
            @php
              $mateName = $mate->user?->name ?? $mate->full_name;
              $mateRole = trim(($positions[$mate->pivot->position ?? $mate->preferred_position] ?? 'Player') . ($mate->pivot->jersey_number ? ' · #' . $mate->pivot->jersey_number : ''));
              $mateInitials = collect(preg_split('/\s+/', trim($mateName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
            @endphp
            @if($mate->user)
              <a href="{{ $mate->user->profileUrl() }}" class="pf-person">
                <span class="pf-mini">{{ $mateInitials }}@if($mate->user->avatar)<img src="{{ $mate->user->avatarUrl() }}" alt="" onerror="this.remove()">@endif</span>
                <span class="who"><strong>{{ $mateName }}</strong><small>{{ $mateRole }}</small></span>
                <span class="pf-view">View</span>
              </a>
            @else
              <div class="pf-person">
                <span class="pf-mini" style="background: #6b7280;">{{ $mateInitials }}</span>
                <span class="who"><strong>{{ $mateName }}</strong><small>{{ $mateRole }} · not on XI yet</small></span>
              </div>
            @endif
          @endforeach
          <a href="{{ route('teams.show', $primaryTeam) }}" class="pf-foot-link">Show full squad →</a>
        </section>
      @endif

      @if($nearby->isNotEmpty())
        <section class="pf-card">
          <div class="pf-side-head">
            <h2>{{ $isOwner ? 'Players near you' : 'More players nearby' }}</h2>
            <p>{{ $user->district ? $user->district . ', ' : '' }}{{ $user->state }}</p>
          </div>
          @foreach($nearby as $person)
            @php
              $personTeam = $person->player?->teams->first();
              $personPos = $positions[$person->player?->preferred_position] ?? 'Player';
            @endphp
            <a href="{{ $person->profileUrl() }}" class="pf-person">
              <span class="pf-mini">{{ $person->initials() }}@if($person->avatar)<img src="{{ $person->avatarUrl() }}" alt="" onerror="this.remove()">@endif</span>
              <span class="who"><strong>{{ $person->name }}</strong><small>{{ $personPos }} · {{ $personTeam?->name ?? 'No team yet' }}</small></span>
              <span class="pf-view">View</span>
            </a>
          @endforeach
          <div style="height: 8px;"></div>
        </section>
      @endif

      @if($isOwner && ! $primaryTeam)
        <section class="pf-card pf-section">
          <h2>Find a squad</h2>
          <p class="pf-sub">Browse teams near you and send a join request, or create your own team.</p>
          <div class="pf-actions">
            <a href="{{ route('teams.index') }}#browse-teams" class="pf-btn primary sm">Browse teams</a>
            <a href="{{ route('teams.create') }}" class="pf-btn sm">Create team</a>
          </div>
        </section>
      @endif
    </aside>
  </div>
</div>

@include('profiles.partials.contact-modal')
@if($isOwner)
  @include('profiles.partials.edit-modal')
@endif
@endsection

@push('scripts')
  @include('profiles.partials.scripts')
@endpush
