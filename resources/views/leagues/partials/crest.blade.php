{{-- League crest: uploaded logo, or the sky + hills placeholder from the mockup. --}}
<div class="lg-crest {{ $size ?? '' }}">
  <span class="cloud"></span>
  @if($league->logo)
    <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($league->logo) }}" alt="{{ $league->name }}">
  @endif
</div>
