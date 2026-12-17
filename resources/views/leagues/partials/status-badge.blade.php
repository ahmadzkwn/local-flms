@php
  $statusClass = match ($league->status) {
      'open' => 'green',
      'ongoing' => 'blue',
      default => 'gray',
  };
@endphp
<span class="badge {{ $statusClass }}">{{ $league->statusLabel() }}</span>
