{{-- Shared pop-up behaviour: [data-open-modal="id"] opens <dialog id="id">; backdrop click, Esc or [data-close-modal] closes it. --}}
<script>
  (function () {
    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        const dialog = document.getElementById(trigger.dataset.openModal);
        if (dialog && typeof dialog.showModal === 'function') { dialog.showModal(); }
      });
    });

    document.querySelectorAll('dialog.xi-modal').forEach(function (dialog) {
      // Click on the dark backdrop closes it
      dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
      });
      dialog.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
      });
    });
  })();
</script>
