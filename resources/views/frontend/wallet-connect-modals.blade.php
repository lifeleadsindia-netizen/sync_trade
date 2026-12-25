  <!-- DAPP AUTO-CONNECT OVERLAY -->
  <div id="dappAutoOverlay" class="dapp-overlay" aria-hidden="true">
    <div class="dapp-card">
      <div class="dapp-net-pill">
        <span class="dapp-net-dot"></span>
        <span>BNB Smart Chain (BEP-20)</span>
      </div>
      <div class="dapp-spinner" id="dappOverlaySpinner"></div>
      <div class="dapp-title" id="dappOverlayTitle">DApp Wallet Detected</div>
      <div class="dapp-sub" id="dappOverlaySub">Connecting your wallet on BNB Smart Chain and checking your account…</div>
      <div class="dapp-actions">
        <button type="button" class="btn" id="dappRetryBtn" style="display: none; width: 100%; justify-content: center;" onclick="connectWallet(true)">
          Continue with DApp Wallet
        </button>
        <button type="button" class="dapp-dismiss-btn" id="dappDismissBtn" style="display: none;" onclick="hideDappOverlay()">
          Browse Website
        </button>
      </div>
    </div>
  </div>

  @if (! \App\Services\DappAuthService::isDappBrowserRequest(request()))
  <!-- MULTI-WALLET SELECTOR MODAL -->
  <div id="walletSelectorOverlay" class="dapp-overlay" aria-hidden="true">
    <div class="dapp-card">
      <div class="dapp-net-pill">
        <span class="dapp-net-dot"></span>
        <span>BNB Smart Chain (Default)</span>
      </div>
      <div class="dapp-title">Choose Wallet</div>
      <div class="dapp-sub">{{ $walletPickerSubtitle ?? 'Multiple Web3 wallets detected. Choose a wallet to connect on BNB Smart Chain.' }}</div>
      <div class="wallet-picker-list" id="walletSelectorList"></div>
      <button type="button" id="walletSelectorCancelBtn" class="dapp-dismiss-btn" style="width: 100%; padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.12); background: rgba(255, 255, 255, 0.04); text-decoration: none; font-size: 0.85rem; font-weight: 600;" onclick="closeWalletSelectorModal()">Cancel</button>
    </div>
  </div>
  @endif
