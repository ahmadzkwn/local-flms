{{-- Profile pages: pop-ups, Activity filter chips and "Copy link". --}}
<script>
  (function () {
    function open(dialog) { if (dialog && typeof dialog.showModal === 'function' && !dialog.open) { dialog.showModal(); } }

    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
      trigger.addEventListener('click', function () { open(document.getElementById(trigger.dataset.openModal)); });
    });

    document.querySelectorAll('dialog.pf-modal').forEach(function (dialog) {
      dialog.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
      });
      // Click on the dimmed backdrop closes the pop-up.
      dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
      if (dialog.hasAttribute('data-auto-open')) { open(dialog); }
    });

    // Activity filter chips: one panel visible at a time.
    document.querySelectorAll('[data-tabgroup]').forEach(function (group) {
      var tabs = group.querySelectorAll('[data-tab]');
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          tabs.forEach(function (other) { other.setAttribute('aria-selected', other === tab ? 'true' : 'false'); });
          group.querySelectorAll('[data-panel]').forEach(function (panel) {
            panel.hidden = panel.dataset.panel !== tab.dataset.tab;
          });
        });
      });
    });

    document.querySelectorAll('[data-copy-link]').forEach(function (button) {
      button.addEventListener('click', function () {
        var label = button.querySelector('.label');
        var done = function () { if (label) { label.textContent = 'Link copied'; } };
        if (navigator.clipboard) {
          navigator.clipboard.writeText(button.dataset.copyLink).then(done, function () { window.prompt('Copy this link:', button.dataset.copyLink); });
        } else {
          window.prompt('Copy this link:', button.dataset.copyLink);
        }
      });
    });
  })();
</script>
