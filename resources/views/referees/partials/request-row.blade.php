{{--
  One officiating request.
  $req: OfficiatingRequest with fixture.homeTeam, fixture.awayTeam, fixture.league, referee / requester loaded
  $as: 'requester' (Sent Requests) or 'referee' (My Referee Profile)
  Contact buttons only appear once the referee has accepted.
--}}
@php
  $fixture = $req->fixture;
  $status = $req->displayStatus();
  $isRequester = $as === 'requester';
  $refProfile = $isRequester ? $req->referee?->refereeProfile : null;
  $upcoming = $req->isUpcomingBooking();
@endphp

<div class="req-row">
  <div style="min-width: 0;">
    <strong>{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</strong>
    <p>{{ $fixture->kickOffLabel() }} • {{ $fixture->venue }} • {{ $fixture->league?->name ?? 'Friendly' }}</p>

    @if($isRequester)
      <p>
        Referee:
        @if($refProfile)
          <a href="{{ route('referees.show', $refProfile) }}" style="color: #2e6417; font-weight: 600;">{{ $req->referee->name }}</a>
          ({{ $refProfile->isCertified() ? 'FAM ' . $refProfile->fam_class : 'Uncertified' }}{{ $refProfile->isVerified() ? ', Verified' : '' }})
        @else
          {{ $req->referee?->name ?? 'Removed user' }}
        @endif
      </p>
    @else
      <p>From <strong style="font-size: 12.5px;">{{ $req->requester?->name ?? 'Removed user' }}</strong>{{ $fixture->league ? ' (league admin)' : ' (team manager)' }}</p>
    @endif

    @if($req->message)
      <p class="note">“{{ $req->message }}”</p>
    @endif

    @if($req->closed_reason && in_array($status, ['declined', 'cancelled', 'withdrawn'], true))
      <p>{{ $req->closed_reason }}</p>
    @endif
  </div>

  <div class="req-actions">
    <span class="status {{ $status }}">{{ ! $isRequester && $status === 'pending' ? 'New request' : $req->statusLabel() }}</span>

    @if($isRequester)
      @if($status === 'pending')
        <form method="POST" action="{{ route('officiating.cancel', $req) }}">
          @csrf @method('PATCH')
          <button type="submit" class="link-btn red">Cancel request</button>
        </form>
      @elseif($req->isAccepted())
        @if($whatsapp = \App\Support\Contact::whatsapp($req->referee?->whatsapp_number, $req->chatText()))
          <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="rf-pill whatsapp sm"><span class="material-icons">chat</span> WhatsApp</a>
        @endif
        @if($telegram = \App\Support\Contact::telegram($refProfile?->telegram_handle))
          <a href="{{ $telegram }}" target="_blank" rel="noopener" class="rf-pill telegram sm">Telegram</a>
        @endif
        @if($upcoming)
          <form method="POST" action="{{ route('officiating.cancel', $req) }}"
                onsubmit="return confirm('Remove this referee from the match? You can request another referee afterwards.');">
            @csrf @method('PATCH')
            <button type="submit" class="link-btn red">Remove referee</button>
          </form>
        @endif
      @endif
    @else
      @if($status === 'pending')
        <form method="POST" action="{{ route('officiating.accept', $req) }}">
          @csrf @method('PATCH')
          <button type="submit" class="rf-pill sm"><span class="material-icons">check</span> Accept</button>
        </form>
        <form method="POST" action="{{ route('officiating.decline', $req) }}">
          @csrf @method('PATCH')
          <button type="submit" class="rf-pill danger sm">Decline</button>
        </form>
      @elseif($req->isAccepted())
        @if($whatsapp = \App\Support\Contact::whatsapp($req->requester_whatsapp, $req->chatText()))
          <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="rf-pill whatsapp sm"><span class="material-icons">chat</span> WhatsApp organiser</a>
        @endif
        @if($upcoming)
          <form method="POST" action="{{ route('officiating.withdraw', $req) }}"
                onsubmit="return confirm('Withdraw from this match? The organiser will need to find another referee.');">
            @csrf @method('PATCH')
            <button type="submit" class="link-btn red">Withdraw</button>
          </form>
        @endif
      @endif
    @endif
  </div>
</div>
