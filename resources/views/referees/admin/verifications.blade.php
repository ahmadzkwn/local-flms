@extends('layouts.app')

@section('title', 'Referee Verifications - XI')

@push('styles')
  @include('referees.partials.styles')
@endpush

@section('content')
@php
  $tabs = [
      \App\Models\RefereeProfile::STATUS_PENDING => 'Waiting for approval',
      \App\Models\RefereeProfile::STATUS_VERIFIED => 'Verified',
      \App\Models\RefereeProfile::STATUS_REJECTED => 'Rejected',
  ];
@endphp

<div class="rf-wrap">
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  <h1 class="rf-title">Referee Verifications</h1>
  <p class="muted" style="font-size: 14px; margin: -6px 0 20px; line-height: 1.6;">
    Check each certificate against the referee's name and class. Approving gives them the <strong>Verified Official</strong> badge.
    Rejecting or revoking needs a reason, which the referee sees on their profile.
  </p>

  <nav class="sub-tabs">
    @foreach($tabs as $key => $label)
      <a href="{{ route('admin.verifications.index', ['status' => $key]) }}" class="sub-tab {{ $status === $key ? 'active' : '' }}">
        {{ $label }}
        @if(($counts[$key] ?? 0) > 0)
          <span class="tab-badge">{{ $counts[$key] }}</span>
        @endif
      </a>
    @endforeach
  </nav>

  <section class="panel">
    @forelse($profiles as $profile)
      <div class="req-row">
        <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
          @include('referees.partials.avatar', ['user' => $profile->user, 'size' => 'sm'])
          <div style="min-width: 0;">
            <strong>{{ $profile->user->name }}</strong>
            <p>
              FAM {{ $profile->fam_class }} • {{ $profile->coverageLabel() }} • {{ $profile->user->email }}
            </p>
            <p>
              @if($status === 'pending')
                Sent {{ $profile->updated_at->diffForHumans() }}
              @else
                {{ $status === 'verified' ? 'Approved' : 'Rejected' }} {{ $profile->verified_at?->format('d M Y') }}
                by {{ $profile->verifier?->name ?? 'a removed admin' }}
              @endif
            </p>
            @if($profile->rejection_reason)
              <p class="note">Reason: {{ $profile->rejection_reason }}</p>
            @endif
          </div>
        </div>

        <div class="req-actions">
          @if((int) $profile->user_id === auth()->id())
            <span class="small muted">Your own profile: another admin must review it.</span>
          @else
            <button type="button" class="rf-pill sm" data-open-modal="review-{{ $profile->id }}">
              <span class="material-icons">fact_check</span> Review
            </button>
          @endif
        </div>
      </div>

      @unless((int) $profile->user_id === auth()->id())
        @include('referees.admin.partials.review-modal', ['profile' => $profile])
      @endunless
    @empty
      <p class="empty">
        {{ $status === 'pending' ? 'No certificates waiting. Nice work!' : 'Nothing here yet.' }}
      </p>
    @endforelse

    @if($profiles->hasPages())
      <nav class="pager" aria-label="Pages">
        @if($profiles->previousPageUrl())
          <a href="{{ $profiles->previousPageUrl() }}" class="rf-pill light sm">← Previous</a>
        @endif
        <span>Page {{ $profiles->currentPage() }} of {{ $profiles->lastPage() }}</span>
        @if($profiles->nextPageUrl())
          <a href="{{ $profiles->nextPageUrl() }}" class="rf-pill light sm">Next →</a>
        @endif
      </nav>
    @endif
  </section>
</div>
@endsection

@push('scripts')
  @include('referees.partials.scripts')
@endpush
