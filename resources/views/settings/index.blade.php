@extends('layouts.app')

@section('title', 'Settings - XI')

@push('styles')
  @include('profiles.partials.styles')
  <style>
    .st-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 24px; align-items: start; max-width: 1000px; }
    .st-nav { margin: 0; position: sticky; top: 90px; display: flex; flex-direction: column; gap: 2px; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 8px; }
    .st-nav a { display: flex; align-items: center; gap: 10px; min-height: 44px; padding: 0 12px; border-radius: 8px; color: #374151; font-size: 14px; font-weight: 500; text-decoration: none; }
    .st-nav a:hover { background: #f0f7ec; color: #2e6417; }
    .st-nav .material-icons { font-size: 20px; color: #2e6417; }
    .st-main { display: flex; flex-direction: column; gap: 18px; min-width: 0; }
    .st-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 22px 24px; scroll-margin-top: 90px; }
    .st-card > h2 { font-size: 20px; font-weight: 700; color: #111827; }
    .st-card > .sub { font-size: 14px; color: #4b5563; margin-top: 4px; }
    .st-row { display: flex; align-items: center; gap: 16px; padding: 16px 0; border-bottom: 1px solid #f3f4f6; }
    .st-row:last-child { border-bottom: none; padding-bottom: 0; }
    .st-row .txt { flex: 1; min-width: 0; }
    .st-row .txt strong { display: block; font-size: 14.5px; font-weight: 600; color: #111827; }
    .st-row .txt span { display: block; font-size: 13.5px; color: #4b5563; margin-top: 2px; overflow-wrap: anywhere; }
    .st-form { display: flex; flex-direction: column; gap: 14px; padding: 4px 0 16px; border-bottom: 1px solid #f3f4f6; }
    .st-form[hidden] { display: none; }
    .st-form .actions { display: flex; gap: 10px; justify-content: flex-end; }
    .st-switches { display: flex; flex-direction: column; gap: 10px; margin-top: 16px; }
    .st-danger { border-color: #fecaca; }
    .st-blocker { margin-top: 10px; padding: 12px 14px; border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 13.5px; line-height: 1.5; }
    .st-blocker a { color: #92400e; font-weight: 600; }
    @media (max-width: 860px) {
      .st-layout { grid-template-columns: 1fr; }
      .st-nav { position: static; flex-direction: row; overflow-x: auto; }
      .st-nav a { white-space: nowrap; }
    }
    @media (max-width: 560px) {
      .st-row { flex-wrap: wrap; }
      .st-card { padding: 18px; }
    }
  </style>
@endpush

@php
  $emailErrors = $errors->getBag('email');
  $passwordErrors = $errors->getBag('password');
  $privacyErrors = $errors->getBag('privacy');
  $deleteErrors = $errors->getBag('delete');
@endphp

@section('content')
<div class="pf-page">
  <h1 style="font-size: 26px; font-weight: 700; color: #111827; margin-bottom: 18px;">Settings</h1>

  @if(session('success'))
    <div class="pf-alert success" role="status">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="pf-alert error" role="alert">{{ session('error') }}</div>
  @endif

  <div class="st-layout">
    <nav class="st-nav" aria-label="Settings sections">
      <a href="#account"><span class="material-icons">manage_accounts</span> Account</a>
      <a href="#privacy"><span class="material-icons">visibility</span> Privacy</a>
      <a href="#actions"><span class="material-icons">logout</span> Account actions</a>
    </nav>

    <div class="st-main">
      {{-- Account --}}
      <section class="st-card" id="account" aria-labelledby="account-title">
        <h2 id="account-title">Account</h2>
        <p class="sub">How you sign in to XI. Your name, photo and bio are on <a href="{{ $user->profileUrl() }}" style="color: #2e6417; font-weight: 600;">your profile</a>.</p>

        <div class="st-row">
          <div class="txt"><strong>Email address</strong><span>{{ $user->email }}</span></div>
          <button type="button" class="pf-btn muted sm" data-toggle-form="email-form" aria-expanded="{{ $emailErrors->any() ? 'true' : 'false' }}" aria-controls="email-form">Change</button>
        </div>
        <form method="POST" action="{{ route('settings.email') }}" class="st-form" id="email-form" @unless($emailErrors->any()) hidden @endunless>
          @csrf
          @method('PUT')
          <div class="pf-fields">
            <label class="pf-field">New email address
              <input type="email" name="email" class="pf-input" required maxlength="255" value="{{ $emailErrors->any() ? old('email') : '' }}" autocomplete="email">
              @if($emailErrors->has('email')) <span class="pf-error">{{ $emailErrors->first('email') }}</span> @endif
            </label>
            <label class="pf-field">Current password
              <input type="password" name="current_password" class="pf-input" required autocomplete="current-password">
              @if($emailErrors->has('current_password')) <span class="pf-error">{{ $emailErrors->first('current_password') }}</span> @endif
            </label>
          </div>
          <div class="actions">
            <button type="button" class="pf-btn muted sm" data-toggle-form="email-form">Cancel</button>
            <button type="submit" class="pf-btn primary sm">Save email</button>
          </div>
        </form>

        <div class="st-row">
          <div class="txt"><strong>Username</strong><span>{{ '@' . $user->username }} · {{ $user->profileUrl() }}</span></div>
          <a href="{{ $user->profileUrl() }}?edit=1" class="pf-btn muted sm">Change</a>
        </div>

        <div class="st-row">
          <div class="txt"><strong>Password</strong><span>At least 8 characters.</span></div>
          <button type="button" class="pf-btn muted sm" data-toggle-form="password-form" aria-expanded="{{ $passwordErrors->any() ? 'true' : 'false' }}" aria-controls="password-form">Change</button>
        </div>
        <form method="POST" action="{{ route('settings.password') }}" class="st-form" id="password-form" @unless($passwordErrors->any()) hidden @endunless>
          @csrf
          @method('PUT')
          <label class="pf-field">Current password
            <input type="password" name="current_password" class="pf-input" required autocomplete="current-password">
            @if($passwordErrors->has('current_password')) <span class="pf-error">{{ $passwordErrors->first('current_password') }}</span> @endif
          </label>
          <div class="pf-fields">
            <label class="pf-field">New password
              <input type="password" name="password" class="pf-input" required minlength="8" autocomplete="new-password">
              @if($passwordErrors->has('password')) <span class="pf-error">{{ $passwordErrors->first('password') }}</span> @endif
            </label>
            <label class="pf-field">Confirm new password
              <input type="password" name="password_confirmation" class="pf-input" required minlength="8" autocomplete="new-password">
            </label>
          </div>
          <div class="actions">
            <button type="button" class="pf-btn muted sm" data-toggle-form="password-form">Cancel</button>
            <button type="submit" class="pf-btn primary sm">Update password</button>
          </div>
        </form>
      </section>

      {{-- Privacy --}}
      <section class="st-card" id="privacy" aria-labelledby="privacy-title">
        <h2 id="privacy-title">Privacy</h2>
        <p class="sub">Choose what other XI members can see on your profile.</p>

        <form method="POST" action="{{ route('settings.privacy') }}">
          @csrf
          @method('PUT')
          <div class="st-switches">
            <label class="pf-switch-row">
              <span class="txt">
                <strong>Show WhatsApp button on my profile</strong>
                <span>
                  @if($user->whatsapp_number)
                    Visitors can message {{ $user->whatsapp_number }}. When off, only you can see your number.
                  @else
                    Add your WhatsApp number in <a href="{{ $user->profileUrl() }}?edit=1" style="color: #2e6417; font-weight: 600;">Edit profile</a> first.
                  @endif
                </span>
              </span>
              <span class="pf-switch">
                <input type="checkbox" name="whatsapp_visible" value="1" @checked($user->whatsapp_visible) @disabled(! $user->whatsapp_number && ! $user->whatsapp_visible)>
                <span></span>
              </span>
            </label>
            @if($privacyErrors->has('whatsapp_visible')) <span class="pf-error">{{ $privacyErrors->first('whatsapp_visible') }}</span> @endif

            <label class="pf-switch-row">
              <span class="txt">
                <strong>Show my district and state</strong>
                <span>Shown under your name{{ $user->locationLabel() ? ', e.g. ' . $user->locationLabel() : '' }}.</span>
              </span>
              <span class="pf-switch">
                <input type="checkbox" name="show_location" value="1" @checked($user->show_location)>
                <span></span>
              </span>
            </label>

            <label class="pf-switch-row">
              <span class="txt">
                <strong>Suggest me in "Players near you"</strong>
                <span>Lets players and managers in your state find you. Needs your location to be shown.</span>
              </span>
              <span class="pf-switch">
                <input type="checkbox" name="discoverable" value="1" @checked($user->discoverable)>
                <span></span>
              </span>
            </label>
          </div>
          <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
            <button type="submit" class="pf-btn primary sm">Save privacy settings</button>
          </div>
        </form>
      </section>

      {{-- Account actions --}}
      <section class="st-card st-danger" id="actions" aria-labelledby="actions-title">
        <h2 id="actions-title">Account actions</h2>

        <div class="st-row">
          <div class="txt"><strong>Log out</strong><span>Sign out of XI on this device.</span></div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="pf-btn muted sm"><span class="material-icons" style="font-size: 18px;">logout</span> Log out</button>
          </form>
        </div>

        <div class="st-row" style="align-items: flex-start;">
          <div class="txt">
            <strong>Delete account</strong>
            <span>Removes your profile and unlinks your player card. Past match results stay on record.</span>
            @if($blockers->isNotEmpty())
              @php
                $teams = $blockers->where('type', 'team')->pluck('name');
                $leagueNames = $blockers->where('type', 'league')->pluck('name');
                $parts = array_filter([
                    $teams->isNotEmpty() ? 'manage ' . $teams->join(', ', ' and ') : null,
                    $leagueNames->isNotEmpty() ? 'run ' . $leagueNames->join(', ', ' and ') : null,
                ]);
              @endphp
              <div class="st-blocker" role="note">
                You {{ implode(' and ', $parts) }}. Delete {{ $blockers->count() > 1 ? 'them' : 'it' }} first, from
                @if($teams->isNotEmpty())<a href="{{ route('teams.my') }}">My Team</a>@endif{{ $teams->isNotEmpty() && $leagueNames->isNotEmpty() ? ' and ' : '' }}@if($leagueNames->isNotEmpty())<a href="{{ route('leagues.index') }}">Leagues</a>@endif.
              </div>
            @endif
          </div>
          @if($blockers->isEmpty())
            <button type="button" class="pf-btn danger sm" data-open-modal="delete-account">Delete account</button>
          @else
            <button type="button" class="pf-btn danger sm" disabled aria-disabled="true" style="opacity: 0.5; cursor: not-allowed;">Delete account</button>
          @endif
        </div>
      </section>
    </div>
  </div>
</div>

@if($blockers->isEmpty())
  <dialog class="pf-modal narrow" id="delete-account" aria-labelledby="delete-title" @if($deleteErrors->any()) data-auto-open @endif>
    <form method="POST" action="{{ route('settings.destroy') }}" class="pf-modal-form">
      @csrf
      @method('DELETE')
      <div class="pf-modal-head">
        <h3 id="delete-title">Delete your account?</h3>
        <button type="button" class="pf-icon-btn" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
      </div>
      <div class="pf-modal-body" style="gap: 14px;">
        <p style="font-size: 14px; color: #374151; line-height: 1.5;">This cannot be undone. Your profile, photos and referee profile are removed. Your player card stays in your squads as an unlinked player, so past results do not change.</p>
        <label class="pf-field">Enter your password to confirm
          <input type="password" name="password" class="pf-input" required autocomplete="current-password">
          @if($deleteErrors->has('password')) <span class="pf-error">{{ $deleteErrors->first('password') }}</span> @endif
        </label>
      </div>
      <div class="pf-modal-foot">
        <button type="button" class="pf-btn muted" data-close-modal>Cancel</button>
        <button type="submit" class="pf-btn danger">Delete account</button>
      </div>
    </form>
  </dialog>
@endif
@endsection

@push('scripts')
  @include('profiles.partials.scripts')
  <script>
    document.querySelectorAll('[data-toggle-form]').forEach((button) => {
      button.addEventListener('click', () => {
        const form = document.getElementById(button.dataset.toggleForm);
        form.hidden = ! form.hidden;
        document.querySelectorAll('[aria-controls="' + form.id + '"]').forEach((b) => b.setAttribute('aria-expanded', form.hidden ? 'false' : 'true'));
        if (! form.hidden) form.querySelector('input:not([type=hidden])')?.focus();
      });
    });
  </script>
@endpush
