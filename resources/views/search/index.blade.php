@extends('layouts.app')

@section('title', ($q !== '' ? 'Search: ' . $q : 'Search') . ' - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .search-head { margin-bottom: 26px; }
    .search-head p { font-size: 14px; color: #6b7280; margin-top: -12px; }
    .result-section + .result-section { margin-top: 44px; }
    .result-section h2 { font-size: 22px; font-weight: 700; color: #2e6417; margin-bottom: 16px; display: flex; align-items: center; gap: 10px; }
    .result-section h2 .count { font-size: 12px; font-weight: 700; background: #63b328; color: #fff; padding: 1px 9px; border-radius: 9999px; }
    .lg-card { min-height: 0; }
    .team-crest { position: relative; width: 84px; height: 84px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #d1d5db;
      background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%); }
    .team-crest img { width: 100%; height: 100%; object-fit: cover; }
    .empty-card { border: 1px dashed #9ca3af; border-radius: 28px; padding: 24px 28px; color: #374151; font-size: 14px; line-height: 1.6; }
    @media (max-width: 640px) { .team-crest { width: 64px; height: 64px; } }
  </style>
@endpush

@section('content')
<div class="lg-wrap">
  <div class="search-head">
    <h1 class="lg-heading">Search</h1>
    @if($q === '')
      <p>Type a team or league name, venue, district or state in the search bar above.</p>
    @elseif(mb_strlen($q) < 2)
      <p>Type at least 2 characters to search.</p>
    @else
      <p>Results for "<strong>{{ $q }}</strong>"</p>
    @endif
  </div>

  @if(mb_strlen($q) >= 2)
    <section class="result-section">
      <h2>Teams <span class="count">{{ $teams->count() }}</span></h2>
      @if($teams->isEmpty())
        <div class="empty-card">No teams match "{{ $q }}". Try <a href="{{ route('teams.index') }}#browse-teams" style="color: #2e6417; font-weight: 600;">Browse Teams</a>.</div>
      @else
        <div class="lg-grid">
          @foreach($teams as $team)
            <div class="lg-card clickable">
              <div class="team-crest">
                @if($team->crest)
                  <img src="{{ asset('storage/' . $team->crest) }}" alt="{{ $team->name }}">
                @endif
              </div>
              <div class="lg-card-body">
                <h3><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h3>
                @if($team->open_for_friendlies)
                  <div class="badges"><span class="badge green">Open for friendlies</span></div>
                @endif
                <p class="meta">
                  {{ $team->district }}, {{ $team->state }}<br>
                  Record {{ $team->wins }}W {{ $team->draws }}D {{ $team->losses }}L
                </p>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <section class="result-section">
      <h2>Leagues <span class="count">{{ $leagues->count() }}</span></h2>
      @if($leagues->isEmpty())
        <div class="empty-card">No leagues match "{{ $q }}". Try <a href="{{ route('leagues.index') }}#browse" style="color: #2e6417; font-weight: 600;">Browse Leagues</a>, or ask the league admin for a join code.</div>
      @else
        <div class="lg-grid">
          @foreach($leagues as $league)
            <div class="lg-card clickable">
              @include('leagues.partials.crest', ['league' => $league])
              <div class="lg-card-body">
                <h3><a href="{{ route('leagues.show', $league) }}">{{ $league->name }}</a></h3>
                <div class="badges">
                  @include('leagues.partials.status-badge', ['league' => $league])
                  @unless($league->is_public)
                    <span class="badge gray">Private</span>
                  @endunless
                </div>
                <p class="meta">
                  {{ $league->formatLabel() }} • {{ $league->approved_teams_count }}/{{ $league->max_teams }} teams<br>
                  {{ $league->venue }}, {{ $league->district }}
                </p>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>
  @endif
</div>
@endsection
