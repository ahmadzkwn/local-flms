<style>
  .lg-wrap { max-width: 1180px; margin: 0 auto; }

  /* Headings + pills (mockup: big green title with a pill beside it) */
  .lg-heading {
    font-size: 34px;
    font-weight: 700;
    color: #2e6417;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px 26px;
    margin-bottom: 22px;
    line-height: 1.15;
  }

  .lg-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #2e6417;
    color: #ffffff;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px 8px 12px;
    border-radius: 9999px;
    border: none;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.2s;
  }
  .lg-pill:hover { background: #234d11; }
  .lg-pill .material-icons { font-size: 20px; }
  /* "Create League" / "Create Team": same size and filled plus icon on both pages */
  .lg-pill.create { font-size: 14px; padding: 10px 22px 10px 14px; }
  .lg-pill.light { background: #f0f7ec; color: #2e6417; border: 1px solid #c6e0b8; }
  .lg-pill.light:hover { background: #e6f2df; }

  .back-link { display: inline-block; color: #2e6417; font-size: 13.5px; font-weight: 600; text-decoration: none; margin-bottom: 18px; }
  .back-link:hover { text-decoration: underline; }

  /* Flash alerts */
  .alert { padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 20px; }
  .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
  .alert ul { margin: 6px 0 0 18px; }

  /* League cards */
  .lg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 28px; }

  .lg-card {
    position: relative;
    border: 1px solid #9ca3af;
    border-radius: 28px;
    padding: 24px 22px;
    background: #ffffff;
    min-height: 190px;
    display: flex;
    gap: 20px;
    color: inherit;
    text-decoration: none;
    transition: transform 0.15s, border-color 0.2s, box-shadow 0.2s;
  }
  a.lg-card:hover, .lg-card.clickable:hover { transform: translateY(-2px); border-color: #2e6417; box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06); }
  .lg-card-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
  .lg-card h3 { font-size: 20px; font-weight: 700; color: #111827; line-height: 1.25; word-wrap: break-word; }
  .lg-card h3 a { color: inherit; text-decoration: none; }
  .lg-card h3 a::after { content: ''; position: absolute; inset: 0; border-radius: 28px; } /* whole card clickable */
  .lg-card .card-actions { margin-top: auto; position: relative; z-index: 2; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .meta { font-size: 12.5px; color: #6b7280; line-height: 1.5; }
  .badges { display: flex; flex-wrap: wrap; gap: 6px; }

  /* Crest: sky, cloud and two hills (matches the mockup placeholder) */
  .lg-crest {
    position: relative;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    background: linear-gradient(180deg, #b9e3ff 0%, #e9f7ff 55%, #f6fcff 100%);
  }
  .lg-crest::before, .lg-crest::after { content: ''; position: absolute; border-radius: 50%; }
  .lg-crest::before { left: -25%; right: 5%; bottom: -42%; height: 74%; background: #c9e48a; }
  .lg-crest::after { left: 10%; right: -30%; bottom: -52%; height: 74%; background: #86a800; }
  .lg-crest .cloud { position: absolute; top: 14%; left: 36%; width: 30%; height: 12%; background: #ffffff; border-radius: 9999px; z-index: 1; }
  .lg-crest .cloud::before { content: ''; position: absolute; left: 22%; top: -70%; width: 50%; height: 140%; background: #ffffff; border-radius: 50%; }
  .lg-crest img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 2; }
  .lg-crest.sm { width: 44px; height: 44px; }
  .lg-crest.lg { width: 96px; height: 96px; }

  /* Badges */
  .badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11.5px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; white-space: nowrap; }
  .badge.green { background: #e6f2df; color: #2e6417; }
  .badge.lime { background: #b8f763; color: #1d440c; }
  .badge.amber { background: #fef3c7; color: #92400e; }
  .badge.gray { background: #f3f4f6; color: #374151; }
  .badge.red { background: #fee2e2; color: #991b1b; }
  .badge.blue { background: #e0f2fe; color: #075985; }

  /* Panels */
  .panel { border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px; background: #ffffff; }
  .panel h2 { font-size: 18px; font-weight: 700; color: #2e6417; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .panel h2 .material-icons { font-size: 22px; }
  .panel h2 .count { font-size: 12px; font-weight: 700; background: #63b328; color: #fff; padding: 1px 8px; border-radius: 9999px; }
  .panel-sub { font-size: 12.5px; color: #6b7280; margin: -6px 0 14px; line-height: 1.5; }
  .empty { font-size: 13.5px; color: #6b7280; }
  .stack { display: flex; flex-direction: column; gap: 22px; }

  .two-col { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 24px; align-items: start; }

  /* Buttons */
  .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: none; padding: 8px 14px; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
  .btn .material-icons { font-size: 17px; }
  .btn-green { background: #2e6417; color: #ffffff; }
  .btn-green:hover { background: #234d11; }
  .btn-light { background: #f0f7ec; color: #2e6417; border: 1px solid #c6e0b8; }
  .btn-light:hover { background: #e6f2df; }
  .btn-red { background: #fee2e2; color: #991b1b; }
  .btn-red:hover { background: #fecaca; }
  .btn-block { width: 100%; }
  .btn[disabled] { opacity: 0.5; cursor: not-allowed; }

  /* Forms */
  .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
  .field label, .label { font-size: 12.5px; font-weight: 600; color: #374151; }
  .field .hint { font-size: 11.5px; color: #6b7280; }
  .input { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-family: inherit; font-size: 13.5px; background: #ffffff; color: #111827; }
  .input:focus { outline: none; border-color: #2e6417; box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.12); }
  .input[disabled] { background: #f9fafb; color: #6b7280; }
  textarea.input { min-height: 96px; resize: vertical; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
  .form-grid.three { grid-template-columns: repeat(3, 1fr); }
  .error-text { font-size: 12px; color: #991b1b; }
  .check { display: flex; align-items: flex-start; gap: 8px; font-size: 13.5px; cursor: pointer; }
  .check input { margin-top: 3px; }

  /* Rows (teams / fixtures) */
  .row { border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 14px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; background: #ffffff; }
  .row + .row { margin-top: 10px; }
  .row-main { display: flex; align-items: center; gap: 12px; min-width: 0; }
  .row-title { font-size: 14px; font-weight: 700; color: #111827; }
  .row-title a { color: inherit; text-decoration: none; }
  .row-title a:hover { text-decoration: underline; }
  .row-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
  .round-title { font-size: 13px; font-weight: 700; color: #2e6417; text-transform: uppercase; letter-spacing: 0.04em; margin: 18px 0 10px; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
  .round-title:first-child { margin-top: 0; }
  .round-title span { font-size: 12px; font-weight: 500; color: #6b7280; text-transform: none; letter-spacing: 0; }
  .score-pill { font-size: 15px; font-weight: 700; color: #2e6417; background: #e6f2df; padding: 5px 14px; border-radius: 9999px; white-space: nowrap; }
  .vs-pill { font-size: 12px; font-weight: 700; color: #6b7280; background: #f3f4f6; padding: 5px 12px; border-radius: 9999px; }

  details.inline-edit summary { list-style: none; cursor: pointer; }
  details.inline-edit summary::-webkit-details-marker { display: none; }
  details.inline-edit[open] { flex-basis: 100%; }
  .inline-form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e5e7eb; }
  .inline-form .input { width: auto; flex: 1; min-width: 150px; }

  /* Standings table */
  .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .standings { width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 520px; }
  .standings th { text-align: center; font-size: 11.5px; font-weight: 700; color: #6b7280; text-transform: uppercase; padding: 8px 6px; border-bottom: 2px solid #e5e7eb; }
  .standings td { text-align: center; padding: 10px 6px; border-bottom: 1px solid #f3f4f6; }
  .standings th.team, .standings td.team { text-align: left; }
  .standings td.team a { color: #111827; font-weight: 600; text-decoration: none; }
  .standings td.pts { font-weight: 700; color: #2e6417; }
  .standings tr.mine td { background: #f0f7ec; }
  .pos { display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center; border-radius: 50%; font-weight: 700; font-size: 12px; background: #f3f4f6; }
  .pos.top { background: #b8f763; color: #1d440c; }

  /* Knockout bracket */
  .bracket { display: flex; gap: 22px; overflow-x: auto; padding: 0 1px 8px; -webkit-overflow-scrolling: touch; }
  .bracket-round { min-width: 210px; flex: 1; display: flex; flex-direction: column; }
  .bracket-round h3 { font-size: 12.5px; font-weight: 700; color: #2e6417; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 10px; text-align: center; }
  .bracket-matches { flex: 1; display: flex; flex-direction: column; justify-content: space-around; gap: 12px; }
  .b-match { border: 1px solid #d1d5db; border-radius: 10px; overflow: hidden; background: #ffffff; font-size: 13px; }
  .b-match a.b-link { display: block; text-align: center; font-size: 11.5px; font-weight: 600; color: #2e6417; padding: 5px; background: #f0f7ec; text-decoration: none; border-top: 1px solid #e5e7eb; }
  .b-side { display: flex; justify-content: space-between; gap: 8px; padding: 8px 10px; }
  .b-side + .b-side { border-top: 1px solid #f3f4f6; }
  .b-side.win { font-weight: 700; background: #f6fbf2; }
  .b-side.tbd { color: #9ca3af; font-style: italic; }
  .b-side .b-score { font-weight: 700; }
  .b-meta { font-size: 11px; color: #6b7280; padding: 4px 10px 6px; border-top: 1px solid #f3f4f6; }

  /* Join code */
  .code-box { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #f0f7ec; border: 1px dashed #63b328; border-radius: 12px; padding: 14px 16px; margin-bottom: 12px; }
  .code-box code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 22px; font-weight: 700; letter-spacing: 0.16em; color: #1d440c; word-break: break-all; }

  .pagination { display: flex; justify-content: center; gap: 12px; margin-top: 26px; }

  @media (max-width: 900px) {
    .two-col { grid-template-columns: minmax(0, 1fr); }
  }

  @media (max-width: 640px) {
    .lg-heading { font-size: 26px; gap: 12px 16px; }
    .lg-grid { grid-template-columns: 1fr; gap: 18px; }
    .lg-card { min-height: 0; padding: 18px; border-radius: 22px; gap: 14px; }
    .lg-card h3 { font-size: 17px; }
    .lg-card h3 a::after { border-radius: 22px; }
    .lg-crest { width: 64px; height: 64px; }
    .form-grid, .form-grid.three { grid-template-columns: 1fr; }
    .panel { padding: 16px; }
    .code-box code { font-size: 18px; letter-spacing: 0.1em; }
  }
</style>
