{{-- League crest: uploaded logo, or the sky + hills placeholder from the mockup. --}}
<div class="lg-crest {{ $size ?? '' }}">
  <span class="cloud"></span>
  @if($league->logo)
    <img src="{{ asset('storage/' . $league->logo) }}" alt="{{ $league->name }}">
  @endif
</div>
