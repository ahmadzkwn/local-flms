@extends('layouts.app')

@section('title', 'Register as Referee - XI')

@push('styles')
  @include('referees.partials.styles')
@endpush

@section('content')
<div class="rf-wrap">
  <a href="{{ route('referees.index', ['tab' => 'profile']) }}" class="link-btn" style="display: inline-block; margin-bottom: 18px;">← Back to Referees</a>

  <h1 class="rf-title">Register as Referee</h1>
  <p class="muted" style="font-size: 14px; margin: -6px 0 22px; max-width: 760px; line-height: 1.6;">
    Your profile appears in the Referee Directory. Managers and league admins send you requests for their matches,
    and you accept or decline. Contact details are only shared after you accept.
  </p>

  @if($errors->any())
    <div class="alert alert-error" style="max-width: 760px;">
      Please check the form:
      <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ route('referees.store') }}" enctype="multipart/form-data" class="form-card">
    @csrf

    @include('referees.partials.profile-fields', ['idPrefix' => '', 'profile' => null, 'values' => $defaults])

    <div class="form-actions">
      <a href="{{ route('referees.index', ['tab' => 'profile']) }}" class="rf-pill light">Cancel</a>
      <button type="submit" class="rf-pill"><span class="material-icons">how_to_reg</span> Join the directory</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
  @include('referees.partials.scripts')
@endpush
