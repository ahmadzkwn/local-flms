{{-- Shared behaviour for the Referees pages: pop-ups, Request buttons, scroll row, form toggles. --}}
<script>
  (function () {
    function open(dialog) { if (dialog && typeof dialog.showModal === 'function' && !dialog.open) { dialog.showModal(); } }

    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
      trigger.addEventListener('click', function () { open(document.getElementById(trigger.dataset.openModal)); });
    });

    document.querySelectorAll('dialog.xi-modal').forEach(function (dialog) {
      dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
      dialog.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () { dialog.close(); });
      });
      if (dialog.hasAttribute('data-reopen')) { open(dialog); }
    });

    // Request buttons on cards / profile: fill in the referee, then open the shared pop-up
    const requestModal = document.getElementById('request-modal');
    document.querySelectorAll('[data-request-referee]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!requestModal) { return; }
        document.getElementById('request-referee-id').value = btn.dataset.requestReferee;
        document.getElementById('request-referee-name').textContent = btn.dataset.refereeName;
        const nameInput = document.getElementById('request-referee-name-input');
        if (nameInput) { nameInput.value = btn.dataset.refereeName; }
        open(requestModal);
      });
    });

    // "Hiring for" selector reloads the directory for that match
    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
      select.addEventListener('change', function () { select.form.submit(); });
    });

    // Horizontal scroll row arrows
    document.querySelectorAll('.carousel').forEach(function (carousel) {
      const track = carousel.querySelector('.carousel-track');
      const prev = carousel.querySelector('.carousel-arrow.prev');
      const next = carousel.querySelector('.carousel-arrow.next');
      if (!track || !prev || !next) { return; }

      function update() {
        prev.hidden = track.scrollLeft <= 4;
        next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      }
      function step(direction) {
        const card = track.querySelector('.rf-card');
        const width = card ? card.getBoundingClientRect().width + 22 : track.clientWidth / 2;
        track.scrollBy({ left: direction * width * 2, behavior: 'smooth' });
      }
      prev.addEventListener('click', function () { step(-1); });
      next.addEventListener('click', function () { step(1); });
      track.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      update();
    });

    // Registration / edit form: certificate upload only for certified classes
    document.querySelectorAll('[data-class-select]').forEach(function (select) {
      const form = select.closest('form');
      const certField = form.querySelector('[data-certificate-field]');
      function toggle() {
        if (!certField) { return; }
        const uncertified = select.value === 'Uncertified';
        certField.hidden = uncertified;
        const input = certField.querySelector('input[type="file"]');
        if (input) { input.disabled = uncertified; }
      }
      select.addEventListener('change', toggle);
      toggle();
    });
  })();
</script>
