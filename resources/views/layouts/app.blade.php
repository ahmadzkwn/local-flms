<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'XI - Football Management')</title>
  <link rel="icon" type="image/png" href="{{ asset('images/XI.png') }}">

  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Google Material Icons (Filled) -->
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      background-color: #ffffff;
      color: #111827;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Top Header Bar */
    .topbar {
      height: 68px;
      background-color: #2e6417;
      padding: 0 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 50;
    }

    .brand-logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }

    .brand-logo img {
      height: 70px;
      width: auto;
      object-fit: contain;
      display: block;
    }

    .topbar-right {
      display: flex;
      align-items: center;
      gap: 22px;
    }

    /* Pill Search Bar */
    .search-box {
      position: relative;
      display: flex;
      align-items: center;
      background-color: #63b328;
      border-radius: 9999px;
      padding: 0 16px;
      width: 270px;
      height: 38px;
      transition: background-color 0.2s, box-shadow 0.2s;
    }

    .search-box:focus-within {
      background-color: #6ec230;
      box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.35);
    }

    .search-box input {
      width: 100%;
      background: transparent;
      border: none;
      outline: none;
      font-family: inherit;
      font-size: 14px;
      font-weight: 500;
      color: #1d440c;
    }

    .search-box input::placeholder {
      color: #255210;
      opacity: 0.9;
    }

    .search-box button {
      background: none;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #255210;
      padding: 0;
      margin-left: 6px;
    }

    .search-box .material-icons {
      font-size: 20px;
    }

    /* Notification Bell */
    .icon-btn {
      background: none;
      border: none;
      color: #ffffff;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      padding: 4px;
      border-radius: 50%;
      transition: background-color 0.2s;
    }

    .icon-btn:hover {
      background-color: rgba(255, 255, 255, 0.12);
    }

    .icon-btn .material-icons {
      font-size: 26px;
    }

    /* Profile Avatar & Dropdown */
    .profile-menu {
      position: relative;
    }

    .avatar-btn {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      overflow: hidden;
      border: 2px solid rgba(255, 255, 255, 0.25);
      cursor: pointer;
      padding: 0;
      background-color: #468329;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .avatar-btn img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .profile-dropdown {
      display: none;
      position: absolute;
      right: 0;
      top: 54px;
      width: 190px;
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
      padding: 6px 0;
      z-index: 60;
    }

    .profile-dropdown.show {
      display: block;
    }

    .profile-dropdown-header {
      padding: 8px 14px;
      font-size: 13px;
      font-weight: 600;
      color: #111827;
      border-bottom: 1px solid #f3f4f6;
    }

    .profile-dropdown button {
      width: 100%;
      text-align: left;
      background: none;
      border: none;
      padding: 9px 14px;
      font-family: inherit;
      font-size: 13px;
      color: #dc2626;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .profile-dropdown button:hover {
      background-color: #fef2f2;
    }

    .avatar-btn .avatar-initials {
      color: #ffffff;
      font-weight: 700;
      font-size: 15px;
      letter-spacing: 0.5px;
    }

    .profile-dropdown-header small {
      display: block;
      font-weight: 400;
      color: #6b7280;
      margin-top: 2px;
    }

    .profile-dropdown a {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 9px 14px;
      font-size: 13px;
      color: #374151;
      text-decoration: none;
    }

    .profile-dropdown a:hover {
      background-color: #f0f7ec;
    }

    .profile-dropdown form {
      border-top: 1px solid #f3f4f6;
      margin-top: 4px;
      padding-top: 4px;
    }

    /* Main App Body */
    .app-wrapper {
      display: flex;
      flex: 1;
    }

    /* Sticky Left Vertical Sidebar */
    .sidebar {
      width: 96px;
      flex-shrink: 0;
      position: sticky;
      top: 68px;
      height: calc(100vh - 68px);
      align-self: flex-start;
      overflow-y: auto;
      background-color: #ffffff;
      border-right: 1px solid #3f7028;
      padding: 22px 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 22px;
    }

    .nav-item {
      width: 76px;
      padding: 8px 4px;
      border-radius: 10px;
      text-decoration: none;
      color: #2e6417;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
      transition: background-color 0.2s, transform 0.15s;
    }

    .nav-item:hover {
      background-color: #f0f7ec;
    }

    .nav-item.active {
      background-color: #e6f2df;
      font-weight: 600;
    }

    .nav-item .material-icons {
      font-size: 34px;
      color: #2e6417;
    }

    .nav-item span.nav-label {
      font-size: 11.5px;
      font-weight: 500;
      color: #2e6417;
      text-align: center;
    }

    .nav-item.active span.nav-label {
      font-weight: 700;
    }

    .nav-icon-wrap {
      position: relative;
      display: inline-flex;
    }

    .nav-badge {
      position: absolute;
      top: -4px;
      right: -10px;
      min-width: 18px;
      height: 18px;
      padding: 0 5px;
      border-radius: 9999px;
      background-color: #dc2626;
      color: #ffffff;
      font-size: 11px;
      font-weight: 700;
      line-height: 18px;
      text-align: center;
    }

    /* Main Content Area */
    .main-content {
      flex: 1;
      padding: 32px 40px;
      background-color: #ffffff;
      overflow-x: auto;
    }

    /* Shared "Back to ..." button (partials/back-button) */
    .xi-back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      min-height: 44px;
      padding: 0 20px 0 14px;
      margin-bottom: 18px;
      border-radius: 9999px;
      background-color: #ffffff;
      border: 1.5px solid #c6e0b8;
      color: #2e6417;
      font-size: 15px;
      font-weight: 600;
      text-decoration: none;
      transition: background-color 0.2s, border-color 0.2s;
    }

    .xi-back-btn:hover {
      background-color: #f0f7ec;
      border-color: #2e6417;
    }

    .xi-back-btn .material-icons {
      font-size: 20px;
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
      .topbar {
        padding: 0 16px;
      }

      .search-box {
        width: 165px;
      }

      .sidebar {
        width: 74px;
      }

      .nav-item {
        width: 64px;
      }

      .nav-item .material-icons {
        font-size: 28px;
      }

      .main-content {
        padding: 20px;
      }
    }
  </style>

  @stack('styles')
  <script>
    // Back/forward cache: if the browser restores this page from memory (e.g. Back after
    // logging out or in), reload it so the server decides what is shown.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) { window.location.reload(); }
    });
  </script>
</head>
<body>

  <!-- Top Navigation Bar -->
  <header class="topbar">
    <a href="{{ Route::has('home') ? route('home') : url('/home') }}" class="brand-logo">
      <img src="{{ asset('images/XI.png') }}" alt="XI Logo">
    </a>

    <div class="topbar-right">
      <!-- Search Bar -->
      <form action="{{ url()->current() }}" method="GET" class="search-box">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search...">
        <button type="submit" aria-label="Search">
          <span class="material-icons">search</span>
        </button>
      </form>

      <!-- Notification Icon -->
      <button type="button" class="icon-btn" aria-label="Notifications">
        <span class="material-icons">notifications</span>
      </button>

      <!-- User Profile Avatar -->
      @php $me = auth()->user(); @endphp
      <div class="profile-menu">
        <button type="button" class="avatar-btn" id="avatarToggle" aria-label="User menu" aria-haspopup="true" aria-expanded="false">
          @if($me?->avatarUrl())
            <img src="{{ $me->avatarUrl() }}" alt="" onerror="this.replaceWith(Object.assign(document.createElement('span'), {className: 'avatar-initials', textContent: '{{ $me->initials() }}'}))">
          @else
            <span class="avatar-initials">{{ $me?->initials() ?? 'XI' }}</span>
          @endif
        </button>

        <div class="profile-dropdown" id="profileDropdown">
          <div class="profile-dropdown-header">
            {{ $me->name ?? 'XI member' }}
            @if($me?->username)<small>{{ '@' . $me->username }}</small>@endif
          </div>
          @if($me && Route::has('profile.me'))
            <a href="{{ $me->profileUrl() }}"><span class="material-icons" style="font-size: 18px;">person</span> View profile</a>
          @endif
          @if(Route::has('settings.index'))
            <a href="{{ route('settings.index') }}"><span class="material-icons" style="font-size: 18px;">settings</span> Settings</a>
          @endif
          @if(Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit">
                <span class="material-icons" style="font-size: 18px;">logout</span>
                Log Out
              </button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </header>

  <!-- Body Wrapper: Sidebar + Page Content -->
  <div class="app-wrapper">
    <!-- Left Sidebar -->
    <aside class="sidebar">
      <a href="{{ Route::has('home') ? route('home') : url('/home') }}"
         class="nav-item {{ request()->routeIs('home') || request()->is('home') ? 'active' : '' }}">
        <span class="material-icons">home</span>
        <span class="nav-label">Home</span>
      </a>

      <a href="{{ Route::has('teams.index') ? route('teams.index') : url('/teams') }}"
         class="nav-item {{ request()->routeIs('teams.*') || request()->is('teams*', 'my-team*') ? 'active' : '' }}">
        <span class="material-icons">groups</span>
        <span class="nav-label">Teams</span>
      </a>

      <a href="{{ Route::has('leagues.index') ? route('leagues.index') : url('/leagues') }}"
         class="nav-item {{ request()->routeIs('leagues.*') || request()->is('leagues*') ? 'active' : '' }}">
        <span class="nav-icon-wrap">
          <span class="material-icons">emoji_events</span>
          @if(($navLeagueCount ?? 0) > 0)
            <span class="nav-badge" aria-label="{{ $navLeagueCount }} league scores waiting for you">{{ $navLeagueCount }}</span>
          @endif
        </span>
        <span class="nav-label">Leagues</span>
      </a>

      <a href="{{ Route::has('referees.index') ? route('referees.index') : url('/referees') }}"
         class="nav-item {{ request()->routeIs('referees.*') || request()->is('referees*') ? 'active' : '' }}">
        <span class="nav-icon-wrap">
          <span class="material-icons">sports</span>
          @if(($navRefereeCount ?? 0) > 0)
            <span class="nav-badge" aria-label="{{ $navRefereeCount }} officiating requests waiting">{{ $navRefereeCount }}</span>
          @endif
        </span>
        <span class="nav-label">Referees</span>
      </a>

      @if(auth()->user()?->isAdmin())
        <a href="{{ route('admin.verifications.index') }}"
           class="nav-item {{ request()->routeIs('admin.verifications.*') ? 'active' : '' }}">
          <span class="nav-icon-wrap">
            <span class="material-icons">verified_user</span>
            @if(($navVerificationCount ?? 0) > 0)
              <span class="nav-badge" aria-label="{{ $navVerificationCount }} certificates waiting">{{ $navVerificationCount }}</span>
            @endif
          </span>
          <span class="nav-label">Verifications</span>
        </a>
      @endif

      <a href="{{ Route::has('settings.index') ? route('settings.index') : url('/settings') }}"
         class="nav-item {{ request()->routeIs('settings.*') || request()->is('settings*') ? 'active' : '' }}">
        <span class="material-icons">settings</span>
        <span class="nav-label">Settings</span>
      </a>
    </aside>

    <!-- Dynamic Page Content -->
    <main class="main-content">
      @yield('content')
    </main>
  </div>

  <script>
    const avatarToggle = document.getElementById('avatarToggle');
    const profileDropdown = document.getElementById('profileDropdown');

    avatarToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = profileDropdown.classList.toggle('show');
      avatarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
      if (profileDropdown.contains(e.target)) return;
      profileDropdown.classList.remove('show');
      avatarToggle.setAttribute('aria-expanded', 'false');
    });
  </script>

  @stack('scripts')
</body>
</html>