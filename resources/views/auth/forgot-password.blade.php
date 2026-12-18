@extends('layouts.auth-card')

@section('title', 'Forgot Password - XI')

@section('content')
  <h1>Forgot your password?</h1>
  <p class="lead">Enter the email you signed up with and we'll send you a link to choose a new password. The link works for 60 minutes.</p>

  @if(session('status'))
    <div class="status" role="status">{{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="email">
      @error('email')
        <p class="error-text">{{ $message }}</p>
      @enderror
    </div>

    <button type="submit" class="btn-primary">Send Reset Link</button>
  </form>

  <a href="{{ route('login.get') }}" class="back-link">← Back to Log In</a>
@endsection
