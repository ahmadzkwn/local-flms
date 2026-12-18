@extends('layouts.auth-card')

@section('title', 'Choose a New Password - XI')

@section('content')
  <h1>Choose a new password</h1>
  <p class="lead">Use at least 8 characters. You'll be logged out on other devices that used "remember me".</p>

  <form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
      @error('email')
        <p class="error-text">{{ $message }}</p>
      @enderror
    </div>

    <div class="form-group">
      <label for="password">New Password</label>
      <input type="password" id="password" name="password" required autofocus autocomplete="new-password" minlength="8">
      @error('password')
        <p class="error-text">{{ $message }}</p>
      @enderror
    </div>

    <div class="form-group">
      <label for="password_confirmation">Confirm New Password</label>
      <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="8">
    </div>

    <button type="submit" class="btn-primary">Reset Password</button>
  </form>

  <a href="{{ route('login.get') }}" class="back-link">← Back to Log In</a>
@endsection
