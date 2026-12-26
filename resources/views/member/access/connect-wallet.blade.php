<!DOCTYPE html>
<html lang="en">

<head>
  <title>Connect Wallet | {{ config('detailsApp.name') }}</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="Connect your wallet to register on {{ config('detailsApp.name') }}.">

  <link rel="icon" type="image/png" href="{{ asset('logo/favicon/favicon-96x96.png') }}" sizes="96x96" />
  <link rel="icon" type="image/svg+xml" href="{{ asset('logo/favicon/favicon.svg') }}" />
  <link rel="shortcut icon" href="{{ asset('logo/favicon/favicon.ico') }}" />
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('logo/favicon/apple-touch-icon.png') }}" />
  <link rel="stylesheet" href="{{ asset('uassets/css/member-auth.css') }}">
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
    }

    .connect-page {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 14px;
      padding: 24px;
      text-align: center;
    }

    .connect-page img {
      height: 110px;
      width: auto;
      max-width: 100%;
    }

    .connect-page h1 {
      margin: 0;
      font-size: 1.6rem;
    }

    .connect-page p {
      margin: 0;
      max-width: 380px;
      line-height: 1.5;
      color: var(--text-muted);
    }

    .btn {
      display: inline-flex;
      align-items: center;
      cursor: pointer;
      border: 0;
      border-radius: 12px;
      padding: 13px 26px;
      font: inherit;
      font-weight: 700;
      color: #1a1407;
      background: var(--gradient-primary);
    }

    #toast {
      position: fixed;
      bottom: 26px;
      left: 50%;
      z-index: 10100;
      width: max-content;
      max-width: 90vw;
      padding: 14px 22px;
      border: 1px solid var(--primary-gold);
      border-radius: 14px;
      background: #14161c;
      color: #e9ecf2;
      font-size: .9rem;
      visibility: hidden;
      transform: translateX(-50%) translateY(140px);
      transition: transform .35s ease, visibility .35s;
    }

    #toast.show {
      visibility: visible;
      transform: translateX(-50%) translateY(0);
    }

    @include('frontend.wallet-connect-styles')
  </style>
</head>

<body class="auth-page-bg">
  <main class="connect-page">
    <img src="{{ asset('logo/name-logo.png') }}" alt="{{ config('detailsApp.name') }}">
    <h1>Connect Your Wallet</h1>
    <p>Connect a wallet first. The registration form opens right after your wallet is verified.</p>
    <button type="button" class="btn" onclick="openRegistrationWalletList()">Connect Wallet</button>
  </main>

  <div id="toast" role="status"></div>

  @include('frontend.wallet-connect-modals', ['walletPickerSubtitle' => 'Choose a wallet to continue to registration.'])

  <script>
    @include('frontend.wallet-connect-script')

    const registrationWallets = [
      { key: 'metamask', name: 'MetaMask', shortCode: 'MM', installUrl: 'https://metamask.io/download/' },
      { key: 'trust', name: 'Trust Wallet', shortCode: 'TW', installUrl: 'https://trustwallet.com/download' },
      { key: 'tokenpocket', name: 'TokenPocket', shortCode: 'TP', installUrl: 'https://www.tokenpocket.pro/en/download/app' },
      { key: 'safepal', name: 'SafePal', shortCode: 'SP', installUrl: 'https://www.safepal.com/download' }
    ];

    /* Always lists the supported wallets, even if only one or none is installed. */
    function openRegistrationWalletList() {
      if (isMobileDappEnvironment() || hasWalletAppTraces()) {
        connectWallet(true);
        return;
      }
      if (/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '')) {
        openMobileWalletAppModal();
        return;
      }
      const detected = detectAvailableWallets();
      openWalletSelectorModal(registrationWallets.map(wallet => ({
        ...wallet,
        ...detected.find(found => found.key === wallet.key)
      })));
    }

    document.addEventListener('DOMContentLoaded', async () => {
      const provider = await waitForDappProvider(isMobileBrowser() ? walletWaitMs() : 1200);
      // Inside a wallet's own browser, or on its deep link, the shared script connects by itself.
      const connectsByItself = isMobileDappEnvironment() || hasWalletAppTraces()
        || (provider && new URLSearchParams(window.location.search).get('autoconnect') === '1');
      if (!connectsByItself) openRegistrationWalletList();
    });
  </script>
  @include('frontend.wallet-logins')
</body>

</html>
