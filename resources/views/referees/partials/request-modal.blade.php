{{--
  One shared "Request referee" pop-up. The card's Request button fills in the referee.
  $hiringFixtures: fixtures the user can hire for; $hiringFor: preselected fixture (nullable);
  $defaultWhatsapp: prefill for the requester's WhatsApp
--}}
@php
  $reopen = old('referee_id') !== null;
@endphp

<dialog class="xi-modal" id="request-modal" aria-labelledby="request-modal-title" @if($reopen) data-reopen @endif>
  <form method="POST" action="{{ route('officiating.store') }}" class="modal-form">
    @csrf
    <input type="hidden" name="referee_id" id="request-referee-id" value="{{ old('referee_id') }}">

    <div class="modal-head">
      <h3 id="request-modal-title"><span class="material-icons">sports</span> Request <span id="request-referee-name">{{ old('referee_name', 'referee') }}</span></h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Close"><span class="material-icons">close</span></button>
    </div>

    <div class="modal-body">
      @if($reopen && ($errors->any() || session('error')))
        <div class="alert alert-error" style="margin: 0;">
          {{ session('error') ?: $errors->first() }}
        </div>
      @endif

      @if($hiringFixtures->isEmpty())
        <p class="muted" style="font-size: 14px; line-height: 1.6;">
          None of your matches needs a referee right now. Requests can be sent for <strong>scheduled, upcoming</strong> matches
          of a team you manage (friendlies) or a league you run, that have no referee and no request waiting.
        </p>
        <p style="font-size: 13.5px;">
          <a href="{{ route('teams.index', ['tab' => 'friendlies']) }}" style="color: #2e6417; font-weight: 600;">Go to Friendly Matches</a>
          &nbsp;•&nbsp;
          <a href="{{ route('leagues.index') }}" style="color: #2e6417; font-weight: 600;">Go to Leagues</a>
        </p>
      @else
        <input type="hidden" name="referee_name" id="request-referee-name-input" value="{{ old('referee_name') }}">

        <div class="field">
          <label for="request-fixture">Match</label>
          <select name="fixture_id" id="request-fixture" class="select" required>
            <option value="">Choose a match…</option>
            @foreach($hiringFixtures as $option)
              <option value="{{ $option->id }}" @selected((int) old('fixture_id', $hiringFor?->id) === $option->id)>
                {{ $option->homeTeam->name }} vs {{ $option->awayTeam->name }} — {{ $option->match_date->format('D, d M • g:i A') }} — {{ $option->league?->name ?? 'Friendly' }}
              </option>
            @endforeach
          </select>
          <span class="help">The referee sees the teams, kick-off time and venue.</span>
        </div>

        <div class="field">
          <label for="request-whatsapp">Your WhatsApp number</label>
          <input type="tel" name="requester_whatsapp" id="request-whatsapp" class="input" maxlength="25" required
                 value="{{ old('requester_whatsapp', $defaultWhatsapp) }}" placeholder="012-345 6789">
          <span class="help">Only shared with the referee after they accept.</span>
        </div>

        <div class="field">
          <label for="request-message">Message <span class="muted" style="font-weight: 500;">(optional)</span></label>
          <textarea name="message" id="request-message" class="input" maxlength="500" rows="3"
                    placeholder="e.g. 7-a-side, 2 x 25 min. Fee as listed is fine.">{{ old('message') }}</textarea>
        </div>
      @endif
    </div>

    <div class="modal-foot">
      <button type="button" class="rf-pill light" data-close-modal>Cancel</button>
      @if($hiringFixtures->isNotEmpty())
        <button type="submit" class="rf-pill"><span class="material-icons">send</span> Send request</button>
      @endif
    </div>
  </form>
</dialog>
