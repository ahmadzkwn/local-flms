@extends('layouts.app')

@section('title', 'Manage ' . $league->name . ' - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .console-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
    .console-head .left { display: flex; align-items: center; gap: 18px; min-width: 0; }
    .console-head h1 { font-size: 26px; font-weight: 700; color: #111827; }
    .head-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .stat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px; }
    .stat { border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; }
    .stat strong { display: block; font-size: 22px; color: #2e6417; }
    .stat span { font-size: 12px; color: #6b7280; }
    .danger { border-color: #fecaca; }
    .danger h2 { color: #991b1b; }
    @media (max-width: 640px) { .stat-row { grid-template-columns: repeat(2, 1fr); } }
  </style>
@endpush

@section('content')
@php
  $slotsLeft = max(0, $league->max_teams - $approved->count());
  $locked = $league->isLocked();
@endphp
<div class="lg-wrap">
  @include('partials.back-button', ['href' => route('leagues.index'), 'label' => 'Back to Leagues'])

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  <div class="console-head">
    <div class="left">
      @include('leagues.partials.crest', ['league' => $league])
      <div style="min-width: 0;">
        <p class="meta" style="font-weight: 600; color: #2e6417;">League Admin Console</p>
        <h1>{{ $league->name }}</h1>
        <div class="badges">
          <span class="badge green">{{ $league->formatLabel() }}</span>
          @include('leagues.partials.status-badge', ['league' => $league])
          <span class="badge gray">{{ $league->is_public ? 'Promoted publicly' : 'Private (code only)' }}</span>
        </div>
      </div>
    </div>
    <div class="head-actions">
      <a href="{{ route('leagues.fixtures.index', $league) }}" class="lg-pill"><span class="material-icons">event</span> Fixtures & Results</a>
      <a href="{{ route('leagues.show', $league) }}" class="lg-pill light"><span class="material-icons">visibility</span> Public Page</a>
    </div>
  </div>

  <div class="stat-row">
    <div class="stat"><strong>{{ $approved->count() }}/{{ $league->max_teams }}</strong><span>Teams approved</span></div>
    <div class="stat"><strong>{{ $pending->count() }}</strong><span>Join requests</span></div>
    <div class="stat"><strong>{{ $waitlisted->count() }}</strong><span>In priority queue</span></div>
    <div class="stat"><strong>{{ $league->completed_fixtures_count }}/{{ $league->fixtures_count }}</strong><span>Matches played</span></div>
  </div>

  @if($locked)
    <div class="alert alert-success" style="background: #eff6ff; color: #1e3a8a; border-color: #bfdbfe;">
      Fixtures exist, so the team list, format and slots are locked. To change them, reset the fixtures on the Fixtures & Results page.
    </div>
  @endif

  <div class="two-col">
    {{-- Left: team management --}}
    <div class="stack">
      <section class="panel">
        <h2><span class="material-icons">how_to_reg</span> Join Requests @if($pending->count()) <span class="count">{{ $pending->count() }}</span> @endif</h2>
        <p class="panel-sub">Check each team's squad, contact and record (open their profile for full match history) before deciding.</p>
        @forelse($pending as $team)
          @include('leagues.partials.team-review', [
            'team' => $team,
            'actions' => [
              ['url' => route('leagues.teams.approve', [$league, $team]), 'method' => 'PATCH', 'class' => 'btn-green', 'label' => 'Approve',
               'disabled' => $locked || $slotsLeft === 0, 'title' => $slotsLeft === 0 ? 'No free slots' : ''],
              ['url' => route('leagues.teams.reject', [$league, $team]), 'method' => 'PATCH', 'class' => 'btn-red', 'label' => 'Reject',
               'confirm' => 'Reject this team\'s request?'],
            ],
          ])
        @empty
          <p class="empty">No pending join requests.</p>
        @endforelse
        @if($pending->count() && $slotsLeft === 0 && ! $locked)
          <p class="meta" style="margin-top: 10px;">All slots are filled. Increase Max Team Slots below to approve more.</p>
        @endif
      </section>

      <section class="panel">
        <h2><span class="material-icons">format_list_numbered</span> Priority Queue @if($waitlisted->count()) <span class="count">{{ $waitlisted->count() }}</span> @endif</h2>
        <p class="panel-sub">Teams that used the join code while the league was full. The top team moves in automatically when a slot opens.</p>
        @forelse($waitlisted as $team)
          @include('leagues.partials.team-review', [
            'team' => $team,
            'position' => $team->pivot->queue_position,
            'actions' => [
              ['url' => route('leagues.teams.approve', [$league, $team]), 'method' => 'PATCH', 'class' => 'btn-green', 'label' => 'Approve',
               'disabled' => $locked || $slotsLeft === 0, 'title' => $slotsLeft === 0 ? 'No free slots' : ''],
              ['url' => route('leagues.teams.reject', [$league, $team]), 'method' => 'PATCH', 'class' => 'btn-red', 'label' => 'Remove',
               'confirm' => 'Remove this team from the priority queue?'],
            ],
          ])
        @empty
          <p class="empty">The priority queue is empty.</p>
        @endforelse
      </section>

      <section class="panel">
        <h2><span class="material-icons">groups</span> Teams in League <span class="count">{{ $approved->count() }}/{{ $league->max_teams }}</span></h2>
        @forelse($approved as $team)
          @include('leagues.partials.team-review', [
            'team' => $team,
            'showSource' => true,
            'actions' => $locked ? [] : [
              ['url' => route('leagues.teams.remove', [$league, $team]), 'method' => 'DELETE', 'class' => 'btn-red', 'label' => 'Remove',
               'confirm' => 'Remove this team from the league? The next team in the priority queue will take the slot.'],
            ],
          ])
        @empty
          <p class="empty">No teams yet. Share your join code or promote the league publicly.</p>
        @endforelse
      </section>

      @if($rejected->isNotEmpty())
        <section class="panel">
          <h2><span class="material-icons">block</span> Declined</h2>
          <p class="meta">{{ $rejected->pluck('name')->join(', ') }}</p>
          <p class="meta" style="margin-top: 6px;">They can still join if you send them the join code.</p>
        </section>
      @endif
    </div>

    {{-- Right: code + settings --}}
    <div class="stack">
      @include('leagues.partials.join-code-panel', ['league' => $league])

      <section class="panel">
        <h2><span class="material-icons">settings</span> League Settings</h2>
        @if($errors->any())
          <div class="alert alert-error">Please fix the highlighted fields.</div>
        @endif
        <form method="POST" action="{{ route('leagues.update', $league) }}" enctype="multipart/form-data">
          @csrf
          @method('PUT')
          @include('leagues.partials.settings-fields', [
            'league' => $league,
            'locked' => $locked,
            'minSlots' => max(2, $approved->count()),
          ])
          <button type="submit" class="btn btn-green btn-block">Save Settings</button>
        </form>
      </section>

      <section class="panel danger">
        <h2><span class="material-icons">delete_forever</span> Delete League</h2>
        <p class="panel-sub">Deletes the league, its fixtures, results and goalscorer records. This cannot be undone.</p>
        <form method="POST" action="{{ route('leagues.destroy', $league) }}" onsubmit="return confirm('Delete this league permanently? All fixtures and results will be lost.');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-red btn-block">Delete League</button>
        </form>
      </section>
    </div>
  </div>
</div>
@endsection
