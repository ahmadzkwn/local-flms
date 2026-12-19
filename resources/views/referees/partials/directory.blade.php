{{--
  Tab 1: Referee Directory (for team managers and league admins).
  "Hiring for" bar -> Sent Requests -> Referees in {state} (scroll row) -> Browse Referees (filters + grid).
--}}
@php
  $keep = array_filter([
      'fixture' => $hiringFor?->id,
      'include_uncertified' => $filters['include_uncertified'] ? 1 : null,
  ]);
@endphp

{{-- Hiring for: picks the match, hides referees who are busy at that time --}}
<form method="GET" action="{{ route('referees.index') }}" class="hire-bar">
  <label for="hire-fixture"><span class="material-icons">event</span> Hiring for</label>
  @if($hiringFixtures->isEmpty())
    <span class="small muted">None of your upcoming matches needs a referee. You can still browse the directory.</span>
  @else
    <select name="fixture" id="hire-fixture" class="select" data-autosubmit>
      <option value="">Just browsing (any match)</option>
      @foreach($hiringFixtures as $option)
        <option value="{{ $option->id }}" @selected($hiringFor?->id === $option->id)>
          {{ $option->homeTeam->name }} vs {{ $option->awayTeam->name }} — {{ $option->match_date->format('D, d M • g:i A') }}
        </option>
      @endforeach
    </select>
    <noscript><button type="submit" class="rf-pill sm">Apply</button></noscript>
    <span class="hint">
      @if($hiringFor)
        {{ $hiringFor->kickOffLabel() }} • {{ $hiringFor->venue }} • {{ $hiringFor->league?->name ?? 'Friendly' }}.
        Referees booked within {{ \App\Models\OfficiatingRequest::BOOKING_WINDOW_HOURS }} hours of kick-off, and anyone in either squad, are hidden.
      @else
        Pick one of your matches to hide referees who are already booked at that time.
      @endif
    </span>
  @endif
</form>

{{-- Sent Requests (status + contact once accepted) --}}
@if($sentRequests->isNotEmpty())
  <section class="panel" style="margin-bottom: 34px;">
    <h2><span class="material-icons">outbox</span> Sent Requests</h2>
    @foreach($sentRequests as $req)
      @include('referees.partials.request-row', ['req' => $req, 'as' => 'requester'])
    @endforeach
  </section>
@endif

{{-- Referees in the user's state: horizontal scroll row --}}
@if($homeState)
  <section>
    <h2 class="rf-heading">
      Referees in {{ $homeState }}
      @if($nearby->isNotEmpty())
        <a href="{{ route('referees.index', $keep + ['state' => $homeState]) }}#browse" class="see-all">See all →</a>
      @endif
    </h2>

    @if($nearby->isEmpty())
      <div class="panel empty">
        No referees in {{ $homeState }} {{ $hiringFor ? 'are free for this match' : 'yet' }}.
        <a href="#browse" style="color: #2e6417; font-weight: 600;">Browse all states</a>
        @unless($filters['include_uncertified'])
          or <a href="{{ route('referees.index', $keep + ['include_uncertified' => 1]) }}" style="color: #2e6417; font-weight: 600;">include uncertified referees</a>.
        @endunless
      </div>
    @else
      <div class="carousel">
        <button type="button" class="carousel-arrow prev" aria-label="Scroll left" hidden><span class="material-icons">chevron_left</span></button>
        <div class="carousel-track">
          @foreach($nearby as $profile)
            @include('referees.partials.referee-card', ['profile' => $profile])
          @endforeach
        </div>
        <button type="button" class="carousel-arrow next" aria-label="Scroll right"><span class="material-icons">chevron_right</span></button>
      </div>
    @endif
  </section>
@endif

{{-- Browse Referees --}}
<section class="{{ $homeState ? 'section-gap' : '' }}" id="browse">
  <h2 class="rf-heading">Browse Referees</h2>

  <form method="GET" action="{{ route('referees.index') }}#browse" class="filters">
    @if($hiringFor)
      <input type="hidden" name="fixture" value="{{ $hiringFor->id }}">
    @endif
    <input type="search" name="search" class="input" value="{{ $filters['search'] }}" placeholder="Name" aria-label="Search by name">
    <select name="state" class="select" aria-label="State">
      <option value="">All states</option>
      @foreach(\App\Models\RefereeProfile::STATES as $state)
        <option value="{{ $state }}" @selected($filters['state'] === $state)>{{ $state }}</option>
      @endforeach
    </select>
    <input type="text" name="district" class="input" value="{{ $filters['district'] }}" placeholder="District" aria-label="District">
    <select name="min_class" class="select" aria-label="Minimum class">
      <option value="">Any class</option>
      @foreach(array_slice(\App\Models\RefereeProfile::CLASSES, 1) as $class)
        <option value="{{ $class }}" @selected($filters['min_class'] === $class)>{{ $class }}{{ $class === 'National' ? '' : ' and above' }}</option>
      @endforeach
    </select>
    <label class="check"><input type="checkbox" name="verified_only" value="1" @checked($filters['verified_only'])> Verified only</label>
    <label class="check"><input type="checkbox" name="include_uncertified" value="1" @checked($filters['include_uncertified'])> Include uncertified</label>
    <button type="submit" class="rf-pill sm"><span class="material-icons">filter_list</span> Apply</button>
    <a href="{{ route('referees.index', array_filter(['fixture' => $hiringFor?->id])) }}#browse" class="clear-link">Clear</a>
  </form>

  @if($browse->isEmpty())
    <div class="panel empty">
      No referees match these filters{{ $hiringFor ? ' for this match' : '' }}.
      @unless($filters['include_uncertified'])
        Try <a href="{{ request()->fullUrlWithQuery(['include_uncertified' => 1, 'page' => null]) }}#browse" style="color: #2e6417; font-weight: 600;">including uncertified referees</a>.
      @endunless
    </div>
  @else
    <div class="rf-grid">
      @foreach($browse as $profile)
        @include('referees.partials.referee-card', ['profile' => $profile])
      @endforeach
    </div>

    @if($browse->hasPages())
      <nav class="pager" aria-label="Pages">
        @if($browse->previousPageUrl())
          <a href="{{ $browse->previousPageUrl() }}" class="rf-pill light sm">← Previous</a>
        @endif
        <span>Page {{ $browse->currentPage() }} of {{ $browse->lastPage() }}</span>
        @if($browse->nextPageUrl())
          <a href="{{ $browse->nextPageUrl() }}" class="rf-pill light sm">Next →</a>
        @endif
      </nav>
    @endif
  @endif

  @unless($myProfile)
    <p class="small muted" style="margin-top: 30px; text-align: center;">
      Are you a referee? <a href="{{ route('referees.index', ['tab' => 'profile']) }}" style="color: #2e6417; font-weight: 600;">Join the directory →</a>
    </p>
  @endunless
</section>

@include('referees.partials.request-modal', ['hiringFixtures' => $hiringFixtures, 'hiringFor' => $hiringFor, 'defaultWhatsapp' => $defaultWhatsapp])
