{{-- Shared pop-up (<dialog>) styles: result pop-up, Log Score pop-up frame. Include inside @push('styles'). --}}
<style>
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

  @media (max-width: 640px) {
    .goal-cols,
    .result-board {
      grid-template-columns: 1fr;
    }
  }
</style>
