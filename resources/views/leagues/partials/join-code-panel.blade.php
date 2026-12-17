{{-- Admin-only: current join code, copy button and regenerate. --}}
<section class="panel">
  <h2><span class="material-icons">vpn_key</span> Invite Code</h2>
  <p class="panel-sub">
    Teams that enter this code join instantly while slots are free. When the league is full they go into the priority queue.
  </p>

  <div class="code-box">
    <code id="joinCode">{{ $league->join_code }}</code>
    <button type="button" class="btn btn-green" id="copyCodeBtn" data-code="{{ $league->join_code }}">
      <span class="material-icons">content_copy</span>
      Copy
    </button>
  </div>

  <form method="POST" action="{{ route('leagues.code.regenerate', $league) }}"
        onsubmit="return confirm('Regenerate the join code? The current code stops working immediately.');">
    @csrf
    <button type="submit" class="btn btn-light btn-block">
      <span class="material-icons">autorenew</span>
      Regenerate Code
    </button>
  </form>
  <p class="meta" style="margin-top: 8px;">Code leaked? Regenerate it. Teams already in the league are not affected.</p>
</section>

@push('scripts')
<script>
  (function () {
    const btn = document.getElementById('copyCodeBtn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      const code = btn.dataset.code;
      try {
        await navigator.clipboard.writeText(code);
      } catch (e) {
        const tmp = document.createElement('textarea');
        tmp.value = code;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
      }
      const original = btn.innerHTML;
      btn.innerHTML = '<span class="material-icons">check</span> Copied';
      setTimeout(() => { btn.innerHTML = original; }, 1600);
    });
  })();
</script>
@endpush
