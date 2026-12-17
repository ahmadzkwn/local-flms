@extends('layouts.app')

@section('title', 'Teams - XI')

@push('styles')
<style>
  .teams-wrapper {
    max-width: 1180px;
    margin: 0 auto;
  }

  /* Clean Top Sub-Tabs (2 Tabs) */
  .sub-tabs {
    display: flex;
    gap: 28px;
    border-bottom: 1px solid #e5e7eb;
    margin-bottom: 26px;
  }

  .sub-tab {
    padding: 10px 4px;
    font-size: 14.5px;
    font-weight: 600;
    color: #6b7280;
    text-decoration: none;
    border-bottom: 2.5px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: color 0.2s, border-color 0.2s;
  }

  .sub-tab:hover {
    color: #2e6417;
  }

  .sub-tab.active {
    color: #2e6417;
    border-bottom-color: #2e6417;
  }

  .tab-badge {
    background-color: #63b328;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    padding: 1px 8px;
    border-radius: 9999px;
  }

  /* Flash Alerts */
  .alert {
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13.5px;
    margin-bottom: 20px;
  }
  .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

  /* Section Headings */
  .section-heading {
    font-size: 28px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* My Team Card */
  .my-team-card {
    max-width: 450px;
    border: 1px solid #9ca3af;
    border-radius: 16px;
    padding: 20px 24px;
    background-color: #ffffff;
    display: flex;
    align-items: flex-start;
    gap: 18px;
    margin-bottom: 36px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .my-team-card:hover {
    border-color: #2e6417;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.05);
  }

  .crest-circle {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%);
    border: 1px solid #d1d5db;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
  }

  .crest-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .crest-placeholder-cloud {
    width: 26px;
    height: 10px;
    background: #ffffff;
    border-radius: 9999px;
    position: absolute;
    top: 18px;
    left: 16px;
    opacity: 0.9;
  }

  .my-team-body {
    flex: 1;
  }

  .my-team-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
  }

  .my-team-top h2 {
    font-size: 16px;
    font-weight: 700;
    color: #111827;
    margin: 0;
  }

  .manage-link {
    font-size: 13.5px;
    font-weight: 600;
    color: #2e6417;
    text-decoration: none;
    white-space: nowrap;
  }

  .manage-link:hover {
    text-decoration: underline;
  }

  /* W-D-L Pills */
  .wdl-row {
    display: flex;
    gap: 10px;
  }

  .wdl-pill {
    flex: 1;
    max-width: 74px;
    padding: 10px 8px;
    border-radius: 14px;
    text-align: center;
    font-weight: 700;
    color: #111827;
    line-height: 1.25;
  }

  .wdl-pill.win { background-color: #b8f763; }
  .wdl-pill.draw { background-color: #d5dce2; }
  .wdl-pill.loss { background-color: #ffb3b3; }

  .wdl-pill span {
    display: block;
    font-size: 15px;
  }

  /* Empty State */
  .no-team-box {
    margin-bottom: 36px;
  }

  .no-team-box p {
    font-size: 13.5px;
    color: #374151;
    margin-bottom: 14px;
  }

  .btn-create-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background-color: #2e6417;
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    padding: 10px 22px 10px 14px;
    border-radius: 9999px;
    text-decoration: none;
    transition: background-color 0.2s;
  }

  .btn-create-pill:hover {
    background-color: #234d11;
  }

  /* Other Teams Search & Grid */
  .filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
  }

  .pill-search {
    display: flex;
    align-items: center;
    border: 1px solid #4b5563;
    border-radius: 9999px;
    padding: 6px 14px;
    width: 260px;
    background: #ffffff;
  }

  .pill-search input {
    width: 100%;
    border: none;
    outline: none;
    font-family: inherit;
    font-size: 13.5px;
    color: #111827;
  }

  .pill-search button {
    background: none;
    border: none;
    cursor: pointer;
    color: #111827;
    display: flex;
    align-items: center;
    padding: 0;
  }

  .other-teams-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
  }

  .other-team-card {
    border: 1px solid #9ca3af;
    border-radius: 16px;
    padding: 20px;
    background-color: #ffffff;
    text-decoration: none;
    color: inherit;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    transition: transform 0.15s, border-color 0.2s, box-shadow 0.2s;
  }

  .other-team-card:hover {
    transform: translateY(-2px);
    border-color: #2e6417;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06);
  }

  .other-team-info h3 {
    font-size: 15.5px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 4px;
    line-height: 1.3;
  }

  .other-team-info p {
    font-size: 12px;
    color: #6b7280;
  }

  /* Friendly Matches Tab Sections */
  .friendly-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .friendly-card {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 22px;
    background: #ffffff;
  }

  .friendly-card h2 {
    font-size: 18px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .btn-find-team {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: #2e6417;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px 8px 12px;
    border-radius: 9999px;
    text-decoration: none;
    margin-bottom: 14px;
    transition: background-color 0.2s;
  }

  .btn-find-team:hover {
    background-color: #234d11;
  }

  .btn-find-team .material-icons {
    font-size: 18px;
  }

  .status-tag {
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
  }

  .status-tag.pending { color: #d97706; }
  .status-tag.expired { color: #991b1b; }

  .fixture-row {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 10px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .verification-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  .verify-subbox {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 16px;
    background: #fafafa;
  }

  .verify-subbox h3 {
    font-size: 14.5px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 12px;
  }

  .btn-green {
    background: #2e6417;
    color: #ffffff;
    border: none;
    padding: 8px 14px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-green:hover {
    background: #234d11;
  }

  .btn-red {
    background: #fee2e2;
    color: #991b1b;
    border: none;
    padding: 8px 12px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-red:hover {
    background: #fecaca;
  }

  .score-pill {
    font-size: 15px;
    font-weight: 700;
    color: #2e6417;
    background: #e6f2df;
    padding: 5px 14px;
    border-radius: 9999px;
  }

  @media (max-width: 820px) {
    .verification-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
@endpush

@section('content')
@php
  $activeTab = request('tab', 'teams');
  $friendlyActionCount = $incomingProposals->count() + $incomingVerifications->count();
@endphp

<div class="teams-wrapper">

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  <!-- 2 Clean Top Sub-Tabs -->
  <nav class="sub-tabs">
    <a href="{{ route('teams.index', ['tab' => 'teams']) }}" class="sub-tab {{ $activeTab === 'teams' ? 'active' : '' }}">
      Teams
    </a>
    <a href="{{ route('teams.index', ['tab' => 'friendlies']) }}" class="sub-tab {{ $activeTab === 'friendlies' ? 'active' : '' }}">
      Friendly Matches
      @if($friendlyActionCount > 0)
        <span class="tab-badge">{{ $friendlyActionCount }}</span>
      @endif
    </a>
  </nav>

  @if($activeTab === 'friendlies')
    <!-- TAB 2: FRIENDLY MATCHES (1. Results, 2. Fixture Proposals, 3. Upcoming Fixtures, 4. Score Verification) -->
    @if(!$myTeam)
      <div class="friendly-card" style="text-align: center; padding: 36px;">
        <p style="font-size: 14px; color: #6b7280; margin-bottom: 14px;">Create or join a team first to manage friendly fixtures and score verifications.</p>
        <a href="{{ route('teams.create') }}" class="btn-create-pill">
          <span class="material-icons">add_circle</span>
          Create Team
        </a>
      </div>
    @else
      <div class="friendly-stack">

        <!-- Section 1: Results -->
        <section class="friendly-card">
          <h2><span class="material-icons">sports_score</span> 1. Results</h2>
          @forelse($results as $match)
            <div class="fixture-row">
              <div>
                <strong>{{ $match->homeTeam->name }} vs {{ $match->awayTeam->name }}</strong>
                <p style="font-size: 12.5px; color: #6b7280; margin-top: 2px;">
                  {{ $match->match_date->format('D, d M Y') }} • {{ $match->venue }}
                </p>
              </div>
              <span class="score-pill">{{ $match->home_score }} - {{ $match->away_score }}</span>
            </div>
          @empty
            <p style="font-size: 13.5px; color: #6b7280;">No verified friendly match results yet.</p>
          @endforelse
        </section>

        <!-- Section 2: Fixture Proposals (Incoming & Outgoing, works like a friend request) -->
        <section class="friendly-card">
          <h2><span class="material-icons">mail</span> 2. Fixture Proposals</h2>

          <div class="verification-grid">
            <!-- Incoming Proposals -->
            <div class="verify-subbox">
              <h3>Incoming (Awaiting Your Response)</h3>
              @forelse($incomingProposals as $proposal)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">
                      <a href="{{ route('teams.show', $proposal->homeTeam) }}" style="color: inherit; text-decoration: none;">{{ $proposal->homeTeam->name }}</a>
                      wants to play you
                    </strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                      {{ $proposal->match_date->format('D, d M Y • g:i A') }} • {{ $proposal->venue }}
                    </p>
                  </div>
                  @if($isManager)
                    <div style="display: flex; align-items: center; gap: 6px;">
                      @if($proposal->match_date->isPast())
                        <span class="status-tag expired">Date passed</span>
                      @else
                        <form method="POST" action="{{ route('friendlies.accept', $proposal) }}">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn-green">Accept</button>
                        </form>
                      @endif
                      <form method="POST" action="{{ route('friendlies.decline', $proposal) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-red">Decline</button>
                      </form>
                    </div>
                  @else
                    <span class="status-tag pending">Awaiting Manager</span>
                  @endif
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No incoming fixture proposals.</p>
              @endforelse
            </div>

            <!-- Outgoing Proposals -->
            <div class="verify-subbox">
              <h3>Outgoing (Awaiting Opponent Response)</h3>
              @forelse($outgoingProposals as $proposal)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">
                      To <a href="{{ route('teams.show', $proposal->awayTeam) }}" style="color: inherit; text-decoration: none;">{{ $proposal->awayTeam->name }}</a>
                    </strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                      {{ $proposal->match_date->format('D, d M Y • g:i A') }} • {{ $proposal->venue }}
                    </p>
                  </div>
                  <div style="display: flex; align-items: center; gap: 8px;">
                    @if($proposal->match_date->isPast())
                      <span class="status-tag expired">Date passed</span>
                    @else
                      <span class="status-tag pending">Pending</span>
                    @endif
                    @if($isManager)
                      <form method="POST" action="{{ route('friendlies.cancel', $proposal) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-red">Cancel</button>
                      </form>
                    @endif
                  </div>
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No outgoing fixture proposals pending.</p>
              @endforelse
            </div>
          </div>
        </section>

        <!-- Section 3: Upcoming Fixtures (Accepted proposals) -->
        <section class="friendly-card">
          <h2><span class="material-icons">event</span> 3. Upcoming Fixtures</h2>

          @if($isManager)
            <a href="{{ route('teams.index', ['tab' => 'teams']) }}#other-teams" class="btn-find-team">
              <span class="material-icons">add</span>
              Find Team To Play With
            </a>
          @endif

          @forelse($upcomingFixtures as $fixture)
            <div class="fixture-row">
              <div>
                <strong>{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</strong>
                <p style="font-size: 12.5px; color: #6b7280; margin-top: 2px;">
                  {{ $fixture->match_date->format('D, d M Y • g:i A') }} • {{ $fixture->venue }}
                </p>
              </div>

              @if($isManager)
                <form method="POST" action="{{ route('fixtures.score.submit', $fixture) }}" style="display: flex; align-items: center; gap: 8px;">
                  @csrf
                  <input type="number" name="home_score" min="0" max="50" placeholder="{{ Str::limit($fixture->homeTeam->name, 8, '') }}" required style="width: 78px; padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                  <span>-</span>
                  <input type="number" name="away_score" min="0" max="50" placeholder="{{ Str::limit($fixture->awayTeam->name, 8, '') }}" required style="width: 78px; padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                  <button type="submit" class="btn-green">Log Score</button>
                </form>
              @else
                <span style="font-size: 12.5px; color: #2e6417; font-weight: 600;">Scheduled</span>
              @endif
            </div>
          @empty
            <p style="font-size: 13.5px; color: #6b7280;">No upcoming friendly fixtures scheduled.</p>
          @endforelse
        </section>

        <!-- Section 4: Score Verification (Incoming & Outgoing) -->
        <section class="friendly-card">
          <h2><span class="material-icons">verified</span> 4. Score Verification</h2>

          <div class="verification-grid">
            <!-- Incoming -->
            <div class="verify-subbox">
              <h3>Incoming (Awaiting Your Confirmation)</h3>
              @forelse($incomingVerifications as $item)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">{{ $item->homeTeam->name }} {{ $item->home_score }} - {{ $item->away_score }} {{ $item->awayTeam->name }}</strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $item->match_date->format('d M Y') }}</p>
                  </div>
                  @if($isManager)
                    <div style="display: flex; gap: 6px;">
                      <form method="POST" action="{{ route('fixtures.score.confirm', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-green">Confirm</button>
                      </form>
                      <form method="POST" action="{{ route('fixtures.score.dispute', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-red">Dispute</button>
                      </form>
                    </div>
                  @endif
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No incoming scores to verify.</p>
              @endforelse
            </div>

            <!-- Outgoing -->
            <div class="verify-subbox">
              <h3>Outgoing (Awaiting Opponent Confirmation)</h3>
              @forelse($outgoingVerifications as $item)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">{{ $item->homeTeam->name }} {{ $item->home_score }} - {{ $item->away_score }} {{ $item->awayTeam->name }}</strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $item->match_date->format('d M Y') }}</p>
                  </div>
                  <span style="font-size: 12px; font-weight: 600; color: #d97706;">Pending</span>
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No outgoing score reports pending.</p>
              @endforelse
            </div>
          </div>
        </section>

      </div>
    @endif

  @else
    <!-- TAB 1: TEAMS (My Teams + Other Teams) -->
    <h1 class="section-heading"><span class="material-icons">shield</span> My Teams</h1>

    @if($myTeam)
      <div class="my-team-card">
        <div class="crest-circle">
          @if($myTeam->crest)
            <img src="{{ asset('storage/' . $myTeam->crest) }}" alt="{{ $myTeam->name }}">
          @else
            <span class="crest-placeholder-cloud"></span>
          @endif
        </div>

        <div class="my-team-body">
          <div class="my-team-top">
            <h2>{{ $myTeam->name }}</h2>
            <a href="{{ route('teams.my') }}" class="manage-link">Manage squad</a>
          </div>

          <div class="wdl-row">
            <div class="wdl-pill win">
              <span>{{ $myTeam->wins }}</span>
              <span>W</span>
            </div>
            <div class="wdl-pill draw">
              <span>{{ $myTeam->draws }}</span>
              <span>D</span>
            </div>
            <div class="wdl-pill loss">
              <span>{{ $myTeam->losses }}</span>
              <span>L</span>
            </div>
          </div>
        </div>
      </div>
    @else
      <div class="no-team-box">
        <p>You have no team yet</p>
        <a href="{{ route('teams.create') }}" class="btn-create-pill">
          <span class="material-icons">add_circle</span>
          Create Team
        </a>
      </div>
    @endif

    <!-- Other Teams Section -->
    <h2 class="section-heading" id="other-teams">Other Teams</h2>

    <form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
      <div class="pill-search">
        <input type="text" name="team_search" value="{{ request('team_search') }}" placeholder="Search...">
        <button type="submit" aria-label="Search teams">
          <span class="material-icons" style="font-size: 20px;">search</span>
        </button>
      </div>
    </form>

    <div class="other-teams-grid">
      @forelse($otherTeams as $otherTeam)
        <a href="{{ route('teams.show', $otherTeam) }}" class="other-team-card">
          <div class="crest-circle">
            @if($otherTeam->crest)
              <img src="{{ asset('storage/' . $otherTeam->crest) }}" alt="{{ $otherTeam->name }}">
            @else
              <span class="crest-placeholder-cloud"></span>
            @endif
          </div>
          <div class="other-team-info">
            <h3>{{ $otherTeam->name }}</h3>
            <p>{{ $otherTeam->district }}, {{ $otherTeam->state }}</p>
          </div>
        </a>
      @empty
        <p style="font-size: 14px; color: #6b7280;">No other teams found matching your search.</p>
      @endforelse
    </div>
  @endif

</div>
@endsection