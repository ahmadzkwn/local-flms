@extends('layouts.app')

@section('title', $referee->user->name . ' - Referee - XI')

@push('styles')
  @include('referees.partials.styles')
@endpush

@section('content')
@php
  $user = $referee->user;
@endphp

<div class="rf-wrap" style="max-width: 900px;">
  <a href="{{ route('referees.index') }}" class="link-btn" style="display: inline-block; margin-bottom: 18px;">← Referee Directory</a>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error') && old('referee_id') === null)
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  <section class="panel">
    <div class="profile-head">
      @include('referees.partials.avatar', ['user' => $user, 'size' => 'lg'])
      <div class="grow">
        <h1>
          {{ $user->name }}
          @if($referee->isVerified())
            <span class="material-icons verified-tick" aria-label="Verified Official">verified</span>
          @endif
        </h1>
        @include('referees.partials.class-badge', ['profile' => $referee, 'showStatus' => $isOwn])
        @if($user->bio)
          <p style="font-size: 14px; color: #374151; margin-top: 10px; line-height: 1.6;">{{ $user->bio }}</p>
        @endif
      </div>
      <div>
        @if($isOwn)
          <a href="{{ route('referees.index', ['tab' => 'profile']) }}" class="rf-pill light">Manage my profile</a>
        @elseif($referee->is_available)
          <button type="button" class="rf-pill lg" data-request-referee="{{ $referee->user_id }}" data-referee-name="{{ $user->name }}">
            <span class="material-icons">send</span> Request referee
          </button>
        @else
          <span class="badge off" style="font-size: 13px; padding: 6px 12px;">Not accepting requests right now</span>
        @endif
      </div>
    </div>

    <div class="stat-row">
      <div class="stat"><span>Covers</span><strong>{{ $referee->coverageLabel() }}</strong></div>
      <div class="stat"><span>Match fee</span><strong>{{ $referee->feeLabel() }}</strong></div>
      <div class="stat"><span>Matches refereed on XI</span><strong>{{ $referee->matches_refereed ?? 0 }}</strong></div>
      @if($referee->isVerified() && $referee->verified_at)
        <div class="stat"><span>Verified since</span><strong>{{ $referee->verified_at->format('M Y') }}</strong></div>
      @endif
    </div>
  </section>

  {{-- Contact: only after this referee accepted one of the viewer's requests --}}
  <section class="panel">
    <h2><span class="material-icons">forum</span> Contact</h2>
    @if($booked)
      <p class="small" style="margin-bottom: 12px;">
        Booked for <strong>{{ $booked->fixture->homeTeam->name }} vs {{ $booked->fixture->awayTeam->name }}</strong>, {{ $booked->fixture->kickOffLabel() }}.
      </p>
      <div class="req-actions">
        @if($whatsapp = \App\Support\Contact::whatsapp($user->whatsapp_number, $booked->chatText()))
          <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="rf-pill whatsapp"><span class="material-icons">chat</span> Chat on WhatsApp</a>
        @endif
        @if($telegram = \App\Support\Contact::telegram($referee->telegram_handle))
          <a href="{{ $telegram }}" target="_blank" rel="noopener" class="rf-pill telegram">Telegram</a>
        @endif
        @if($instagram = \App\Support\Contact::instagram($user->instagram_handle))
          <a href="{{ $instagram }}" target="_blank" rel="noopener" class="rf-pill light">Instagram</a>
        @endif
      </div>
    @elseif($isOwn)
      <p class="empty">Organisers see your WhatsApp{{ $referee->telegram_handle ? ' and Telegram' : '' }} only after you accept their request.</p>
    @else
      <p class="empty">Contact details are shared after {{ $user->name }} accepts your request.</p>
    @endif
  </section>

  <section class="panel">
    <h2><span class="material-icons">sports_score</span> Recent matches refereed</h2>
    @forelse($recentMatches as $fixture)
      <div class="req-row">
        <div>
          <strong>{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</strong>
          <p>{{ $fixture->match_date->format('D, d M Y') }} • {{ $fixture->league?->name ?? 'Friendly' }}</p>
        </div>
        <span class="status accepted">{{ $fixture->home_score }} - {{ $fixture->away_score }}</span>
      </div>
    @empty
      <p class="empty">No matches refereed on XI yet.</p>
    @endforelse
  </section>
</div>

@unless($isOwn)
  @include('referees.partials.request-modal', ['hiringFixtures' => $hiringFixtures, 'hiringFor' => null, 'defaultWhatsapp' => $defaultWhatsapp])
@endunless
@endsection

@push('scripts')
  @include('referees.partials.scripts')
@endpush
