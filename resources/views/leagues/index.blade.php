@extends('layouts.app')

@section('title', 'Leagues - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .browse-toolbar { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
    .browse-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
    .search-line { display: flex; align-items: center; gap: 8px; border-bottom: 1.5px solid #9ca3af; padding: 6px 4px; width: 300px; max-width: 100%; }
    .search-line input { border: none; outline: none; font-family: inherit; font-size: 17px; color: #2e6417; width: 100%; background: transparent; }
    .search-line input::placeholder { color: #2e6417; opacity: 0.85; }
    .search-line button { background: none; border: none; cursor: pointer; color: #111827; display: flex; padding: 0; }
    .search-line .material-icons { font-size: 26px; }
    .select-pill { border: 1px solid #d1d5db; border-radius: 9999px; padding: 7px 14px; font-family: inherit; font-size: 13px; color: #374151; background: #fff; }
    .code-card { display: flex; align-items: center; gap: 8px; border: 1px solid #c6e0b8; background: #f0f7ec; border-radius: 9999px; padding: 5px 5px 5px 16px; }
    .code-card label { font-size: 12.5px; font-weight: 700; color: #2e6417; white-space: nowrap; }
    .code-card input { border: none; background: #fff; border-radius: 9999px; padding: 7px 12px; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 13.5px; letter-spacing: 0.1em; text-transform: uppercase; width: 150px; outline: none; }
    .empty-card { border: 1px dashed #9ca3af; border-radius: 28px; padding: 28px; color: #374151; font-size: 14px; line-height: 1.6; }
    .section-gap { margin-top: 52px; }
    @media (max-width: 640px) {
      .code-card { width: 100%; }
      .code-card input { flex: 1; width: auto; min-width: 0; }
      .search-line { width: 100%; }
    }
  </style>
@endpush

@section('content')
<div class="lg-wrap">

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  {{-- ================= MY LEAGUES ================= --}}
  <h1 class="lg-heading">
    My Leagues
    <a href="{{ route('leagues.create') }}" class="lg-pill">
      <span class="material-icons">add_circle_outline</span>
      Create League
    </a>
  </h1>

  @if($administered->isEmpty() && $joined->isEmpty() && $waiting->isEmpty())
    <div class="empty-card">
      You're not in any league yet. <strong>Create one</strong> to host your own competition,
      <strong>browse</strong> the promoted leagues below, or enter a <strong>join code</strong> from a league admin.
    </div>
  @else
    <div class="lg-grid">
      @foreach($administered as $league)
        <div class="lg-card clickable">
          @include('leagues.partials.crest', ['league' => $league])
          <div class="lg-card-body">
            <h3><a href="{{ route('leagues.manage', $league) }}">{{ $league->name }}</a></h3>
            <div class="badges">
              <span class="badge lime">Admin</span>
              @include('leagues.partials.status-badge', ['league' => $league])
            </div>
            <p class="meta">
              {{ $league->formatLabel() }} • {{ $league->approved_teams_count }}/{{ $league->max_teams }} teams<br>
              {{ $league->district }}, {{ $league->state }}
            </p>
            @if($league->pending_requests_count > 0)
              <div class="card-actions">
                <span class="badge amber">{{ $league->pending_requests_count }} join {{ Str::plural('request', $league->pending_requests_count) }}</span>
              </div>
            @endif
          </div>
        </div>
      @endforeach

      @foreach($joined as $league)
        @php $entry = $league->teams->first(); @endphp
        <div class="lg-card clickable">
          @include('leagues.partials.crest', ['league' => $league])
          <div class="lg-card-body">
            <h3><a href="{{ route('leagues.show', $league) }}">{{ $league->name }}</a></h3>
            <div class="badges">
              <span class="badge green">Joined</span>
              @include('leagues.partials.status-badge', ['league' => $league])
            </div>
            <p class="meta">
              {{ $league->formatLabel() }} • {{ $entry->name }}<br>
              @if($league->isRoundRobin() && $league->status !== 'open')
                {{ $entry->pivot->points }} pts • P{{ $entry->pivot->played }}
              @else
                {{ $league->approved_teams_count }}/{{ $league->max_teams }} teams
              @endif
            </p>
          </div>
        </div>
      @endforeach

      @foreach($waiting as $league)
        @php $entry = $league->teams->first(); @endphp
        <div class="lg-card clickable">
          @include('leagues.partials.crest', ['league' => $league])
          <div class="lg-card-body">
            <h3><a href="{{ route('leagues.show', $league) }}">{{ $league->name }}</a></h3>
            <div class="badges">
              @if($entry->pivot->status === 'waitlisted')
                <span class="badge blue">Priority Queue #{{ $entry->pivot->queue_position }}</span>
              @else
                <span class="badge amber">Request Pending</span>
              @endif
            </div>
            <p class="meta">
              {{ $league->formatLabel() }} • {{ $entry->name }}<br>
              {{ $league->approved_teams_count }}/{{ $league->max_teams }} teams
            </p>
            @if($managedTeam && $entry->id === $managedTeam->id)
              <div class="card-actions">
                <form method="POST" action="{{ route('leagues.withdraw', $league) }}" onsubmit="return confirm('Cancel your team\'s place in this league?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-red">{{ $entry->pivot->status === 'waitlisted' ? 'Leave Queue' : 'Cancel Request' }}</button>
                </form>
              </div>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- ================= BROWSE LEAGUES ================= --}}
  <h2 class="lg-heading section-gap" id="browse">Browse Leagues</h2>

  <div class="browse-toolbar">
    <form method="GET" action="{{ route('leagues.index') }}#browse" class="browse-filters">
      <div class="search-line">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search..." aria-label="Search leagues by name, venue or area">
        <button type="submit" aria-label="Search"><span class="material-icons">search</span></button>
      </div>
      <select name="format" class="select-pill" onchange="this.form.submit()" aria-label="Format">
        <option value="">All formats</option>
        <option value="round_robin" @selected(request('format') === 'round_robin')>Round-Robin League</option>
        <option value="knockout" @selected(request('format') === 'knockout')>Knockout Cup</option>
      </select>
      <label class="check" style="font-size: 13px;">
        <input type="checkbox" name="open_slots" value="1" @checked(request()->boolean('open_slots')) onchange="this.form.submit()">
        Open slots only
      </label>
    </form>

    @if($managedTeam)
      <form method="POST" action="{{ route('leagues.join-code') }}" class="code-card">
        @csrf
        <label for="join_code">Have a join code?</label>
        <input type="text" id="join_code" name="join_code" maxlength="20" placeholder="10-CHAR CODE" value="{{ old('join_code') }}" required autocomplete="off">
        <button type="submit" class="lg-pill" style="padding: 7px 16px;">Join</button>
      </form>
    @endif
  </div>

  @if($browse->isEmpty())
    <div class="empty-card">
      @if(request()->hasAny(['q', 'format', 'open_slots']))
        No promoted leagues match your filters. <a href="{{ route('leagues.index') }}#browse" style="color: #2e6417; font-weight: 600;">Clear filters</a>
      @else
        No promoted leagues yet. Be the first: <a href="{{ route('leagues.create') }}" style="color: #2e6417; font-weight: 600;">create a league</a> and turn on "Promote publicly".
      @endif
    </div>
  @else
    <div class="lg-grid">
      @foreach($browse as $league)
        @php $slotsLeft = $league->slotsLeft(); @endphp
        <div class="lg-card clickable">
          @include('leagues.partials.crest', ['league' => $league])
          <div class="lg-card-body">
            <h3><a href="{{ route('leagues.show', $league) }}">{{ $league->name }}</a></h3>
            <div class="badges">
              @if($league->isOpen())
                <span class="badge {{ $slotsLeft > 0 ? 'green' : 'amber' }}">{{ $slotsLeft > 0 ? $slotsLeft . ' ' . Str::plural('slot', $slotsLeft) . ' left' : 'Full' }}</span>
              @else
                @include('leagues.partials.status-badge', ['league' => $league])
              @endif
            </div>
            <p class="meta">
              {{ $league->formatLabel() }} • {{ $league->approved_teams_count }}/{{ $league->max_teams }} teams<br>
              {{ $league->venue }}, {{ $league->district }}
            </p>
            @if($managedTeam && $league->isOpen())
              <div class="card-actions">
                @if(in_array($league->id, $declinedIds))
                  <span class="badge red">Request declined</span>
                @else
                  <form method="POST" action="{{ route('leagues.request', $league) }}">
                    @csrf
                    <button type="submit" class="btn btn-light">Request to Join</button>
                  </form>
                @endif
              </div>
            @endif
          </div>
        </div>
      @endforeach
    </div>

    @if($browse->hasPages())
      <div class="pagination">
        @if($browse->previousPageUrl())
          <a href="{{ $browse->previousPageUrl() }}#browse" class="lg-pill light">← Previous</a>
        @endif
        @if($browse->nextPageUrl())
          <a href="{{ $browse->nextPageUrl() }}#browse" class="lg-pill light">Next →</a>
        @endif
      </div>
    @endif
  @endif

  @unless($managedTeam)
    <p class="meta" style="margin-top: 22px;">
      To join a league you need a team. <a href="{{ route('teams.create') }}" style="color: #2e6417; font-weight: 600;">Create your team</a> first.
    </p>
  @endunless
</div>
@endsection
