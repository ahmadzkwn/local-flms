@extends('layouts.app')

@section('title', 'Create League - XI')

@push('styles')
  @include('leagues.partials.styles')
  <style>
    .create-wrap { max-width: 720px; margin: 0 auto; }
    .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 22px; }
    .step { border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px; font-size: 12.5px; color: #374151; line-height: 1.45; }
    .step strong { display: block; color: #2e6417; margin-bottom: 2px; }
    @media (max-width: 640px) { .steps { grid-template-columns: 1fr; } }
  </style>
@endpush

@section('content')
<div class="create-wrap">
  @include('partials.back-button', ['href' => route('leagues.index'), 'label' => 'Back to Leagues'])

  <h1 class="lg-heading">Create League</h1>

  <div class="steps">
    <div class="step"><strong>1. Set it up</strong>Name, format, slots and rules.</div>
    <div class="step"><strong>2. Invite teams</strong>Share the join code or approve public requests.</div>
    <div class="step"><strong>3. Generate fixtures</strong>Auto-schedule, then record results.</div>
  </div>

  @if($errors->any())
    <div class="alert alert-error">Please fix the highlighted fields below.</div>
  @endif

  <form method="POST" action="{{ route('leagues.store') }}" enctype="multipart/form-data" class="panel">
    @csrf
    @include('leagues.partials.settings-fields', ['league' => null])

    <button type="submit" class="lg-pill" style="width: 100%; justify-content: center; padding: 12px;">
      <span class="material-icons">emoji_events</span>
      Create League & Get Join Code
    </button>
  </form>
</div>
@endsection
