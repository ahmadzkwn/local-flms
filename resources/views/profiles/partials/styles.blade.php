{{-- Shared LinkedIn-style profile layout: user profiles and team profiles. --}}
<style>
  .main-content { background: #f4f6f1; }

  .pf-page { max-width: 1180px; margin: 0 auto; }
  .pf-layout { display: flex; flex-wrap: wrap; gap: 24px; align-items: flex-start; }
  .pf-main { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 16px; }
  .pf-aside { flex: 1 1 300px; min-width: 0; display: flex; flex-direction: column; gap: 16px; }

  .pf-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; }

  /* Header: cover, overlapping photo, name block, affiliations, actions */
  .pf-cover { height: 200px; position: relative; background: repeating-linear-gradient(90deg, #3d7a1d 0 72px, #468a24 72px 144px); }
  .pf-cover.pitch::before { content: ''; position: absolute; top: 0; bottom: 0; left: 50%; border-left: 2px solid rgba(255, 255, 255, 0.45); }
  .pf-cover.pitch::after { content: ''; position: absolute; left: 50%; top: 50%; width: 110px; height: 110px; margin: -55px 0 0 -55px; border: 2px solid rgba(255, 255, 255, 0.45); border-radius: 50%; }
  .pf-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pf-icon-btn { width: 44px; height: 44px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; border: none; cursor: pointer; background: transparent; color: #374151; text-decoration: none; }
  .pf-icon-btn:hover { background: #f3f4f6; }
  .pf-icon-btn.on-cover { position: absolute; top: 16px; right: 16px; background: #ffffff; color: #2e6417; z-index: 1; }
  .pf-icon-btn .material-icons { font-size: 22px; }

  .pf-head { padding: 0 28px 24px; position: relative; display: flow-root; }
  .pf-head > .pf-icon-btn { position: absolute; top: 14px; right: 18px; }
  .pf-avatar { width: 152px; height: 152px; border-radius: 50%; margin-top: -90px; border: 4px solid #ffffff; box-sizing: border-box; position: relative; overflow: hidden;
    background: #468329; color: #ffffff; font-size: 52px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
  .pf-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pf-avatar.crest { background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%); box-shadow: 0 0 0 1px #d1d5db; }

  .pf-row { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px; margin-top: 14px; }
  .pf-namebox { flex: 1 1 340px; min-width: 0; }
  .pf-namebox h1 { font-size: 26px; font-weight: 700; color: #111827; line-height: 1.25; }
  .pf-headline { font-size: 16px; color: #111827; margin-top: 4px; }
  .pf-meta { font-size: 14px; color: #6b7280; margin-top: 6px; }
  .pf-meta a, .pf-link { color: #2e6417; font-weight: 600; text-decoration: none; background: none; border: none; font: inherit; cursor: pointer; padding: 0; }
  .pf-meta a:hover, .pf-link:hover { text-decoration: underline; }
  .pf-statline { font-size: 14px; font-weight: 600; color: #2e6417; margin-top: 8px; }
  .pf-tag { font-size: 12px; font-weight: 600; background: #e6f2df; color: #2e6417; padding: 3px 10px; border-radius: 9999px; vertical-align: middle; margin-left: 6px; white-space: nowrap; }
  .pf-tag.gray { background: #f3f4f6; color: #374151; }

  .pf-affils { flex: 0 1 280px; display: flex; flex-direction: column; gap: 12px; }
  .pf-affil { display: flex; align-items: center; gap: 12px; color: #111827; text-decoration: none; min-width: 0; }
  .pf-affil:hover strong { text-decoration: underline; }
  .pf-affil strong { display: block; font-size: 14px; font-weight: 600; }
  .pf-affil small { font-size: 12.5px; color: #6b7280; }
  .pf-affil-logo { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 8px; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center;
    background: #f0f7ec; color: #2e6417; font-weight: 700; font-size: 14px; }
  .pf-affil-logo.crest { background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%); border: 1px solid #d1d5db; }
  .pf-affil-logo.initials { background: #468329; color: #ffffff; font-size: 13px; font-weight: 700; letter-spacing: 0.3px; }
  .pf-affil-logo.round { border-radius: 50%; background: #468329; color: #ffffff; }
  .pf-affil-logo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pf-affil-logo .material-icons { font-size: 20px; }

  .pf-wdl { display: flex; gap: 8px; }
  .pf-wdl div { width: 52px; padding: 7px 0; border-radius: 12px; text-align: center; font-weight: 700; font-size: 15px; line-height: 1.2; color: #111827; }
  .pf-wdl small { font-size: 12px; }

  .pf-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
  .pf-actions form { display: contents; }
  .pf-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 20px; border-radius: 9999px; font-family: inherit; font-size: 15px; font-weight: 600;
    text-decoration: none; cursor: pointer; border: 1.5px solid #2e6417; background: #ffffff; color: #2e6417; transition: background-color 0.2s; }
  .pf-btn:hover { background: #f0f7ec; }
  .pf-btn .material-icons { font-size: 18px; }
  .pf-btn.primary { background: #2e6417; color: #ffffff; }
  .pf-btn.primary:hover { background: #234d11; }
  .pf-btn.muted { border-color: #9ca3af; color: #374151; }
  .pf-btn.muted:hover { background: #f3f4f6; }
  .pf-btn.danger { border-color: #fca5a5; color: #b91c1c; }
  .pf-btn.danger:hover { background: #fef2f2; }
  .pf-btn[disabled] { opacity: 0.55; cursor: not-allowed; }
  .pf-btn.sm { min-height: 36px; padding: 0 14px; font-size: 13.5px; }

  .pf-hint { margin-top: 16px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 11px 14px; background: #f3f4f6; border-radius: 10px; font-size: 13.5px; color: #374151; }
  .pf-hint .material-icons { font-size: 18px; color: #4b5563; }
  .pf-hint span.text { flex: 1 1 280px; }
  .pf-hint.green { background: #f0f7ec; }

  /* Sections */
  .pf-section { padding: 22px 24px; }
  .pf-section-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
  .pf-section h2 { font-size: 19px; font-weight: 700; color: #111827; }
  .pf-section h2 .count { color: #6b7280; font-weight: 600; }
  .pf-sub { font-size: 13.5px; color: #6b7280; margin-top: 4px; }
  .pf-body { font-size: 14.5px; line-height: 1.6; color: #374151; margin-top: 8px; white-space: pre-line; }
  .pf-empty { font-size: 14px; color: #6b7280; margin-top: 10px; }

  .pf-tiles { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 10px; }
  .pf-tile { flex: 1 1 130px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 14px; }
  .pf-tile.private { border-style: dashed; border-color: #9ca3af; background: #fafafa; }
  .pf-tile small { display: block; font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.04em; }
  .pf-tile strong { display: block; font-size: 17px; font-weight: 700; margin-top: 4px; color: #111827; }
  .pf-tile code { font-family: ui-monospace, monospace; }
  .pf-statboxes { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
  .pf-statbox { flex: 1 1 90px; background: #f0f7ec; border-radius: 10px; padding: 12px; text-align: center; }
  .pf-statbox strong { display: block; font-size: 22px; font-weight: 800; color: #1d440c; }
  .pf-statbox span { font-size: 12.5px; font-weight: 600; color: #2e6417; }
  .pf-h3 { font-size: 14px; font-weight: 700; color: #374151; margin-top: 20px; }

  .pf-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
  .pf-chip { min-height: 36px; padding: 0 16px; border-radius: 9999px; background: #ffffff; color: #374151; border: 1.5px solid #9ca3af; font-family: inherit; font-weight: 600; font-size: 14px; cursor: pointer; }
  .pf-chip[aria-selected="true"] { background: #2e6417; border-color: #2e6417; color: #ffffff; }

  .pf-cards { display: flex; flex-wrap: wrap; gap: 12px; padding: 16px 24px 20px; }
  .pf-match { flex: 1 1 220px; min-width: 0; max-width: 100%; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; color: #111827; text-decoration: none; }
  .pf-match-top { display: flex; justify-content: space-between; gap: 8px; font-size: 12px; color: #6b7280; }
  .pf-match-top b { font-weight: 600; color: #2e6417; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pf-match-line { display: flex; justify-content: space-between; gap: 10px; margin-top: 8px; font-size: 14.5px; font-weight: 600; }
  .pf-match-line:first-of-type { margin-top: 12px; }
  .pf-match-line span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pf-match-foot { display: flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 13px; color: #374151; }
  .pf-res { width: 26px; height: 26px; flex: 0 0 26px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; color: #111827; }
  .pf-res.W { background: #b8f763; }
  .pf-res.D { background: #d5dce2; }
  .pf-res.L { background: #ffb3b3; }
  .pf-foot-link { display: block; text-align: center; padding: 14px; border-top: 1px solid #e5e7eb; font-weight: 600; font-size: 14.5px; color: #374151; text-decoration: none; }
  .pf-foot-link:hover { background: #fafafa; }
  [data-panel][hidden] { display: none; }

  /* Side lists (teammates, players / teams near you) */
  .pf-side-head { padding: 20px 20px 6px; }
  .pf-side-head h2 { font-size: 17px; font-weight: 700; color: #111827; }
  .pf-side-head p { font-size: 13px; color: #6b7280; margin-top: 2px; }
  .pf-person { display: flex; align-items: center; gap: 12px; padding: 10px 20px; color: #111827; text-decoration: none; border-top: 1px solid #f3f4f6; }
  a.pf-person:hover { background: #fafafa; }
  .pf-person .who { flex: 1; min-width: 0; }
  .pf-person .who strong { display: block; font-weight: 600; font-size: 14px; }
  .pf-person .who small { font-size: 12.5px; color: #6b7280; }
  .pf-mini { width: 44px; height: 44px; flex: 0 0 44px; border-radius: 50%; position: relative; overflow: hidden; background: #468329; color: #ffffff; font-weight: 700; font-size: 14px;
    display: flex; align-items: center; justify-content: center; }
  .pf-mini.crest { background: linear-gradient(180deg, #cceeff 0%, #e6f7ff 62%, #7cb342 62%, #558b2f 100%); border: 1px solid #d1d5db; }
  .pf-mini img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pf-view { min-height: 32px; padding: 0 14px; border-radius: 9999px; border: 1.5px solid #4b5563; color: #374151; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; }

  .pf-squad { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; padding: 16px 24px 20px; }
  .pf-squad-item { min-width: 0; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 12px; text-align: center; text-decoration: none; color: #111827;
    display: flex; flex-direction: column; align-items: center; gap: 6px; }
  a.pf-squad-item:hover { border-color: #63b328; }
  .pf-squad-item .pf-mini { width: 56px; height: 56px; flex-basis: 56px; font-size: 17px; }
  .pf-squad-item strong { font-weight: 600; font-size: 14px; }
  .pf-squad-item small { font-size: 12.5px; color: #6b7280; }
  .pf-captain { font-size: 11.5px; font-weight: 700; color: #92400e; background: #fef3c7; padding: 2px 8px; border-radius: 9999px; }

  .pf-alert { padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px; }
  .pf-alert.success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .pf-alert.error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
  .pf-alert ul { margin: 6px 0 0 18px; }

  /* Modals (edit profile, contact info, propose friendly) */
  dialog.pf-modal { margin: auto; border: none; border-radius: 16px; padding: 0; width: min(700px, calc(100vw - 32px)); max-height: calc(100vh - 48px); box-shadow: 0 24px 48px rgba(0, 0, 0, 0.3); }
  dialog.pf-modal.narrow { width: min(460px, calc(100vw - 32px)); }
  dialog.pf-modal::backdrop { background: rgba(17, 24, 39, 0.55); }
  .pf-modal form.pf-modal-form { display: flex; flex-direction: column; max-height: calc(100vh - 48px); }
  .pf-modal-head { display: flex; align-items: center; justify-content: space-between; padding: 12px 14px 12px 24px; border-bottom: 1px solid #e5e7eb; }
  .pf-modal-head h3 { font-size: 20px; font-weight: 700; }
  .pf-modal-body { padding: 20px 24px; overflow-y: auto; display: flex; flex-direction: column; gap: 22px; }
  .pf-modal-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 24px; border-top: 1px solid #e5e7eb; background: #fafafa; }
  .pf-modal-body h4 { font-size: 15px; font-weight: 700; color: #2e6417; }
  .pf-group { display: flex; flex-direction: column; gap: 14px; }
  .pf-group > .pf-field { flex: none; }
  .pf-group + .pf-group { border-top: 1px solid #e5e7eb; padding-top: 20px; }
  .pf-fields { display: flex; flex-wrap: wrap; gap: 14px; }
  .pf-field { flex: 1 1 240px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 600; color: #374151; min-width: 0; }
  .pf-field.small { flex: 0 1 120px; }
  .pf-input { min-height: 44px; border: 1px solid #d1d5db; border-radius: 8px; padding: 0 12px; font-family: inherit; font-size: 14px; font-weight: 400; color: #111827; background: #ffffff; width: 100%; }
  textarea.pf-input { padding: 10px 12px; line-height: 1.5; min-height: 90px; resize: vertical; }
  .pf-input:focus { outline: none; border-color: #2e6417; box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.12); }
  .pf-prefix { display: flex; min-height: 44px; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
  .pf-prefix > span { padding: 0 12px; background: #f3f4f6; color: #4b5563; display: flex; align-items: center; font-weight: 500; }
  .pf-prefix .pf-input { border: none; border-radius: 0; }
  .pf-help { font-size: 12.5px; font-weight: 400; color: #6b7280; line-height: 1.45; }
  .pf-error { font-size: 12.5px; font-weight: 500; color: #b91c1c; }
  .pf-file-row { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }

  /* On/off switch built on a real checkbox */
  .pf-switch-row { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 12px; background: #f9fafb; border: 1px solid #e5e7eb; cursor: pointer; }
  .pf-switch-row:has(input:checked) { background: #f0f7ec; border-color: #c6e0b8; }
  .pf-switch-row .txt { flex: 1; min-width: 0; }
  .pf-switch-row .txt strong { display: block; font-size: 14px; font-weight: 600; color: #111827; }
  .pf-switch-row .txt span { display: block; font-size: 13px; color: #4b5563; margin-top: 3px; line-height: 1.45; font-weight: 400; }
  .pf-switch { position: relative; width: 52px; height: 30px; flex: 0 0 52px; }
  .pf-switch input { position: absolute; inset: 0; opacity: 0; margin: 0; cursor: pointer; }
  .pf-switch span { position: absolute; inset: 0; border-radius: 9999px; background: #9ca3af; transition: background-color 0.2s; pointer-events: none; }
  .pf-switch span::after { content: ''; position: absolute; top: 4px; left: 4px; width: 22px; height: 22px; border-radius: 50%; background: #ffffff; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3); transition: left 0.2s; }
  .pf-switch input:checked + span { background: #2e6417; }
  .pf-switch input:checked + span::after { left: 26px; }
  .pf-switch input:focus-visible + span { outline: 3px solid rgba(46, 100, 23, 0.35); outline-offset: 2px; }
  .pf-seg { display: flex; min-height: 44px; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
  .pf-seg label { flex: 1; display: flex; align-items: center; justify-content: center; font-weight: 500; font-size: 14px; cursor: pointer; color: #374151; position: relative; }
  .pf-seg label + label { border-left: 1px solid #d1d5db; }
  .pf-seg input { position: absolute; opacity: 0; }
  .pf-seg label:has(input:checked) { background: #2e6417; color: #ffffff; font-weight: 600; }
  .pf-seg label:has(input:focus-visible) { outline: 3px solid rgba(46, 100, 23, 0.35); outline-offset: -3px; }

  .pf-contact-row { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
  .pf-contact-row:last-child { border-bottom: none; }
  .pf-contact-row .material-icons { color: #2e6417; }
  .pf-contact-row small { display: block; font-size: 12.5px; color: #6b7280; }
  .pf-contact-row a { color: #2e6417; font-weight: 600; text-decoration: none; }

  @media (prefers-reduced-motion: reduce) {
    .pf-switch span, .pf-switch span::after { transition: none; }
  }

  @media (max-width: 640px) {
    .pf-cover { height: 140px; }
    .pf-head { padding: 0 18px 20px; }
    .pf-avatar { width: 112px; height: 112px; margin-top: -64px; font-size: 38px; }
    .pf-section { padding: 18px; }
    .pf-cards, .pf-squad { padding: 14px 18px 18px; }
  }
</style>
