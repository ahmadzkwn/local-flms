<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login to XI</title>
  <link rel="icon" type="image/png" href="{{ asset('images/XI.png') }}">
  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', sans-serif;
      margin: 0;
      padding: 20px;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background-image: linear-gradient(rgba(0, 0, 0, 0.55), rgba(0, 0, 0, 0.55)), url('{{ asset('images/bg.jpg') }}');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }

    /* Main White Split Container */
    .login-container {
      display: flex;
      width: 100%;
      max-width: 960px;
      min-height: 520px;
      background-color: #ffffff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
    }

    /* Left Side: Slideshow */
    .slideshow-container {
      flex: 1.1;
      position: relative;
      background-color: #111;
      overflow: hidden;
    }

    /* Every slide fills the same fixed frame, whatever the photo's shape (portrait photos are cropped, not stretched). */
    .slide {
      display: none;
      position: absolute;
      inset: 0;
    }

    .slide img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      object-position: center 35%;
      display: block;
    }

    /* Next & previous buttons */
    .prev, .next {
      cursor: pointer;
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      padding: 14px;
      color: white;
      font-weight: bold;
      font-size: 18px;
      background-color: rgba(0, 0, 0, 0.35);
      border: none;
      user-select: none;
      transition: background-color 0.3s;
      z-index: 2;
    }

    .next { right: 0; border-radius: 4px 0 0 4px; }
    .prev { left: 0; border-radius: 0 4px 4px 0; }
    .prev:hover, .next:hover { background-color: rgba(0, 0, 0, 0.75); }

    /* Caption & Dots Overlay */
    .slide-overlay {
      position: absolute;
      bottom: 0;
      width: 100%;
      padding: 24px 16px 28px;
      background: linear-gradient(transparent, rgba(0, 0, 0, 0.75));
      text-align: center;
    }

    .caption {
      color: #fff;
      font-size: 15px;
      font-weight: 500;
      margin-bottom: 10px;
    }

    .dots {
      text-align: center;
    }

    .dot {
      cursor: pointer;
      height: 9px;
      width: 9px;
      margin: 0 4px;
      background-color: rgba(255, 255, 255, 0.5);
      border-radius: 50%;
      display: inline-block;
      transition: background-color 0.3s, transform 0.2s;
    }

    .active, .dot:hover {
      background-color: #ffffff;
      transform: scale(1.15);
    }

    .fade {
      animation: fadeEffect 0.8s;
    }

    @keyframes fadeEffect {
      from { opacity: 0.4; }
      to { opacity: 1; }
    }

    /* Right Side: Login Form */
    .login-form-section {
      flex: 1;
      padding: 44px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .login-header {
      margin-bottom: 24px;
    }

    .login-header h1 {
      margin: 0 0 8px;
      font-size: 26px;
      font-weight: 700;
      color: #111827;
    }

    .login-header p {
      margin: 0;
      font-size: 14px;
      color: #6b7280;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #374151;
      margin-bottom: 6px;
    }

    .form-group input {
      width: 100%;
      padding: 11px 14px;
      font-family: inherit;
      font-size: 14px;
      color: #111827;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
    }

    .form-group input:focus {
      border-color: #2e6417;
      box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.15);
    }

    .error-text {
      color: #dc2626;
      font-size: 12.5px;
      margin: 6px 0 0;
    }

    .form-actions {
      display: flex;
      justify-content: flex-end;
      margin-top: -6px;
      margin-bottom: 20px;
    }

    .forgot-password {
      font-size: 13px;
      font-weight: 500;
      color: #2e6417;
      text-decoration: none;
    }

    .forgot-password:hover {
      text-decoration: underline;
    }

    .btn-login {
      width: 100%;
      padding: 12px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 600;
      color: #ffffff;
      background-color: #2e6417;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .btn-login:hover {
      background-color: #234d11;
    }

    .divider {
      display: flex;
      align-items: center;
      text-align: center;
      margin: 18px 0;
      color: #9ca3af;
      font-size: 12.5px;
    }

    .divider::before,
    .divider::after {
      content: '';
      flex: 1;
      border-bottom: 1px solid #e5e7eb;
    }

    .divider span {
      padding: 0 10px;
    }

    .btn-register {
      display: block;
      width: 100%;
      padding: 11px;
      text-align: center;
      font-family: inherit;
      font-size: 14px;
      font-weight: 600;
      color: #2e6417;
      background-color: #f0f7ec;
      border: 1px solid #c6e0b8;
      border-radius: 8px;
      text-decoration: none;
      transition: background-color 0.2s, border-color 0.2s;
    }

    .btn-register:hover {
      background-color: #e2f0da;
      border-color: #2e6417;
    }

    /* Responsive stacking for mobile/tablet */
    @media (max-width: 768px) {
      .login-container {
        flex-direction: column;
        max-width: 460px;
      }

      .slideshow-container {
        height: 240px;
        flex: none;
      }

      .login-form-section {
        padding: 32px 24px;
      }
    }
  </style>
  <script>
    // Back/forward cache: if the browser restores this page from memory (e.g. Back after
    // logging out or in), reload it so the server decides what is shown.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) { window.location.reload(); }
    });
  </script>
</head>
<body>

  <div class="login-container">
    <!-- Left Side: Slideshow -->
    <div class="slideshow-container">
      <div class="slide fade">
        <img src="{{ asset('images/slideshow/slideshow1.jpg') }}" alt="Two players chasing the ball during a match, with the referee behind them">
        <div class="slide-overlay">
          <div class="caption">Challenge Local Teams to Friendlies</div>
        </div>
      </div>

      <div class="slide fade">
        <img src="{{ asset('images/slideshow/slideshow2.jpg') }}" alt="A squad in matching blue kit at a training session">
        <div class="slide-overlay">
          <div class="caption">Build and Manage Your Squad</div>
        </div>
      </div>

      <div class="slide fade">
        <img src="{{ asset('images/slideshow/slideshow3.jpg') }}" alt="A team celebrating as they lift a trophy">
        <div class="slide-overlay">
          <div class="caption">Compete in Local Leagues</div>
        </div>
      </div>

      <div class="slide fade">
        <img src="{{ asset('images/slideshow/slideshow4.jpg') }}" alt="Three match officials standing with the two team captains">
        <div class="slide-overlay">
          <div class="caption">Book Verified Referees</div>
        </div>
      </div>

      <button type="button" class="prev" onclick="changeSlide(-1)">&#10094;</button>
      <button type="button" class="next" onclick="changeSlide(1)">&#10095;</button>

      <!-- Dots positioned inside bottom of slideshow -->
      <div class="dots" style="position: absolute; bottom: 10px; width: 100%; z-index: 2;">
        <span class="dot" onclick="goToSlide(0)"></span>
        <span class="dot" onclick="goToSlide(1)"></span>
        <span class="dot" onclick="goToSlide(2)"></span>
        <span class="dot" onclick="goToSlide(3)"></span>
      </div>
    </div>

    <!-- Right Side: Login Form -->
    <div class="login-form-section">
      <div class="login-header">
        <h1>Login to XI</h1>
        <p>Enter your credentials to access your account</p>
      </div>

      @if(session('success'))
        <p role="status" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 8px; padding: 10px 14px; font-size: 14px; margin-bottom: 16px;">{{ session('success') }}</p>
      @endif

      <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus>
          @error('email')
            <p class="error-text">{{ $message }}</p>
          @enderror
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>

        <div class="form-actions">
          <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="forgot-password">
            Forgot password?
          </a>
        </div>

        <button type="submit" class="btn-login">Log In</button>
      </form>

      <div class="divider"><span>New to XI?</span></div>

      <a href="{{ route('register') }}" class="btn-register">Create an Account</a>
    </div>
  </div>

  <script>
    let currentIndex = 0;
    let slideTimer;
    const slides = document.querySelectorAll(".slide");
    const dots = document.querySelectorAll(".dot");

    function showSlide(index) {
      if (index >= slides.length) currentIndex = 0;
      else if (index < 0) currentIndex = slides.length - 1;
      else currentIndex = index;

      slides.forEach(slide => slide.style.display = "none");
      dots.forEach(dot => dot.classList.remove("active"));

      slides[currentIndex].style.display = "block";
      dots[currentIndex].classList.add("active");
    }

    function changeSlide(step) {
      showSlide(currentIndex + step);
      resetTimer();
    }

    function goToSlide(index) {
      showSlide(index);
      resetTimer();
    }

    function resetTimer() {
      clearInterval(slideTimer);
      slideTimer = setInterval(() => showSlide(currentIndex + 1), 4000);
    }

    showSlide(currentIndex);
    resetTimer();
  </script>

</body>
</html>