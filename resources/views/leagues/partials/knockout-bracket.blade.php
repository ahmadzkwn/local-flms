{{-- Knockout bracket. $bracket from KnockoutProgression::bracket(), $isAdmin shows result links. --}}
@if(empty($bracket))
  <p class="empty">The bracket appears once the league admin generates the draw.</p>
@else
  <div class="bracket">
    @foreach($bracket as $round)
      <div class="bracket-round">
        <h3>{{ $round['label'] }}</h3>
        <div class="bracket-matches">
          @foreach($round['matches'] as $match)
            @php
              $fixture = $match['fixture'];
              $winnerId = $fixture?->winnerId();
            @endphp
            <div class="b-match">
              @foreach(['home', 'away'] as $side)
                @php
                  $team = $match[$side];
                  $score = $fixture && $fixture->isCompleted() ? $fixture->{$side . '_score'} : null;
                @endphp
                <div class="b-side {{ $team && $winnerId === $team->id ? 'win' : '' }} {{ $team ? '' : 'tbd' }}">
                  <span>{{ $team?->name ?? $match[$side . '_label'] ?? 'TBD' }}</span>
                  @if($score !== null)
                    <span class="b-score">{{ $score }}</span>
                  @endif
                </div>
              @endforeach

              @if($match['is_bye'])
                <div class="b-meta">Advances with a BYE</div>
              @elseif($fixture)
                <div class="b-meta">
                  {{ $fixture->match_date->format('D, d M • g:i A') }}
                  @if($fixture->isCompleted() && $fixture->home_score === $fixture->away_score && $fixture->winnerTeam)
                    • {{ $fixture->winnerTeam->name }} won on penalties
                  @endif
                </div>
                @if(!empty($isAdmin))
                  @if($fixture->isCompleted() || $fixture->hasKickedOff())
                    <a href="{{ route('leagues.fixtures.result', [$league, $fixture]) }}" class="b-link">{{ $fixture->isCompleted() ? 'Edit Result' : 'Enter Result' }}</a>
                  @else
                    <span class="b-link" style="color: #6b7280; background: #f9fafb;">Result after kick-off</span>
                  @endif
                @endif
              @endif
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
@endif
