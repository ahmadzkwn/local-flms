{{--
  Round referee photo, or initials when there is none.
  $user: User; $size: '' | 'sm' | 'lg'
--}}
@php
  $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
@endphp
<span class="rf-avatar {{ $size ?? '' }}" aria-hidden="true">
  @if($user->avatar)
    <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($user->avatar) }}" alt="">
  @else
    {{ $initials ?: '?' }}
  @endif
</span>
