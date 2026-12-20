@extends('layouts.app')

@section('title', 'Home - XI')

@push('styles')
<style>
  .dashboard-container {
    max-width: 1240px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 28px;
  }

  /* 1. Top Header */
  .welcome-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 18px;
    border-bottom: 1px solid #e5e7eb;
  }

  .welcome-title h1 {
    font-size: 28px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 4px;
  }

  .welcome-title p {
    font-size: 14px;
    color: #6b7280;
  }

  .quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: #2e6417;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 600;
    padding: 10px 16px;
    border-radius: 8px;
    text-decoration: none;
    transition: background-color 0.2s;
  }

  .btn-primary:hover {
    background-color: #234d11;
  }

  .btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: #f0f7ec;
    color: #2e6417;
    border: 1px solid #c6e0b8;
    font-size: 13.5px;
    font-weight: 600;
    padding: 9px 15px;
    border-radius: 8px;
    text-decoration: none;
    transition: background-color 0.2s;
  }

  .btn-secondary:hover {
    background-color: #e2f0da;
  }

  .btn-primary .material-icons,
  .btn-secondary .material-icons {
    font-size: 18px;
  }

  /* 2. Top Dual-Panel Grid */
  .top-panels {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 24px;
  }

  .panel-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }

  .panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
  }

  .panel-header h2 {
    font-size: 17px;
    font-weight: 700;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .panel-header h2 .material-icons {
    color: #2e6417;
    font-size: 21px;
  }

  .panel-link {
    font-size: 13px;
    font-weight: 600;
    color: #2e6417;
    text-decoration: none;
  }

  .panel-link:hover {
    text-decoration: underline;
  }

  /* My Team Snapshot */
  .team-overview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f3f4f6;
  }

  .team-identity {
    display: flex;
    align-items: center;
    gap: 14px;
  }

  .team-crest {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    background-color: #2e6417;
    color: #ffffff;
    font-weight: 700;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
  }

  .team-crest img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .team-identity h3 {
    font-size: 18px;
    font-weight: 700;
    color: #111827;
  }

  .team-identity span {
    font-size: 13px;
    color: #6b7280;
  }

  .wdl-badges {
    display: flex;
    gap: 8px;
  }

  .wdl-box {
    text-align: center;
    padding: 6px 12px;
    border-radius: 8px;
    min-width: 52px;
  }

  .wdl-box.win { background: #ecfdf5; color: #065f46; }
  .wdl-box.draw { background: #f3f4f6; color: #374151; }
  .wdl-box.loss { background: #fef2f2; color: #991b1b; }

  .wdl-box strong {
    display: block;
    font-size: 16px;
    font-weight: 700;
  }

  .wdl-box small {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
  }

  .match-countdown-box {
    margin-top: 16px;
    background-color: #f0f7ec;
    border: 1px solid #d4e8c8;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .match-countdown-box.empty {
    background-color: #f9fafb;
    border-color: #e5e7eb;
  }

  .match-info small {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    color: #2e6417;
    margin-bottom: 2px;
  }

  .match-info strong {
    font-size: 14.5px;
    color: #111827;
  }

  .match-info p {
    font-size: 12.5px;
    color: #4b5563;
    margin-top: 2px;
  }

  .countdown-pill {
    background-color: #2e6417;
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 9999px;
    white-space: nowrap;
  }

  .pending-requests {
    margin-top: 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    color: #374151;
    background: #fafafa;
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid #eeeeee;
  }

  .request-badge {
    background: #63b328;
    color: #ffffff;
    font-weight: 700;
    font-size: 12px;
    padding: 2px 9px;
    border-radius: 9999px;
  }

  .empty-state-box {
    text-align: center;
    padding: 24px 16px;
  }

  .empty-state-box .material-icons {
    font-size: 40px;
    color: #9ca3af;
    margin-bottom: 8px;
  }

  .empty-state-box p {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 16px;
  }

  /* Active Leagues Panel */
  .league-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .league-item {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 13px 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    transition: border-color 0.2s, background-color 0.2s;
    color: inherit;
    text-decoration: none;
  }

  .league-item:hover {
    border-color: #63b328;
    background-color: #f7fbf4;
  }

  .league-meta h4 {
    font-size: 14.5px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 3px;
  }

  .league-meta p {
    font-size: 12.5px;
    color: #6b7280;
  }

  .league-standing {
    text-align: right;
    flex-shrink: 0;
  }

  .rank-tag {
    display: inline-block;
    background-color: #e6f2df;
    color: #2e6417;
    font-size: 12.5px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
  }

  .league-standing span {
    display: block;
    font-size: 12px;
    color: #4b5563;
    margin-top: 3px;
  }

  /* 3. Bottom Section: Nearby Discovery */
  .discovery-section {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .discovery-row-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .discovery-row-header h2 {
    font-size: 17px;
    font-weight: 700;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .location-chip {
    font-size: 12px;
    font-weight: 600;
    color: #2e6417;
    background-color: #f0f7ec;
    padding: 3px 10px;
    border-radius: 9999px;
  }

  .horizontal-scroll {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(270px, 1fr);
    gap: 16px;
    overflow-x: auto;
    padding-bottom: 6px;
  }

  .discovery-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;
    transition: transform 0.15s, box-shadow 0.15s;
  }

  .discovery-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
  }

  .discovery-card h3 {
    font-size: 15px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 4px;
  }

  .discovery-card p {
    font-size: 12.5px;
    color: #6b7280;
  }

  .tag-group {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
  }

  .tag {
    font-size: 11.5px;
    font-weight: 500;
    background: #f3f4f6;
    color: #374151;
    padding: 3px 9px;
    border-radius: 6px;
  }

  .tag.green {
    background: #e6f2df;
    color: #2e6417;
    font-weight: 600;
  }

  .card-action-btn {
    width: 100%;
    text-align: center;
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    background-color: #f0f7ec;
    color: #2e6417;
    border: 1px solid #c6e0b8;
    transition: background-color 0.2s, color 0.2s;
  }

  .card-action-btn:hover {
    background-color: #2e6417;
    color: #ffffff;
    border-color: #2e6417;
  }

  .empty-discovery {
    background: #f9fafb;
    border: 1px dashed #d1d5db;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    font-size: 13.5px;
    color: #6b7280;
  }

  @media (max-width: 960px) {
    .top-panels {
      grid-template-columns: 1fr;
    }
  }
</style>
@endpush

@section('content')
<div class="dashboard-container">

  <!-- 1. Top Header -->
  <div class="welcome-header">
    <div class="welcome-title">
      <h1>Welcome back, {{ Auth::user()->name }}</h1>
      <p>Here is what is happening with your squad and local football scene today.</p>
    </div>

    <div class="quick-actions">
      <a href="{{ url('/teams/create') }}" class="btn-primary">
        <span class="material-icons">add_circle</span>
        Create Team
      </a>
      <a href="{{ url('/leagues/create') }}" class="btn-secondary">
        <span class="material-icons">emoji_events</span>
        Host League
      </a>
      <a href="{{ url('/teams') }}" class="btn-secondary">
        <span class="material-icons">sports_soccer</span>
        Find Match
      </a>
    </div>
  </div>

  <!-- 2. Top-Left & Top-Right Panels -->
  <div class="top-panels">

    <!-- Top-Left Panel: My Team Snapshot -->
    <section class="panel-card">
      <div>
        <div class="panel-header">
          <h2><span class="material-icons">shield</span> My Team</h2>
          @if($myTeam)
            <a href="{{ url('/teams') }}" class="panel-link">Manage Squad</a>
          @endif
        </div>

        @if($myTeam)
          @php
            $words = explode(' ', trim($myTeam->name));
            $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));
          @endphp

          <div class="team-overview">
            <div class="team-identity">
              <div class="team-crest">
                @if($myTeam->crest)
                  <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($myTeam->crest) }}" alt="{{ $myTeam->name }}">
                @else
                  {{ $initials }}
                @endif
              </div>
              <div>
                <h3>{{ $myTeam->name }}</h3>
                <span>{{ $myTeam->district }}, {{ $myTeam->state }}</span>
              </div>
            </div>

            <div class="wdl-badges">
              <div class="wdl-box win">
                <strong>{{ $myTeam->wins }}</strong>
                <small>W</small>
              </div>
              <div class="wdl-box draw">
                <strong>{{ $myTeam->draws }}</strong>
                <small>D</small>
              </div>
              <div class="wdl-box loss">
                <strong>{{ $myTeam->losses }}</strong>
                <small>L</small>
              </div>
            </div>
          </div>

          @if($nextMatch)
            @php
              $opponentName = $nextMatch->home_team_id === $myTeam->id
                ? $nextMatch->awayTeam->name
                : $nextMatch->homeTeam->name;
            @endphp
            <div class="match-countdown-box">
              <div class="match-info">
                <small>Next Scheduled Match</small>
                <strong>vs {{ $opponentName }}</strong>
                <p>{{ $nextMatch->match_date->format('D, d M • g:i A') }} • {{ $nextMatch->venue }}</p>
              </div>
              <span class="countdown-pill">{{ $nextMatch->match_date->diffForHumans() }}</span>
            </div>
          @else
            <div class="match-countdown-box empty">
              <div class="match-info">
                <small style="color: #6b7280;">Next Scheduled Match</small>
                <strong>No upcoming matches scheduled</strong>
                <p>Challenge a local team below to arrange your next friendly.</p>
              </div>
            </div>
          @endif
        @else
          <div class="empty-state-box">
            <span class="material-icons">groups</span>
            <p>You have not created or joined a team yet.</p>
            <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
              <a href="{{ url('/teams/create') }}" class="btn-primary">Create a Team</a>
              <a href="{{ url('/teams') }}" class="btn-secondary">Browse Open Teams</a>
            </div>
          </div>
        @endif
      </div>

      @if($myTeam)
        <div class="pending-requests">
          <span>Pending player join requests</span>
          <a href="{{ url('/teams') }}" style="text-decoration: none;">
            <span class="request-badge">{{ $pendingRequestsCount }} Pending</span>
          </a>
        </div>
      @endif
    </section>

    <!-- Top-Right Panel: Active Leagues -->
    <section class="panel-card">
      <div>
        <div class="panel-header">
          <h2><span class="material-icons">leaderboard</span> Active Leagues</h2>
          <a href="{{ route('leagues.index') }}" class="panel-link">View Leagues</a>
        </div>

        <div class="league-list">
          @forelse($activeLeagues as $league)
            <a href="{{ route('leagues.show', $league) }}" class="league-item" aria-label="Open {{ $league->name }}">
              <div class="league-meta">
                <h4>{{ $league->name }}</h4>
                <p>Upcoming: {{ $league->next_fixture_text }}</p>
              </div>
              <div class="league-standing">
                <span class="rank-tag">{{ $league->rank_label }}</span>
                <span>{{ $league->pivot->points }} pts</span>
              </div>
            </a>
          @empty
            <div class="empty-state-box">
              <span class="material-icons">emoji_events</span>
              <p>Your team is not competing in any active leagues yet.</p>
              <a href="{{ url('/leagues') }}" class="btn-secondary">Browse Open Leagues</a>
            </div>
          @endforelse
        </div>
      </div>
    </section>

  </div>

  <!-- 3. Bottom Section: Nearby Discovery -->
  <div class="discovery-section">

    <!-- Row 1: Teams Open for Friendlies -->
    <section>
      <div class="discovery-row-header">
        <h2>
          Teams Open for Friendlies
          <span class="location-chip">{{ $locationLabel }}</span>
        </h2>
        <a href="{{ url('/teams') }}" class="panel-link">See All Teams</a>
      </div>

      @if($friendlyTeams->isNotEmpty())
        <div class="horizontal-scroll">
          @foreach($friendlyTeams as $team)
            <div class="discovery-card">
              <div>
                <h3>{{ $team->name }}</h3>
                <p>{{ $team->district }}, {{ $team->state }}</p>
                @if($team->preferred_days)
                  <div class="tag-group">
                    <span class="tag green">{{ $team->preferred_days }}</span>
                  </div>
                @endif
              </div>
              <a href="{{ url('/teams/' . $team->id) }}" class="card-action-btn">Challenge to Friendly</a>
            </div>
          @endforeach
        </div>
      @else
        <div class="empty-discovery">
          No teams open for friendlies in {{ $locationLabel }} right now.
        </div>
      @endif
    </section>

    <!-- Row 2: Open Leagues Near You -->
    <section>
      <div class="discovery-row-header">
        <h2>
          Open Leagues Near You
          <span class="location-chip">{{ $locationLabel }}</span>
        </h2>
        <a href="{{ url('/leagues') }}" class="panel-link">Browse All Leagues</a>
      </div>

      @if($openLeagues->isNotEmpty())
        <div class="horizontal-scroll">
          @foreach($openLeagues as $openLeague)
            @php
              $slotsLeft = max(0, $openLeague->max_teams - $openLeague->approved_teams_count);
              $formatLabel = $openLeague->format === 'round_robin' ? 'Round-Robin League' : 'Knockout Cup';
              $feeLabel = $openLeague->registration_fee > 0
                ? 'RM ' . number_format($openLeague->registration_fee, 0) . ' / team'
                : 'Free Entry';
            @endphp
            <div class="discovery-card">
              <div>
                <h3>{{ $openLeague->name }}</h3>
                <p>{{ $formatLabel }} • {{ $openLeague->max_teams }} Teams</p>
                <div class="tag-group">
                  <span class="tag green">{{ $slotsLeft }} Slots Left</span>
                  <span class="tag">{{ $feeLabel }}</span>
                </div>
              </div>
              <a href="{{ url('/leagues/' . $openLeague->id) }}" class="card-action-btn">Register Team</a>
            </div>
          @endforeach
        </div>
      @else
        <div class="empty-discovery">
          No open leagues accepting registrations in {{ $locationLabel }} right now.
        </div>
      @endif
    </section>

  </div>

</div>
@endsection