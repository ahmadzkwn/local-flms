{{-- Shared styles for the Referees pages (same look as Teams / Leagues). --}}
<style>
  .rf-wrap { max-width: 1180px; margin: 0 auto; }

  /* Sub-tabs (same as Teams page) */
  .sub-tabs { display: flex; gap: 28px; border-bottom: 1px solid #e5e7eb; margin-bottom: 26px; }
  .sub-tab {
    padding: 10px 4px; font-size: 14.5px; font-weight: 600; color: #6b7280; text-decoration: none;
    border-bottom: 2.5px solid transparent; display: inline-flex; align-items: center; gap: 7px;
    transition: color 0.2s, border-color 0.2s;
  }
  .sub-tab:hover { color: #2e6417; }
  .sub-tab.active { color: #2e6417; border-bottom-color: #2e6417; }
  .tab-badge { background: #63b328; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 1px 8px; border-radius: 9999px; }

  /* Flash alerts */
  .alert { padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 20px; line-height: 1.5; }
  .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
  .alert-info { background: #f0f7ec; color: #234d11; border: 1px solid #c6e0b8; }
  .alert ul { margin: 6px 0 0 18px; }

  /* Headings */
  .rf-title { font-size: 34px; font-weight: 700; color: #2e6417; line-height: 1.15; margin-bottom: 18px; }
  .rf-heading {
    font-size: 24px; font-weight: 700; color: #2e6417; margin: 0 0 16px;
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px 18px;
  }
  .rf-heading a.see-all { font-size: 14px; font-weight: 600; color: #2e6417; text-decoration: none; }
  .rf-heading a.see-all:hover { text-decoration: underline; }
  .section-gap { margin-top: 44px; }
  .muted { color: #6b7280; }
  .small { font-size: 12.5px; }

  /* Pills / buttons */
  .rf-pill {
    display: inline-flex; align-items: center; justify-content: center; gap: 7px; background: #2e6417; color: #ffffff;
    font-family: inherit; font-size: 13.5px; font-weight: 600; padding: 9px 18px; border-radius: 9999px;
    border: none; text-decoration: none; cursor: pointer; white-space: nowrap; transition: background-color 0.2s;
  }
  .rf-pill:hover { background: #234d11; }
  .rf-pill .material-icons { font-size: 18px; }
  .rf-pill.lg { font-size: 15px; padding: 12px 26px; }
  .rf-pill.light { background: #f0f7ec; color: #2e6417; border: 1px solid #c6e0b8; }
  .rf-pill.light:hover { background: #e6f2df; }
  .rf-pill.outline { background: #ffffff; color: #2e6417; border: 1.5px solid #2e6417; }
  .rf-pill.outline:hover { background: #f0f7ec; }
  .rf-pill.danger { background: #fee2e2; color: #991b1b; }
  .rf-pill.danger:hover { background: #fecaca; }
  .rf-pill.whatsapp { background: #25d366; color: #073b1c; }
  .rf-pill.whatsapp:hover { background: #1ebe5b; }
  .rf-pill.telegram { background: #e0f2fe; color: #075985; }
  .rf-pill.sm { font-size: 12.5px; padding: 6px 13px; }
  .rf-pill[disabled], .rf-pill[aria-disabled="true"] { opacity: 0.55; cursor: not-allowed; }
  .link-btn { background: none; border: none; padding: 0; font: inherit; font-size: 13px; font-weight: 600; color: #2e6417; cursor: pointer; text-decoration: none; }
  .link-btn:hover { text-decoration: underline; }
  .link-btn.red { color: #b91c1c; }

  /* "Hiring for" bar */
  .hire-bar {
    border: 1px solid #c6e0b8; background: #f7fbf4; border-radius: 16px; padding: 14px 18px; margin-bottom: 30px;
    display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px;
  }
  .hire-bar label { font-size: 14px; font-weight: 700; color: #2e6417; display: flex; align-items: center; gap: 6px; }
  .hire-bar select { min-width: 280px; max-width: 100%; }
  .hire-bar .hint { font-size: 12.5px; color: #4b5563; flex-basis: 100%; }

  /* Inputs */
  .input, .select {
    font-family: inherit; font-size: 14px; color: #111827; padding: 9px 12px; border: 1px solid #d1d5db;
    border-radius: 10px; background: #ffffff; outline: none;
  }
  .input:focus, .select:focus { border-color: #2e6417; box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.12); }
  textarea.input { resize: vertical; min-height: 80px; width: 100%; }
  .check { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: #111827; cursor: pointer; }

  /* Nearby: horizontal scroll row with arrows */
  .carousel { position: relative; }
  .carousel-track {
    display: flex; gap: 22px; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth;
    padding: 4px 2px 14px; scrollbar-width: thin;
  }
  .carousel-track > .rf-card { flex: 0 0 calc((100% - 66px) / 3.5); min-width: 250px; scroll-snap-align: start; }
  .carousel-arrow {
    position: absolute; top: 42%; transform: translateY(-50%); width: 40px; height: 40px; border-radius: 50%;
    border: 1px solid #d1d5db; background: #ffffff; color: #111827; cursor: pointer; display: flex;
    align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); z-index: 2;
  }
  .carousel-arrow:hover { border-color: #2e6417; color: #2e6417; }
  .carousel-arrow.prev { left: -18px; }
  .carousel-arrow.next { right: -18px; }
  .carousel-arrow[hidden] { display: none; }

  /* Referee card */
  .rf-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 22px; }
  .rf-card {
    border: 1px solid #9ca3af; border-radius: 24px; padding: 18px; background: #ffffff;
    display: flex; flex-direction: column; gap: 10px; transition: border-color 0.2s, box-shadow 0.2s, transform 0.15s;
  }
  .rf-card:hover { border-color: #2e6417; box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06); transform: translateY(-2px); }
  .rf-card-top { display: flex; align-items: center; gap: 12px; min-width: 0; }
  .rf-card-name { font-size: 17px; font-weight: 700; color: #111827; text-decoration: none; line-height: 1.25; display: flex; align-items: center; gap: 4px; min-width: 0; }
  .rf-card-name span.text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rf-card-name:hover { color: #2e6417; }
  .rf-card-meta { list-style: none; display: flex; flex-direction: column; gap: 5px; font-size: 13px; color: #374151; }
  .rf-card-meta li { display: flex; align-items: center; gap: 6px; }
  .rf-card-meta .material-icons { font-size: 17px; color: #6b7280; }
  .rf-card-meta .fee { font-weight: 700; color: #111827; }
  .rf-card-actions { margin-top: auto; display: flex; gap: 8px; }
  .rf-card-actions .rf-pill { flex: 1; }

  /* Avatar (initials when no photo) */
  .rf-avatar {
    width: 56px; height: 56px; border-radius: 50%; flex-shrink: 0; overflow: hidden; background: #e6f2df; color: #2e6417;
    display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 19px; border: 2px solid #c6e0b8;
  }
  .rf-avatar.lg { width: 96px; height: 96px; font-size: 32px; }
  .rf-avatar.sm { width: 40px; height: 40px; font-size: 14px; }
  .rf-avatar img { width: 100%; height: 100%; object-fit: cover; }

  /* Badges */
  .badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
  .badge { display: inline-flex; align-items: center; gap: 3px; font-size: 11.5px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; white-space: nowrap; }
  .badge .material-icons { font-size: 14px; }
  .badge.class { background: #e6f2df; color: #2e6417; }
  .badge.class.top { background: #2e6417; color: #ffffff; }
  .badge.uncertified { background: #f3f4f6; color: #4b5563; }
  .badge.verified { background: #dbeafe; color: #1e40af; }
  .badge.pending { background: #fef3c7; color: #92400e; }
  .badge.rejected { background: #fee2e2; color: #991b1b; }
  .badge.off { background: #f3f4f6; color: #6b7280; }
  .verified-tick { color: #2563eb; font-size: 18px !important; flex-shrink: 0; }

  /* Filters */
  .filters { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 12px; margin-bottom: 22px; }
  .filters .select, .filters .input { padding: 8px 11px; font-size: 13.5px; }
  .filters .input { width: 170px; }
  .clear-link { font-size: 13px; font-weight: 600; color: #2e6417; }

  /* Panels, rows */
  .panel { border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px 22px; background: #ffffff; }
  .panel + .panel { margin-top: 20px; }
  .panel h2 { font-size: 17px; font-weight: 700; color: #2e6417; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
  .panel h2 .count { font-size: 12px; background: #63b328; color: #fff; padding: 1px 8px; border-radius: 9999px; }
  .panel .empty { font-size: 13.5px; color: #6b7280; }
  .req-row {
    border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; display: flex; flex-wrap: wrap;
    align-items: center; justify-content: space-between; gap: 12px;
  }
  .req-row + .req-row { margin-top: 10px; }
  .req-row strong { font-size: 14.5px; color: #111827; }
  .req-row p { font-size: 12.5px; color: #6b7280; margin-top: 3px; line-height: 1.5; }
  .req-row .note { color: #374151; font-style: italic; }
  .req-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
  .status { font-size: 12px; font-weight: 700; white-space: nowrap; padding: 3px 10px; border-radius: 9999px; }
  .status.pending { background: #fef3c7; color: #92400e; }
  .status.accepted { background: #dcfce7; color: #166534; }
  .status.declined, .status.cancelled, .status.withdrawn, .status.expired { background: #f3f4f6; color: #4b5563; }

  /* Profile summary */
  .profile-head { display: flex; flex-wrap: wrap; align-items: center; gap: 20px; }
  .profile-head h1 { font-size: 26px; font-weight: 700; color: #111827; display: flex; align-items: center; gap: 6px; }
  .profile-head .grow { flex: 1; min-width: 220px; }
  .stat-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
  .stat { background: #f7fbf4; border: 1px solid #e6f2df; border-radius: 14px; padding: 12px 16px; min-width: 140px; }
  .stat span { display: block; font-size: 12px; color: #6b7280; }
  .stat strong { font-size: 16px; color: #111827; }
  .switch-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }

  /* Become a referee */
  .become {
    border: 1px dashed #9ca3af; border-radius: 28px; padding: 34px; max-width: 760px;
    display: flex; flex-direction: column; gap: 18px;
  }
  .become h2 { font-size: 26px; color: #2e6417; }
  .benefits { list-style: none; display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
  .benefits li { background: #f7fbf4; border-radius: 16px; padding: 16px; font-size: 13.5px; color: #374151; line-height: 1.5; }
  .benefits .material-icons { color: #2e6417; font-size: 26px; display: block; margin-bottom: 6px; }

  /* Forms */
  .form-card { border: 1px solid #e5e7eb; border-radius: 20px; padding: 26px; max-width: 760px; background: #ffffff; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 18px; }
  .field { display: flex; flex-direction: column; gap: 6px; }
  .field.full { grid-column: 1 / -1; }
  .field label { font-size: 13.5px; font-weight: 600; color: #111827; }
  .field .help { font-size: 12px; color: #6b7280; line-height: 1.45; }
  .field .error { font-size: 12px; color: #b91c1c; font-weight: 600; }
  .field .input, .field .select { width: 100%; }
  .prefix-input { display: flex; align-items: center; border: 1px solid #d1d5db; border-radius: 10px; overflow: hidden; }
  .prefix-input span { padding: 9px 10px; background: #f3f4f6; color: #374151; font-size: 14px; font-weight: 600; }
  .prefix-input .input { border: none; border-radius: 0; }
  .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; }

  /* Dialogs (same as Teams page) */
  dialog.xi-modal {
    border: none; border-radius: 18px; padding: 0; width: min(560px, calc(100vw - 32px));
    max-height: calc(100vh - 48px); margin: auto; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25); color: #111827;
  }
  dialog.xi-modal.wide { width: min(760px, calc(100vw - 32px)); }
  dialog.xi-modal::backdrop { background: rgba(17, 24, 39, 0.5); }
  dialog.xi-modal form.modal-form { display: flex; flex-direction: column; max-height: calc(100vh - 48px); }
  .modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #f3f4f6; }
  .modal-head h3 { font-size: 18px; font-weight: 700; color: #2e6417; display: flex; align-items: center; gap: 8px; }
  .modal-close { background: none; border: none; cursor: pointer; color: #6b7280; display: flex; padding: 4px; border-radius: 50%; }
  .modal-close:hover { background: #f3f4f6; color: #111827; }
  .modal-body { padding: 20px 22px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
  .modal-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 22px; border-top: 1px solid #f3f4f6; }

  /* Pager */
  .pager { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 26px; font-size: 13px; color: #6b7280; }

  @media (max-width: 760px) {
    .form-grid { grid-template-columns: 1fr; }
    .carousel-track > .rf-card { flex-basis: 78%; }
    .carousel-arrow { display: none; }
    .rf-title { font-size: 28px; }
    .hire-bar select { min-width: 0; width: 100%; }
  }
</style>
