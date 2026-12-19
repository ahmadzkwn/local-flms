@extends('layouts.app')

@section('title', 'Referees - XI')

@push('styles')
  @include('referees.partials.styles')
@endpush

@section('content')
@php
  // Pop-ups show their own validation errors when they reopen.
  $modalHandlesErrors = old('referee_id') !== null || old('_form') === 'edit-profile';
@endphp

<div class="rf-wrap">

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  @if(session('error') && ! $modalHandlesErrors)
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  @if($errors->any() && ! $modalHandlesErrors)
    <div class="alert alert-error">
      Please check the form:
      <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <h1 class="rf-title">Referees</h1>

  <nav class="sub-tabs">
    <a href="{{ route('referees.index') }}" class="sub-tab {{ $tab === 'directory' ? 'active' : '' }}">
      Referee Directory
    </a>
    <a href="{{ route('referees.index', ['tab' => 'profile']) }}" class="sub-tab {{ $tab === 'profile' ? 'active' : '' }}">
      {{ $myProfile ? 'My Referee Profile' : 'Become a Referee' }}
      @if($incomingCount > 0)
        <span class="tab-badge" aria-label="{{ $incomingCount }} requests waiting">{{ $incomingCount }}</span>
      @endif
    </a>
  </nav>

  @if($tab === 'profile')
    @include('referees.partials.my-profile')
  @else
    @include('referees.partials.directory')
  @endif
</div>
@endsection

@push('scripts')
  @include('referees.partials.scripts')
@endpush
