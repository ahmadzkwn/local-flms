{{--
  A change request on a verified friendly result.
  $item: completed fixture with correction, homeTeam, awayTeam, goals.player; $incoming: the viewer answers it.
--}}
@php
  $change = $item->correction;
  $players = $item->homeTeam->players->concat($item->awayTeam->players)->keyBy('id');
  $newScorers = collect($change['home_goals'] ?? [])->union(collect($change['away_goals'] ?? []))
      ->map(fn ($goals, $id) => ($players[$id]->full_name ?? 'Player') . ($goals > 1 ? ' (' . $goals . ')' : ''));
@endphp
<div class="fixture-row" style="background: #ffffff; align-items: flex-start;">
  <div style="min-width: 0;">
    <strong style="font-size: 14px;">{{ $item->homeTeam->name }} {{ $item->home_score }} - {{ $item->away_score }} {{ $item->awayTeam->name }}</strong>
    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $item->match_date->format('d M Y') }} • asked by {{ $item->correctionByTeam?->name }}</p>
    @if($change['type'] === 'delete')
      <p style="font-size: 13px; color: #991b1b; margin-top: 6px; font-weight: 600;">Delete this result</p>
      @if(! empty($change['reason']))
        <p style="font-size: 12.5px; color: #4b5563;">“{{ $change['reason'] }}”</p>
      @endif
    @else
      <p style="font-size: 13px; color: #1d440c; margin-top: 6px; font-weight: 600;">
        Change to {{ $change['home_score'] }} - {{ $change['away_score'] }}
      </p>
      @if($newScorers->isNotEmpty())
        <p class="scorers-line">⚽ {{ $newScorers->join(', ') }}</p>
      @endif
    @endif
  </div>
  @if($incoming)
    <div style="display: flex; gap: 6px; flex-shrink: 0;">
      <form method="POST" action="{{ route('friendlies.correction.accept', $item) }}"
            @if($change['type'] === 'delete') onsubmit="return confirm('Delete this result for both teams?');" @endif>
        @csrf
        @method('PATCH')
        <button type="submit" class="btn-green">Accept</button>
      </form>
      <form method="POST" action="{{ route('friendlies.correction.decline', $item) }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn-red">Decline</button>
      </form>
    </div>
  @else
    <form method="POST" action="{{ route('friendlies.correction.cancel', $item) }}" style="flex-shrink: 0;">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn-red">Cancel request</button>
    </form>
  @endif
</div>
