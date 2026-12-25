    /* DAPP AUTO-CONNECT OVERLAY */
    .dapp-overlay {
      position: fixed;
      inset: 0;
      z-index: 10050;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: rgba(8, 10, 14, 0.88);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
    }

    .dapp-overlay.show {
      display: flex;
    }

    .dapp-card {
      position: relative;
      z-index: 2;
      width: 100%;
      max-width: 400px;
      border-radius: 22px;
      padding: 28px 24px;
      text-align: center;
      background: linear-gradient(145deg, rgba(22, 26, 36, 0.96), rgba(11, 13, 19, 0.98));
      border: 1px solid rgba(245, 196, 81, 0.35);
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72), inset 0 1px 0 rgba(255, 255, 255, 0.08);
      color: #f8fafc;
    }

    .dapp-spinner {
      width: 58px;
      height: 58px;
      margin: 0 auto 16px;
      border-radius: 50%;
      border: 3px solid rgba(245, 196, 81, 0.18);
      border-top-color: #f5c451;
      border-right-color: #22c55e;
      animation: dappSpin 0.9s linear infinite;
    }

    @keyframes dappSpin {
      to {
        transform: rotate(360deg);
      }
    }

    .dapp-net-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 6px 12px;
      margin-bottom: 14px;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.03em;
      color: #f5c451;
      background: rgba(245, 196, 81, 0.12);
      border: 1px solid rgba(245, 196, 81, 0.32);
    }

    .dapp-net-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 8px #22c55e;
    }

    .dapp-title {
      font-size: 1.25rem;
      font-weight: 800;
      color: #ffffff;
      margin-bottom: 6px;
    }

    .dapp-sub {
      font-size: 0.85rem;
      color: #9aa4b8;
      line-height: 1.45;
      margin-bottom: 18px;
    }

    .dapp-actions {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    /* MULTI-WALLET SELECTOR MODAL */
    .wallet-picker-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-bottom: 14px;
      text-align: left;
    }

    .wallet-picker-item {
      position: relative;
      z-index: 2;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 12px 14px;
      border-radius: 14px;
      border: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(255, 255, 255, 0.04);
      color: #f8fafc;
      font-size: 0.92rem;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      touch-action: manipulation;
      -webkit-tap-highlight-color: transparent;
      transition: border-color 0.2s ease, background 0.2s ease, transform 0.15s ease;
    }

    .wallet-picker-item:hover {
      border-color: rgba(245, 196, 81, 0.65);
      background: rgba(245, 196, 81, 0.1);
      transform: translateY(-1px);
    }

    .wallet-picker-left {
      display: flex;
      align-items: center;
      gap: 11px;
      min-width: 0;
    }

    .wallet-picker-icon {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: rgba(245, 196, 81, 0.14);
      border: 1px solid rgba(245, 196, 81, 0.28);
      color: #f5c451;
      font-size: 0.95rem;
      flex-shrink: 0;
      overflow: hidden;
    }

    .wallet-picker-icon img {
      width: 22px;
      height: 22px;
      object-fit: contain;
    }

    .wallet-picker-arrow {
      font-size: 0.8rem;
      color: #9aa4b8;
      flex-shrink: 0;
    }

    .dapp-dismiss-btn {
      background: transparent;
      border: 0;
      color: #9aa4b8;
      font-size: 0.78rem;
      cursor: pointer;
      text-decoration: underline;
      padding: 6px;
    }
