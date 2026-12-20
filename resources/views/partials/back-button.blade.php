{{--
  Shared "Back to ..." button (styles: .xi-back-btn in layouts/app).
  $href: where it goes. $label: e.g. "Back to Teams".
--}}
<a href="{{ $href }}" class="xi-back-btn">
  <span class="material-icons" aria-hidden="true">arrow_back</span>
  {{ $label }}
</a>
