{{--
  Tab 2: "Become a Referee" (no profile yet) or "My Referee Profile".
--}}
@if(! $myProfile)
  <div class="become">
    <h2>Referee football matches near you</h2>
    <p class="muted" style="font-size: 14.5px; line-height: 1.6;">
      Join the XI Referee Directory and get match requests from team managers and league admins.
      You choose which matches to accept. There is no schedule to fill in.
    </p>
    <ul class="benefits">
      <li><span class="material-icons">notifications_active</span> Requests come with the teams, kick-off time and venue.</li>
      <li><span class="material-icons">event_busy</span> No double bookings: you are hidden for matches that clash with ones you accepted.</li>
      <li><span class="material-icons">verified</span> Upload your FAM certificate to get the <strong>Verified Official</strong> badge.</li>
    </ul>
    <div>
      <a href="{{ route('referees.create') }}" class="rf-pill lg"><span class="material-icons">how_to_reg</span> Register as Referee</a>
    </div>
    <p class="small muted">Uncertified referees can join too. Managers see them when they include uncertified referees.</p>
  </div>
@else
  @php
    $user = auth()->user();
  @endphp

  {{-- Profile summary --}}
  <section class="panel">
    <div class="profile-head">
      @include('referees.partials.avatar', ['user' => $user, 'size' => 'lg'])
      <div class="grow">
        <h1>
          {{ $user->name }}
          @if($myProfile->isVerified())
            <span class="material-icons verified-tick" aria-label="Verified Official">verified</span>
          @endif
        </h1>
        @include('referees.partials.class-badge', ['profile' => $myProfile, 'showStatus' => true])
        <p class="small muted" style="margin-top: 8px;">
          {{ $myProfile->coverageLabel() }} • {{ $myProfile->feeLabel() }}
        </p>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 8px;">
        <button type="button" class="rf-pill" data-open-modal="edit-profile-modal"><span class="material-icons">edit</span> Edit profile</button>
        <a href="{{ route('referees.show', $myProfile) }}" class="rf-pill light">View public profile</a>
      </div>
    </div>

    @if($myProfile->isPending())
      <div class="alert alert-info" style="margin: 18px 0 0;">Your certificate is waiting for admin approval. The Verified badge appears once it is approved.</div>
    @elseif($myProfile->isRejected())
      <div class="alert alert-error" style="margin: 18px 0 0;">
        <strong>Certificate not approved:</strong> {{ $myProfile->rejection_reason }}
        <br>Upload a new certificate in <em>Edit profile</em> to send it for approval again.
      </div>
    @elseif($myProfile->isCertified() && ! $myProfile->isVerified())
      <div class="alert alert-info" style="margin: 18px 0 0;">Upload your FAM certificate in <em>Edit profile</em> to get the Verified Official badge.</div>
    @endif

    <div class="stat-row">
      <div class="stat"><span>Matches refereed</span><strong>{{ $myProfile->matches_refereed ?? 0 }}</strong></div>
      <div class="stat"><span>Upcoming matches</span><strong>{{ $upcoming->count() }}</strong></div>
      <div class="stat"><span>Requests waiting</span><strong>{{ $incoming->count() }}</strong></div>
    </div>
  </section>

  {{-- Accepting requests switch --}}
  <section class="panel">
    <div class="switch-row">
      <div>
        <h2 style="margin-bottom: 4px;">
          <span class="material-icons">{{ $myProfile->is_available ? 'toggle_on' : 'toggle_off' }}</span>
          {{ $myProfile->is_available ? 'Accepting requests' : 'Not accepting requests' }}
        </h2>
        <p class="small muted">
          {{ $myProfile->is_available
              ? 'You are listed in the directory. Turn this off when you are busy or on leave.'
              : 'You are hidden from the directory and get no new requests. Matches you accepted are not affected.' }}
        </p>
      </div>
      <form method="POST" action="{{ route('referees.availability') }}">
        @csrf @method('PATCH')
        <button type="submit" class="rf-pill {{ $myProfile->is_available ? 'outline' : '' }}">
          {{ $myProfile->is_available ? 'Turn off' : 'Turn on' }}
        </button>
      </form>
    </div>
  </section>

  {{-- Incoming requests --}}
  <section class="panel">
    <h2><span class="material-icons">inbox</span> Requests waiting for you
      @if($incoming->isNotEmpty())<span class="count">{{ $incoming->count() }}</span>@endif
    </h2>
    @forelse($incoming as $req)
      @include('referees.partials.request-row', ['req' => $req, 'as' => 'referee'])
    @empty
      <p class="empty">No requests waiting. New requests appear here and on the Referees menu.</p>
    @endforelse
  </section>

  {{-- Upcoming accepted matches --}}
  <section class="panel">
    <h2><span class="material-icons">event_available</span> Upcoming matches</h2>
    @forelse($upcoming as $req)
      @include('referees.partials.request-row', ['req' => $req, 'as' => 'referee'])
    @empty
      <p class="empty">No upcoming matches. Accepted requests appear here with the organiser's WhatsApp.</p>
    @endforelse
  </section>

  {{-- Recently closed (so cancellations are not missed) --}}
  @if($history->isNotEmpty())
    <section class="panel">
      <h2><span class="material-icons">history</span> Recent changes</h2>
      @foreach($history as $req)
        @include('referees.partials.request-row', ['req' => $req, 'as' => 'referee'])
      @endforeach
    </section>
  @endif

  {{-- Past matches refereed --}}
  <section class="panel">
    <h2><span class="material-icons">sports_score</span> Past matches</h2>
    @forelse($pastMatches as $fixture)
      <div class="req-row">
        <div>
          <strong>{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</strong>
          <p>{{ $fixture->kickOffLabel() }} • {{ $fixture->venue }} • {{ $fixture->league?->name ?? 'Friendly' }}</p>
        </div>
        @if($fixture->isCompleted())
          <span class="status accepted">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
        @else
          <span class="status pending">Result not confirmed yet</span>
        @endif
      </div>
    @empty
      <p class="empty">No past matches yet.</p>
    @endforelse
  </section>

  {{-- Leave the directory --}}
  <section class="panel">
    <div class="switch-row">
      <div>
        <h2 style="margin-bottom: 4px; color: #991b1b;"><span class="material-icons">logout</span> Leave the directory</h2>
        <p class="small muted">Deletes your referee profile and certificate. Requests waiting for you are declined. Not possible while you have upcoming matches.</p>
      </div>
      <form method="POST" action="{{ route('referees.destroy') }}"
            onsubmit="return confirm('Delete your referee profile? Requests waiting for you will be declined.');">
        @csrf @method('DELETE')
        <button type="submit" class="rf-pill danger">Delete referee profile</button>
      </form>
    </div>
  </section>

  @include('referees.partials.edit-profile-modal', ['profile' => $myProfile])
@endif
