@extends('layouts.app')

@section('title', 'Teams - XI')

@push('styles')
<style>
  .teams-wrapper {
    max-width: 1180px;
    margin: 0 auto;
  }

  /* Clean Top Sub-Tabs (2 Tabs) */
  .sub-tabs {
    display: flex;
    gap: 28px;
    border-bottom: 1px solid #e5e7eb;
    margin-bottom: 26px;
  }

  .sub-tab {
    padding: 10px 4px;
    font-size: 14.5px;
    font-weight: 600;
    color: #6b7280;
    text-decoration: none;
    border-bottom: 2.5px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: color 0.2s, border-color 0.2s;
  }

  .sub-tab:hover {
    color: #2e6417;
  }

  .sub-tab.active {
    color: #2e6417;
    border-bottom-color: #2e6417;
  }

  .tab-badge {
    background-color: #63b328;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    padding: 1px 8px;
    border-radius: 9999px;
  }

  /* Flash Alerts */
  .alert {
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13.5px;
    margin-bottom: 20px;
  }
  .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

  /* Section Headings (same style as My Leagues / Browse Leagues) */
  .section-heading {
    font-size: 34px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px 26px;
    line-height: 1.15;
  }

  .section-gap {
    margin-top: 52px;
  }

  /* Create pill: identical to "Create League" on the Leagues page */
  .btn-create-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background-color: #2e6417;
    color: #ffffff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    padding: 10px 22px 10px 14px;
    border-radius: 9999px;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.2s;
  }

  .btn-create-pill:hover {
    background-color: #234d11;
  }

  .btn-create-pill .material-icons {
    font-size: 20px;
  }

  /* Crest placeholder (sky + pitch), used by both card types */
  .crest-circle {
    width: 84px;
    height: 84px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%);
    border: 1px solid #d1d5db;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
  }

  .crest-circle.lg {
    width: 104px;
    height: 104px;
  }

  .crest-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .crest-placeholder-cloud {
    width: 32%;
    height: 12%;
    background: #ffffff;
    border-radius: 9999px;
    position: absolute;
    top: 26%;
    left: 22%;
    opacity: 0.9;
  }

  /* My Team Card (bigger) */
  .my-team-card {
    max-width: 640px;
    border: 1px solid #9ca3af;
    border-radius: 28px;
    padding: 26px 28px;
    background-color: #ffffff;
    display: flex;
    align-items: center;
    gap: 24px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .my-team-card:hover {
    border-color: #2e6417;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06);
  }

  .my-team-body {
    flex: 1;
    min-width: 0;
  }

  .my-team-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 4px;
  }

  .my-team-top h2 {
    font-size: 22px;
    font-weight: 700;
    color: #111827;
    margin: 0;
    line-height: 1.25;
  }

  .my-team-meta {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 16px;
  }

  .manage-link {
    font-size: 13.5px;
    font-weight: 600;
    color: #2e6417;
    text-decoration: none;
    white-space: nowrap;
  }

  .manage-link:hover {
    text-decoration: underline;
  }

  /* W-D-L Pills */
  .wdl-row {
    display: flex;
    gap: 12px;
  }

  .wdl-pill {
    flex: 1;
    max-width: 92px;
    padding: 12px 10px;
    border-radius: 16px;
    text-align: center;
    font-weight: 700;
    color: #111827;
    line-height: 1.25;
  }

  .wdl-pill.win { background-color: #b8f763; }
  .wdl-pill.draw { background-color: #d5dce2; }
  .wdl-pill.loss { background-color: #ffb3b3; }

  .wdl-pill span {
    display: block;
    font-size: 18px;
  }

  .wdl-pill span + span {
    font-size: 13px;
  }

  /* Empty State */
  .no-team-box {
    border: 1px dashed #9ca3af;
    border-radius: 28px;
    padding: 28px;
    color: #374151;
    font-size: 14px;
    line-height: 1.6;
    max-width: 640px;
  }

  /* Browse Teams toolbar (same design as Browse Leagues) */
  .browse-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 18px;
    margin-bottom: 24px;
  }

  .search-line {
    display: flex;
    align-items: center;
    gap: 8px;
    border-bottom: 1.5px solid #9ca3af;
    padding: 6px 4px;
    width: 300px;
    max-width: 100%;
  }

  .search-line input {
    border: none;
    outline: none;
    font-family: inherit;
    font-size: 17px;
    color: #2e6417;
    width: 100%;
    background: transparent;
  }

  .search-line input::placeholder {
    color: #2e6417;
    opacity: 0.85;
  }

  .search-line button {
    background: none;
    border: none;
    cursor: pointer;
    color: #111827;
    display: flex;
    padding: 0;
  }

  .search-line .material-icons {
    font-size: 26px;
  }

  .check {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    cursor: pointer;
    color: #111827;
  }

  .clear-link {
    font-size: 13px;
    font-weight: 600;
    color: #2e6417;
  }

  /* Browse Teams cards (same size as league cards) */
  .other-teams-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 28px;
  }

  .other-team-card {
    border: 1px solid #9ca3af;
    border-radius: 28px;
    padding: 24px 22px;
    min-height: 150px;
    background-color: #ffffff;
    text-decoration: none;
    color: inherit;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.15s, border-color 0.2s, box-shadow 0.2s;
  }

  .other-team-card:hover {
    transform: translateY(-2px);
    border-color: #2e6417;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06);
  }

  .other-team-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .other-team-info h3 {
    font-size: 20px;
    font-weight: 700;
    color: #111827;
    line-height: 1.25;
    word-wrap: break-word;
  }

  .other-team-info p {
    font-size: 12.5px;
    color: #6b7280;
    line-height: 1.5;
  }

  .team-badge {
    align-self: flex-start;
    font-size: 11.5px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 9999px;
    background: #e6f2df;
    color: #2e6417;
  }

  .empty-card {
    border: 1px dashed #9ca3af;
    border-radius: 28px;
    padding: 28px;
    color: #374151;
    font-size: 14px;
  }

  /* Friendly Matches Tab Sections */
  .friendly-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .friendly-card {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 22px;
    background: #ffffff;
  }

  .friendly-card h2 {
    font-size: 18px;
    font-weight: 700;
    color: #2e6417;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .btn-find-team {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: #2e6417;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px 8px 12px;
    border-radius: 9999px;
    text-decoration: none;
    margin-bottom: 14px;
    transition: background-color 0.2s;
  }

  .btn-find-team:hover {
    background-color: #234d11;
  }

  .btn-find-team .material-icons {
    font-size: 18px;
  }

  .status-tag {
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
  }

  .status-tag.pending { color: #d97706; }
  .status-tag.expired { color: #991b1b; }

  .fixture-row {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 10px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .verification-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  .verify-subbox {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 16px;
    background: #fafafa;
  }

  .verify-subbox h3 {
    font-size: 14.5px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 12px;
  }

  .btn-green {
    background: #2e6417;
    color: #ffffff;
    border: none;
    padding: 8px 14px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-green:hover {
    background: #234d11;
  }

  .btn-red {
    background: #fee2e2;
    color: #991b1b;
    border: none;
    padding: 8px 12px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-red:hover {
    background: #fecaca;
  }

  .score-pill {
    font-size: 15px;
    font-weight: 700;
    color: #2e6417;
    background: #e6f2df;
    padding: 5px 14px;
    border-radius: 9999px;
  }

  /* Clickable result rows (open the result pop-up) */
  .result-row {
    width: 100%;
    font-family: inherit;
    text-align: left;
    background: #ffffff;
    cursor: pointer;
    color: inherit;
    transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
  }

  .result-row:hover,
  .result-row:focus-visible {
    border-color: #2e6417;
    background: #f9fcf7;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    outline: none;
  }

  .result-row .row-end {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .view-hint {
    font-size: 12px;
    font-weight: 600;
    color: #2e6417;
    display: inline-flex;
    align-items: center;
    gap: 2px;
  }

  .view-hint .material-icons {
    font-size: 18px;
  }

  .scorers-line {
    font-size: 12px;
    color: #374151;
    margin-top: 4px;
  }

  /* Log Score: bigger, white background, green outline */
  .btn-log-score {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    color: #2e6417;
    border: 2px solid #2e6417;
    padding: 11px 26px;
    border-radius: 9999px;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.2s, color 0.2s;
  }

  .btn-log-score:hover {
    background: #f0f7ec;
  }

  .btn-log-score .material-icons {
    font-size: 20px;
  }

  .btn-log-score[disabled] {
    border-color: #d1d5db;
    color: #9ca3af;
    background: #ffffff;
    cursor: not-allowed;
  }

  .log-score-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
  }

  .log-score-wrap small {
    font-size: 11.5px;
    color: #6b7280;
  }

  /* Pop-ups (native <dialog>) */
  dialog.xi-modal {
    border: none;
    border-radius: 18px;
    padding: 0;
    width: min(560px, calc(100vw - 32px));
    max-height: calc(100vh - 48px);
    margin: auto;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
    color: #111827;
  }

  dialog.xi-modal.wide {
    width: min(820px, calc(100vw - 32px));
  }

  dialog.xi-modal::backdrop {
    background: rgba(17, 24, 39, 0.5);
  }

  dialog.xi-modal form {
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 48px);
  }

  .modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    border-bottom: 1px solid #f3f4f6;
  }

  .modal-head h3 {
    font-size: 18px;
    font-weight: 700;
    color: #2e6417;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .modal-close {
    background: none;
    border: none;
    cursor: pointer;
    color: #6b7280;
    display: flex;
    padding: 4px;
    border-radius: 50%;
  }

  .modal-close:hover {
    background: #f3f4f6;
    color: #111827;
  }

  .modal-body {
    padding: 20px 22px;
    overflow-y: auto;
  }

  .modal-meta {
    font-size: 12.5px;
    color: #6b7280;
    margin-bottom: 16px;
    text-align: center;
  }

  .modal-subtitle {
    font-size: 15px;
    font-weight: 700;
    color: #111827;
    margin: 20px 0 6px;
  }

  .modal-subtitle span {
    font-size: 12.5px;
    font-weight: 500;
    color: #6b7280;
  }

  .modal-hint {
    font-size: 12.5px;
    color: #6b7280;
    line-height: 1.5;
    margin-bottom: 12px;
  }

  .modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    border-top: 1px solid #f3f4f6;
  }

  .btn-cancel {
    background: #ffffff;
    color: #374151;
    border: 1px solid #d1d5db;
    padding: 10px 18px;
    border-radius: 9999px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
  }

  .btn-submit-score {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #2e6417;
    color: #ffffff;
    border: none;
    padding: 10px 22px;
    border-radius: 9999px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
  }

  .btn-submit-score:hover {
    background: #234d11;
  }

  .btn-submit-score .material-icons {
    font-size: 18px;
  }

  /* Result pop-up */
  .result-board {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: 14px;
    text-align: center;
  }

  .rb-team a {
    font-size: 16px;
    font-weight: 700;
    color: #111827;
    text-decoration: none;
  }

  .rb-team a:hover {
    text-decoration: underline;
  }

  .rb-team span {
    display: block;
    font-size: 12px;
    color: #6b7280;
    margin-top: 2px;
  }

  .rb-score {
    font-size: 38px;
    font-weight: 700;
    color: #2e6417;
    background: #e6f2df;
    padding: 6px 22px;
    border-radius: 16px;
    white-space: nowrap;
  }

  .rb-score span {
    color: #6b7280;
    font-weight: 600;
  }

  .change-box { margin-top: 18px; padding-top: 14px; border-top: 1px solid #f3f4f6; font-size: 13px; color: #4b5563; }
  .change-box p { display: flex; gap: 8px; align-items: flex-start; line-height: 1.5; }
  .change-box p .material-icons { font-size: 18px; color: #2e6417; }
  .change-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; align-items: flex-start; }
  .change-actions .btn-green, .delete-request summary { display: inline-flex; align-items: center; gap: 6px; }
  .delete-request summary { list-style: none; cursor: pointer; }
  .delete-request summary::-webkit-details-marker { display: none; }
  .delete-request[open] summary { display: none; }
  .delete-request form { display: flex; flex-direction: column; gap: 6px; min-width: 260px; }
  .delete-request label { font-weight: 600; color: #374151; }
  .delete-request input { padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; font-family: inherit; font-size: 13px; }
  .change-pill { font-size: 11.5px; font-weight: 700; color: #92400e; background: #fef3c7; padding: 3px 9px; border-radius: 9999px; white-space: nowrap; }
  .change-title { display: flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 700; color: #2e6417; margin: 22px 0 12px; }
  .change-title .material-icons { font-size: 20px; }

  .rb-outcome {
    text-align: center;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-top: 10px;
  }

  .goal-cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
  }

  .goal-cols strong {
    font-size: 13.5px;
  }

  .goal-list {
    list-style: none;
    margin-top: 8px;
  }

  .goal-list li {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13.5px;
    padding: 6px 0;
    border-bottom: 1px solid #f3f4f6;
  }

  .goal-list li .material-icons {
    font-size: 16px;
    color: #2e6417;
  }

  .goal-list li.muted {
    color: #6b7280;
    font-size: 12.5px;
  }

  .goal-count {
    font-weight: 700;
    color: #2e6417;
  }

  /* Log Score pop-up */
  .score-board {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: 14px;
    text-align: center;
  }

  .sb-team {
    font-size: 16px;
    font-weight: 700;
  }

  .sb-team span {
    display: block;
    font-size: 12px;
    font-weight: 500;
    color: #6b7280;
    margin-top: 2px;
  }

  .sb-inputs {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .score-input {
    width: 78px;
    height: 64px;
    font-size: 30px;
    font-weight: 700;
    text-align: center;
    border: 2px solid #d1d5db;
    border-radius: 14px;
    font-family: inherit;
  }

  .score-input:focus {
    outline: none;
    border-color: #2e6417;
  }

  .sb-dash {
    font-size: 26px;
    font-weight: 700;
    color: #6b7280;
  }

  .scorer-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  .scorer-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 6px;
    font-size: 14px;
  }

  .player-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    border-bottom: 1px solid #f3f4f6;
    font-size: 13.5px;
  }

  .player-line .pos {
    font-size: 12px;
    color: #6b7280;
    margin-left: 2px;
  }

  .goal-input {
    width: 62px;
    padding: 6px 8px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    text-align: center;
    font-family: inherit;
    font-size: 13.5px;
  }

  .goal-input:focus {
    outline: none;
    border-color: #2e6417;
  }

  .tally {
    font-size: 12px;
    font-weight: 700;
    padding: 2px 9px;
    border-radius: 9999px;
    background: #e6f2df;
    color: #2e6417;
    white-space: nowrap;
  }

  .tally.over {
    background: #fee2e2;
    color: #991b1b;
  }

  .form-error {
    margin-top: 12px;
    font-size: 13px;
    font-weight: 600;
    color: #991b1b;
  }

  @media (max-width: 820px) {
    .verification-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 640px) {
    .section-heading {
      font-size: 26px;
      gap: 12px 16px;
    }

    .my-team-card {
      flex-direction: column;
      align-items: flex-start;
      padding: 20px;
      border-radius: 22px;
    }

    .other-teams-grid {
      grid-template-columns: 1fr;
      gap: 18px;
    }

    .other-team-card {
      min-height: 0;
      padding: 18px;
      border-radius: 22px;
    }

    .crest-circle {
      width: 64px;
      height: 64px;
    }

    .search-line {
      width: 100%;
    }

    .goal-cols,
    .scorer-grid {
      grid-template-columns: 1fr;
    }

    .result-board,
    .score-board {
      grid-template-columns: 1fr;
    }

    .sb-inputs {
      justify-content: center;
    }

    .log-score-wrap {
      align-items: stretch;
      width: 100%;
    }
  }
</style>
@endpush

@section('content')
@php
  $activeTab = request('tab', 'teams');
  $friendlyActionCount = $incomingProposals->count() + $incomingVerifications->count() + $incomingCorrections->count();
@endphp

<div class="teams-wrapper">

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  <!-- 2 Clean Top Sub-Tabs -->
  <nav class="sub-tabs">
    <a href="{{ route('teams.index', ['tab' => 'teams']) }}" class="sub-tab {{ $activeTab === 'teams' ? 'active' : '' }}">
      Teams
    </a>
    <a href="{{ route('teams.index', ['tab' => 'friendlies']) }}" class="sub-tab {{ $activeTab === 'friendlies' ? 'active' : '' }}">
      Friendly Matches
      @if($friendlyActionCount > 0)
        <span class="tab-badge">{{ $friendlyActionCount }}</span>
      @endif
    </a>
  </nav>

  @if($activeTab === 'friendlies')
    <!-- TAB 2: FRIENDLY MATCHES (1. Results, 2. Fixture Proposals, 3. Upcoming Fixtures, 4. Score Verification) -->
    @if(!$myTeam)
      <div class="friendly-card" style="text-align: center; padding: 36px;">
        <p style="font-size: 14px; color: #6b7280; margin-bottom: 14px;">Create or join a team first to manage friendly fixtures and score verifications.</p>
        <a href="{{ route('teams.create') }}" class="btn-create-pill">
          <span class="material-icons">add_circle</span>
          Create Team
        </a>
      </div>
    @else
      <div class="friendly-stack">

        <!-- Section 1: Results -->
        <section class="friendly-card">
          <h2><span class="material-icons">sports_score</span> 1. Results</h2>
          @forelse($results as $match)
            <button type="button" class="fixture-row result-row" data-open-modal="result-modal-{{ $match->id }}"
                    aria-haspopup="dialog" aria-label="View result and goalscorers: {{ $match->homeTeam->name }} {{ $match->home_score }} - {{ $match->away_score }} {{ $match->awayTeam->name }}">
              <div>
                <strong>{{ $match->homeTeam->name }} vs {{ $match->awayTeam->name }}</strong>
                <p style="font-size: 12.5px; color: #6b7280; margin-top: 2px;">
                  {{ $match->match_date->format('D, d M Y') }} • {{ $match->venue }}
                </p>
              </div>
              <span class="row-end">
                @if($match->hasPendingCorrection())
                  <span class="change-pill">Change requested</span>
                @endif
                <span class="score-pill">{{ $match->home_score }} - {{ $match->away_score }}</span>
                <span class="view-hint">Details <span class="material-icons">chevron_right</span></span>
              </span>
            </button>
            @include('teams.partials.result-modal', ['fixture' => $match, 'canChange' => $isManager, 'myTeamId' => $myTeam->id])
            @if($isManager && ! $match->hasPendingCorrection())
              @include('teams.partials.log-score-modal', ['fixture' => $match, 'mode' => 'correction', 'myTeamId' => $myTeam->id])
            @endif
          @empty
            <p style="font-size: 13.5px; color: #6b7280;">No verified friendly match results yet.</p>
          @endforelse
        </section>

        <!-- Section 2: Fixture Proposals (Incoming & Outgoing, works like a friend request) -->
        <section class="friendly-card">
          <h2><span class="material-icons">mail</span> 2. Fixture Proposals</h2>

          <div class="verification-grid">
            <!-- Incoming Proposals -->
            <div class="verify-subbox">
              <h3>Incoming (Awaiting Your Response)</h3>
              @forelse($incomingProposals as $proposal)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">
                      <a href="{{ route('teams.show', $proposal->homeTeam) }}" style="color: inherit; text-decoration: none;">{{ $proposal->homeTeam->name }}</a>
                      wants to play you
                    </strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                      {{ $proposal->match_date->format('D, d M Y • g:i A') }} • {{ $proposal->venue }}
                    </p>
                  </div>
                  @if($isManager)
                    <div style="display: flex; align-items: center; gap: 6px;">
                      @if($proposal->match_date->isPast())
                        <span class="status-tag expired">Date passed</span>
                      @else
                        <form method="POST" action="{{ route('friendlies.accept', $proposal) }}">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn-green">Accept</button>
                        </form>
                      @endif
                      <form method="POST" action="{{ route('friendlies.decline', $proposal) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-red">Decline</button>
                      </form>
                    </div>
                  @else
                    <span class="status-tag pending">Awaiting Manager</span>
                  @endif
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No incoming fixture proposals.</p>
              @endforelse
            </div>

            <!-- Outgoing Proposals -->
            <div class="verify-subbox">
              <h3>Outgoing (Awaiting Opponent Response)</h3>
              @forelse($outgoingProposals as $proposal)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">
                      To <a href="{{ route('teams.show', $proposal->awayTeam) }}" style="color: inherit; text-decoration: none;">{{ $proposal->awayTeam->name }}</a>
                    </strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                      {{ $proposal->match_date->format('D, d M Y • g:i A') }} • {{ $proposal->venue }}
                    </p>
                  </div>
                  <div style="display: flex; align-items: center; gap: 8px;">
                    @if($proposal->match_date->isPast())
                      <span class="status-tag expired">Date passed</span>
                    @else
                      <span class="status-tag pending">Pending</span>
                    @endif
                    @if($isManager)
                      <form method="POST" action="{{ route('friendlies.cancel', $proposal) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-red">Cancel</button>
                      </form>
                    @endif
                  </div>
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No outgoing fixture proposals pending.</p>
              @endforelse
            </div>
          </div>
        </section>

        <!-- Section 3: Upcoming Fixtures (Accepted proposals) -->
        <section class="friendly-card">
          <h2><span class="material-icons">event</span> 3. Upcoming Fixtures</h2>

          @if($isManager)
            <a href="{{ route('teams.index', ['tab' => 'teams']) }}#browse-teams" class="btn-find-team">
              <span class="material-icons">add</span>
              Find Team To Play With
            </a>
          @endif

          @forelse($upcomingFixtures as $fixture)
            <div class="fixture-row">
              <div>
                <strong>{{ $fixture->homeTeam->name }} vs {{ $fixture->awayTeam->name }}</strong>
                <p style="font-size: 12.5px; color: #6b7280; margin-top: 2px;">
                  {{ $fixture->match_date->format('D, d M Y • g:i A') }} • {{ $fixture->venue }}
                </p>
                @include('referees.partials.referee-chip', ['fixture' => $fixture, 'canHire' => $isManager])
              </div>

              @if($isManager)
                <div class="log-score-wrap">
                  @if($fixture->hasKickedOff())
                    <button type="button" class="btn-log-score" data-open-modal="score-modal-{{ $fixture->id }}" aria-haspopup="dialog">
                      <span class="material-icons">scoreboard</span>
                      Log Score
                    </button>
                  @else
                    <button type="button" class="btn-log-score" disabled title="You can log the score after kick-off">
                      <span class="material-icons">schedule</span>
                      Log Score
                    </button>
                    <small>Opens at kick-off ({{ $fixture->match_date->diffForHumans() }})</small>
                  @endif
                </div>
                @if($fixture->hasKickedOff())
                  @include('teams.partials.log-score-modal', ['fixture' => $fixture])
                @endif
              @else
                <span style="font-size: 12.5px; color: #2e6417; font-weight: 600;">Scheduled</span>
              @endif
            </div>
          @empty
            <p style="font-size: 13.5px; color: #6b7280;">No upcoming friendly fixtures scheduled.</p>
          @endforelse
        </section>

        <!-- Section 4: Score Verification (Incoming & Outgoing) -->
        <section class="friendly-card">
          <h2><span class="material-icons">verified</span> 4. Score Verification</h2>

          <div class="verification-grid">
            <!-- Incoming -->
            <div class="verify-subbox">
              <h3>Incoming (Awaiting Your Confirmation)</h3>
              @forelse($incomingVerifications as $item)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">{{ $item->homeTeam->name }} {{ $item->home_score }} - {{ $item->away_score }} {{ $item->awayTeam->name }}</strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $item->match_date->format('d M Y') }}</p>
                    @php $scorers = $item->goals->where('is_own_goal', false)->whereNotNull('player_id'); @endphp
                    @if($scorers->isNotEmpty())
                      <p class="scorers-line">⚽ {{ $scorers->map(fn ($g) => ($g->player?->full_name ?? 'Removed player') . ($g->goals > 1 ? ' (' . $g->goals . ')' : ''))->join(', ') }}</p>
                    @endif
                  </div>
                  @if($isManager)
                    <div style="display: flex; gap: 6px;">
                      <form method="POST" action="{{ route('fixtures.score.confirm', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-green">Confirm</button>
                      </form>
                      <form method="POST" action="{{ route('fixtures.score.dispute', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-red">Dispute</button>
                      </form>
                    </div>
                  @endif
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No incoming scores to verify.</p>
              @endforelse
            </div>

            <!-- Outgoing -->
            <div class="verify-subbox">
              <h3>Outgoing (Awaiting Opponent Confirmation)</h3>
              @forelse($outgoingVerifications as $item)
                <div class="fixture-row" style="background: #ffffff;">
                  <div>
                    <strong style="font-size: 14px;">{{ $item->homeTeam->name }} {{ $item->home_score }} - {{ $item->away_score }} {{ $item->awayTeam->name }}</strong>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">{{ $item->match_date->format('d M Y') }}</p>
                    @php $scorers = $item->goals->where('is_own_goal', false)->whereNotNull('player_id'); @endphp
                    @if($scorers->isNotEmpty())
                      <p class="scorers-line">⚽ {{ $scorers->map(fn ($g) => ($g->player?->full_name ?? 'Removed player') . ($g->goals > 1 ? ' (' . $g->goals . ')' : ''))->join(', ') }}</p>
                    @endif
                  </div>
                  <span style="font-size: 12px; font-weight: 600; color: #d97706;">Pending</span>
                </div>
              @empty
                <p style="font-size: 13px; color: #6b7280;">No outgoing score reports pending.</p>
              @endforelse
            </div>
          </div>

          @if($incomingCorrections->isNotEmpty() || $outgoingCorrections->isNotEmpty())
            <h3 class="change-title"><span class="material-icons">published_with_changes</span> Change requests on verified results</h3>
            <div class="verification-grid">
              <div class="verify-subbox">
                <h3>Incoming (Awaiting Your Answer)</h3>
                @forelse($incomingCorrections as $item)
                  @include('teams.partials.correction-row', ['item' => $item, 'incoming' => true])
                @empty
                  <p style="font-size: 13px; color: #6b7280;">No change requests for you.</p>
                @endforelse
              </div>
              <div class="verify-subbox">
                <h3>Outgoing (Awaiting Opponent)</h3>
                @forelse($outgoingCorrections as $item)
                  @include('teams.partials.correction-row', ['item' => $item, 'incoming' => false])
                @empty
                  <p style="font-size: 13px; color: #6b7280;">No change requests sent.</p>
                @endforelse
              </div>
            </div>
          @endif
        </section>

      </div>
    @endif

  @else
    <!-- TAB 1: TEAMS (My Teams + Browse Teams) -->
    <h1 class="section-heading">
      My Teams
      @unless($myTeam)
        <a href="{{ route('teams.create') }}" class="btn-create-pill">
          <span class="material-icons">add_circle</span>
          Create Team
        </a>
      @endunless
    </h1>

    @if($myTeam)
      <div class="my-team-card">
        <div class="crest-circle lg">
          @if($myTeam->crest)
            <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($myTeam->crest) }}" alt="{{ $myTeam->name }}">
          @else
            <span class="crest-placeholder-cloud"></span>
          @endif
        </div>

        <div class="my-team-body">
          <div class="my-team-top">
            <h2>{{ $myTeam->name }}</h2>
            <a href="{{ route('teams.my') }}" class="manage-link">Manage squad</a>
          </div>
          <p class="my-team-meta">{{ $myTeam->district }}, {{ $myTeam->state }}</p>

          <div class="wdl-row">
            <div class="wdl-pill win">
              <span>{{ $myTeam->wins }}</span>
              <span>W</span>
            </div>
            <div class="wdl-pill draw">
              <span>{{ $myTeam->draws }}</span>
              <span>D</span>
            </div>
            <div class="wdl-pill loss">
              <span>{{ $myTeam->losses }}</span>
              <span>L</span>
            </div>
          </div>
        </div>
      </div>
    @else
      <div class="no-team-box">
        You have no team yet. <strong>Create one</strong> to manage your squad, play friendlies and join leagues,
        or ask a team manager to add you to their squad.
      </div>
    @endif

    <!-- Browse Teams (same layout as Browse Leagues) -->
    <h2 class="section-heading section-gap" id="browse-teams">Browse Teams</h2>

    <form method="GET" action="{{ route('teams.index') }}#browse-teams" class="browse-toolbar">
      <div class="search-line">
        <input type="text" name="team_search" value="{{ request('team_search') }}" placeholder="Search..." aria-label="Search teams by name, district or state">
        <button type="submit" aria-label="Search teams">
          <span class="material-icons">search</span>
        </button>
      </div>
      <label class="check">
        <input type="checkbox" name="friendlies_only" value="1" @checked(request()->boolean('friendlies_only')) onchange="this.form.submit()">
        Open for friendlies only
      </label>
      @if(request()->filled('team_search') || request()->boolean('friendlies_only'))
        <a href="{{ route('teams.index') }}#browse-teams" class="clear-link">Clear filters</a>
      @endif
    </form>

    @if($otherTeams->isEmpty())
      <div class="empty-card">
        @if(request()->filled('team_search') || request()->boolean('friendlies_only'))
          No teams match your search.
        @else
          No other teams yet.
        @endif
      </div>
    @else
      <div class="other-teams-grid">
        @foreach($otherTeams as $otherTeam)
          <a href="{{ route('teams.show', $otherTeam) }}" class="other-team-card">
            <div class="crest-circle">
              @if($otherTeam->crest)
                <img onerror="this.style.display='none'" src="{{ \App\Support\Media::url($otherTeam->crest) }}" alt="{{ $otherTeam->name }}">
              @else
                <span class="crest-placeholder-cloud"></span>
              @endif
            </div>
            <div class="other-team-info">
              <h3>{{ $otherTeam->name }}</h3>
              @if($otherTeam->open_for_friendlies)
                <span class="team-badge">Open for friendlies</span>
              @endif
              <p>
                {{ $otherTeam->district }}, {{ $otherTeam->state }}<br>
                Record {{ $otherTeam->wins }}W {{ $otherTeam->draws }}D {{ $otherTeam->losses }}L
              </p>
            </div>
          </a>
        @endforeach
      </div>
    @endif
  @endif

</div>
@endsection

@push('scripts')
<script>
  (function () {
    // Open / close pop-ups
    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        const dialog = document.getElementById(trigger.dataset.openModal);
        if (dialog && typeof dialog.showModal === 'function') { dialog.showModal(); }
      });
    });

    document.querySelectorAll('dialog.xi-modal').forEach(function (dialog) {
      // Click on the dark backdrop closes it
      dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
      });
      dialog.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
      });
    });

    // Log Score: live "x / y assigned" per team, and block impossible goal sheets
    document.querySelectorAll('form.score-form').forEach(function (form) {
      const error = form.querySelector('.form-error');

      function sideTotals(side) {
        const score = parseInt(form.querySelector('.score-input[data-side="' + side + '"]').value || '0', 10);
        let assigned = 0;
        form.querySelectorAll('.goal-input[data-side="' + side + '"]').forEach(function (input) {
          assigned += parseInt(input.value || '0', 10);
        });
        return { score: score, assigned: assigned };
      }

      function refresh() {
        ['home', 'away'].forEach(function (side) {
          const totals = sideTotals(side);
          const tally = form.querySelector('.tally[data-side="' + side + '"]');
          tally.textContent = totals.assigned + ' / ' + totals.score + ' assigned';
          tally.classList.toggle('over', totals.assigned > totals.score);
        });
        error.hidden = true;
      }

      form.addEventListener('input', refresh);
      form.addEventListener('submit', function (event) {
        const missing = Array.from(form.querySelectorAll('.score-input')).some(function (input) { return input.value === ''; });
        if (missing) {
          event.preventDefault();
          error.textContent = 'Enter the final score for both teams.';
          error.hidden = false;
          return;
        }
        if (form.querySelector('.tally.over')) {
          event.preventDefault();
          error.textContent = 'A team\'s goalscorers add up to more than its score. Please check the numbers.';
          error.hidden = false;
        }
      });
      refresh();
    });

    // "Request a change" in a result pop-up: close it and open the score form
    document.querySelectorAll('[data-swap-modal]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        trigger.closest('dialog')?.close();
        const next = document.getElementById(trigger.dataset.swapModal);
        if (next && typeof next.showModal === 'function') { next.showModal(); }
      });
    });

    // A submitted score was rejected: reopen that match's Log Score pop-up with the entered values
    @if(old('score_modal') && preg_match('/^(score|edit-result)-modal-\d+$/', old('score_modal')))
      const retry = document.getElementById(@json(old('score_modal')));
      if (retry && typeof retry.showModal === 'function') { retry.showModal(); }
    @elseif(old('score_fixture_id'))
      const retry = document.getElementById('score-modal-{{ (int) old('score_fixture_id') }}');
      if (retry && typeof retry.showModal === 'function') { retry.showModal(); }
    @endif
  })();
</script>
@endpush
