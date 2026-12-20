{{-- One team in the admin console, with the profile info an admin needs before deciding. --}}
<div class="row">
  <div class="row-main">
    <div class="lg-crest sm" style="flex-shrink: 0;">
      <span class="cloud"></span>
      @if($team->crest)
        <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($team->crest) }}" alt="{{ $team->name }}">
      @endif
    </div>
    <div style="min-width: 0;">
      <div class="row-title">
        @isset($position) <span class="badge blue" style="margin-right: 4px;">#{{ $position }}</span> @endisset
        <a href="{{ route('teams.show', $team) }}" target="_blank" rel="noopener">{{ $team->name }}</a>
      </div>
      <p class="meta">
        {{ $team->district }}, {{ $team->state }} •
        {{ $team->squad_count ?? 0 }} {{ Str::plural('player', $team->squad_count ?? 0) }} •
        Record {{ $team->wins }}W {{ $team->draws }}D {{ $team->losses }}L
        @if(!empty($showSource) && $team->pivot->source)
          • via {{ $team->pivot->source === 'code' ? 'join code' : 'request' }}
        @endif
      </p>
      <p class="meta">
        @if($team->whatsapp_number)
          <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $team->whatsapp_number) }}" target="_blank" rel="noopener" style="color: #2e6417; font-weight: 600;">WhatsApp</a>
        @endif
        @if($team->telegram_handle)
          @if($team->whatsapp_number) • @endif
          <a href="https://t.me/{{ ltrim($team->telegram_handle, '@') }}" target="_blank" rel="noopener" style="color: #2e6417; font-weight: 600;">Telegram</a>
        @endif
        @if($team->pivot->created_at)
          • {{ $team->pivot->created_at->diffForHumans() }}
        @endif
      </p>
    </div>
  </div>

  <div class="row-actions">
    @foreach(($actions ?? []) as $action)
      <form method="POST" action="{{ $action['url'] }}" @if(!empty($action['confirm'])) onsubmit="return confirm(@js($action['confirm']));" @endif>
        @csrf
        @method($action['method'])
        <button type="submit" class="btn {{ $action['class'] }}" @disabled(!empty($action['disabled'])) @if(!empty($action['title'])) title="{{ $action['title'] }}" @endif>{{ $action['label'] }}</button>
      </form>
    @endforeach
  </div>
</div>
