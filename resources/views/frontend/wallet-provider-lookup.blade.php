    /* Some wallet objects are the provider itself, others only hold it: Trust Wallet uses window.trustwallet.ethereum. */
    function walletProviderFrom(source) {
      if (!source) return null;
      if (typeof source.request === 'function') return source;
      return source.ethereum && typeof source.ethereum.request === 'function' ? source.ethereum : null;
    }

    /* Providers that wallets add to the page under their own name. */
    function namedWalletProviders() {
      return [
        [window.safepalProvider || window.safepal, { name: 'SafePal', rdns: 'io.safepal' }],
        [window.tokenpocket, { name: 'TokenPocket', rdns: 'pro.tokenpocket' }],
        [window.trustwallet || window.trustWallet, { name: 'Trust Wallet', rdns: 'com.trustwallet.app' }],
        [window.okxwallet, { name: 'OKX Wallet', rdns: 'com.okex.wallet' }],
        [window.bitkeep, { name: 'Bitget Wallet', rdns: 'com.bitget.web3' }],
        [window.mathwallet, { name: 'MathWallet', rdns: 'org.mathwallet' }]
      ].map(([source, info]) => [walletProviderFrom(source), info]).filter(([provider]) => provider);
    }

    function isMobileBrowser() {
      return /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
    }

    /* True when the page is surely inside a wallet app, even if the wallet has not added its provider yet. */
    function hasWalletAppTraces() {
      return isMobileBrowser() && Boolean(
        window._tw_ || window.trustwallet || window.trustWallet || window.tokenpocket || window.safepalProvider || window.safepal
        || /\b(TrustWallet|MetaMaskMobile|SafePal|TokenPocket|BitKeep|BitgetWallet|OKApp|imToken|CoinbaseWallet|MathWallet)\b|Trust\//i.test(navigator.userAgent || '')
      );
    }

    /* Wallet apps can add their provider after the page has loaded, so a page inside an app waits longer for it. */
    function walletWaitMs() {
      const ua = navigator.userAgent || '';
      const isInsideApp = /; wv\)/.test(ua) || (/iPhone|iPad|iPod/i.test(ua) && !/Safari\//i.test(ua));
      return hasWalletAppTraces() || isInsideApp ? 3000 : 1000;
    }
