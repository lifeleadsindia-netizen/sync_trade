    /* TOAST */
    function toast(m) {
      const t = document.getElementById('toast');
      t.textContent = m;
      t.classList.add('show');
      clearTimeout(t._h);
      t._h = setTimeout(() => t.classList.remove('show'), 4200);
    }

    /* WALLET CONNECT (BNB Smart Chain / BEP-20) & DAPP AUTO-LOGIN */
    const BSC = {
      chainId: '0x38',
      chainName: 'BNB Smart Chain',
      nativeCurrency: {
        name: 'BNB',
        symbol: 'BNB',
        decimals: 18
      },
      rpcUrls: ['https://bsc-dataseed.binance.org/'],
      blockExplorerUrls: ['https://bscscan.com/']
    };
    let account = null;
    const short = a => a.slice(0, 6) + '…' + a.slice(-4);
    const isMemberAuthenticated = @json(session()->has('MEMBER_ID'));
    const memberDashboardUrl = @json(url('member/dashboard?entry=login'));
    const sponsorId = @json((string) $sponsorId);
    const registerBaseUrl = @json(url('/member/register/' . ($sponsorId ?? session('sponsorid', '1'))));
    const wasExplicitlyLoggedOut = @json((bool) ($loggedOut ?? false));

@include('frontend.wallet-provider-lookup')

    let eip6963Providers = [];
    window.addEventListener('eip6963:announceProvider', function(e) {
      if (e && e.detail && !eip6963Providers.some(p => p.info.uuid === e.detail.info.uuid)) {
        eip6963Providers.push(e.detail);
      }
    });
    window.dispatchEvent(new Event('eip6963:requestProvider'));

    function identifyWallet(provider, info = null) {
      const rdns = String((info && info.rdns) || '').toLowerCase();
      const rawName = String((info && info.name) || '').trim();
      const lowerName = rawName.toLowerCase();

      if (rdns.includes('safepal') || (provider && provider.isSafePal) || lowerName.includes('safepal')) {
        return { key: 'safepal', name: 'SafePal', shortCode: 'SP', icon: (info && info.icon) || '', priority: 1 };
      }
      if (rdns.includes('tokenpocket') || (provider && provider.isTokenPocket) || lowerName.includes('tokenpocket')) {
        return { key: 'tokenpocket', name: 'TokenPocket', shortCode: 'TP', icon: (info && info.icon) || '', priority: 2 };
      }
      if (rdns.includes('trust') || (provider && (provider.isTrust || provider.isTrustWallet)) || lowerName.includes('trust')) {
        return { key: 'trust', name: 'Trust Wallet', shortCode: 'TW', icon: (info && info.icon) || '', priority: 4 };
      }
      if (
        rdns.includes('metamask') ||
        lowerName.includes('metamask') ||
        (provider && provider.isMetaMask && !provider.isTrust && !provider.isTrustWallet && !provider.isSafePal && !provider.isTokenPocket && !provider.isOkxWallet && !provider.isBitKeep)
      ) {
        return { key: 'metamask', name: 'MetaMask', shortCode: 'MM', icon: (info && info.icon) || '', priority: 3 };
      }
      if (rdns.includes('okx') || (provider && provider.isOkxWallet) || lowerName.includes('okx')) {
        return { key: 'okx', name: 'OKX Wallet', shortCode: 'OKX', icon: (info && info.icon) || '', priority: 5 };
      }
      if (rdns.includes('bitget') || rdns.includes('bitkeep') || (provider && provider.isBitKeep) || lowerName.includes('bitget') || lowerName.includes('bitkeep')) {
        return { key: 'bitget', name: 'Bitget Wallet', shortCode: 'BG', icon: (info && info.icon) || '', priority: 6 };
      }

      const fallbackName = rawName || 'Web3 Wallet';
      const fallbackKey = rdns || fallbackName.toLowerCase().replace(/[^a-z0-9]+/g, '-');
      return { key: fallbackKey, name: fallbackName, shortCode: 'W3', icon: (info && info.icon) || '', priority: 99 };
    }

    function detectAvailableWallets() {
      const wallets = [];
      const seenKeys = new Set();
      const seenProviders = new Set();

      function addCandidate(provider, info = null) {
        if (!provider || typeof provider.request !== 'function') return;
        if (seenProviders.has(provider)) return;
        const meta = identifyWallet(provider, info);
        if (seenKeys.has(meta.key)) return;
        seenProviders.add(provider);
        seenKeys.add(meta.key);
        wallets.push({
          key: meta.key,
          name: meta.name,
          shortCode: meta.shortCode,
          icon: meta.icon,
          priority: meta.priority,
          provider
        });
      }

      for (const detail of eip6963Providers) {
        if (detail && detail.provider) {
          addCandidate(detail.provider, detail.info || null);
        }
      }

      if (window.ethereum && Array.isArray(window.ethereum.providers)) {
        for (const p of window.ethereum.providers) {
          addCandidate(p, null);
        }
      }

      for (const [provider, info] of namedWalletProviders()) addCandidate(provider, info);
      if (window.ethereum) addCandidate(window.ethereum, null);

      wallets.sort((a, b) => a.priority - b.priority);
      return wallets;
    }

    function getProvider() {
      const wallets = detectAvailableWallets();
      if (!wallets.length) return null;
      try {
        const savedKey = sessionStorage.getItem('st_selected_wallet');
        if (savedKey) {
          const matched = wallets.find(w => w.key === savedKey);
          if (matched) return matched.provider;
        }
      } catch (e) {}
      return wallets[0].provider;
    }

    function closeWalletSelectorModal() {
      const modal = document.getElementById('walletSelectorOverlay');
      if (modal) {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
      }
      hideDappOverlay();
    }

    (function bindWalletModalCloseHandlers() {
      const modal = document.getElementById('walletSelectorOverlay');
      const cancelBtn = document.getElementById('walletSelectorCancelBtn');
      if (cancelBtn) {
        cancelBtn.addEventListener('click', function(e) {
          e.preventDefault();
          closeWalletSelectorModal();
        });
      }
      if (modal) {
        modal.addEventListener('click', function(e) {
          if (e.target === modal) {
            closeWalletSelectorModal();
          }
        });
      }
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeWalletSelectorModal();
        }
      });
    })();

    function getWalletBrandSvg(key, shortCode = 'W3') {
      switch (key) {
        case 'trust':
          return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#0500FF"/><path d="M16 5.5c3.7 3 7.7 2.8 8.7 2.8-.2 9.4-1.3 13.5-8.7 18.2C8.6 21.8 7.5 17.7 7.3 8.3c1 0 5 .2 8.7-2.8z" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linejoin="round"/></svg>';
        case 'metamask':
          return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#FFF4EC"/><path d="M25.6 6.2L17.4 12.3l1.5-3.6 6.7-2.5z" fill="#E2761B"/><path d="M6.4 6.2l8.1 6.2-1.4-3.7-6.7-2.5z" fill="#E4761B"/><path d="M22.7 20.6l-2.2 3.3 4.7 1.3 1.3-4.5-3.8-.1zM5.5 20.7l1.3 4.5 4.7-1.3-2.2-3.3-3.8.1z" fill="#E4761B"/><path d="M11.2 14.7l-1.3 2 4.6.2-.2-5-3.1 2.8zm9.6 0l-3.2-2.9-.1 5.1 4.6-.2-1.3-2z" fill="#E4761B"/><path d="M11.5 23.9l2.8-1.4-2.4-1.9-.4 3.3zm6.2-1.4l2.8 1.4-.4-3.3-2.4 1.9z" fill="#D7C1B3"/><path d="M14.3 20.6l.3 1.9h2.8l.3-1.9-1.7-1-1.7 1z" fill="#233447"/></svg>';
        case 'safepal':
          return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#4A6CF7"/><path d="M10.2 9.5h11.6v3.4h-7.8l7.8 4.4v5.2H10.2v-3.4h7.8l-7.8-4.4V9.5z" fill="#FFFFFF"/></svg>';
        case 'tokenpocket':
          return '<svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#2980FE"/><path d="M8.5 11.2h15v3.2h-5.8v9.4h-3.4v-9.4H8.5v-3.2z" fill="#FFFFFF"/><circle cx="21.5" cy="20.2" r="2.8" fill="#FFFFFF"/></svg>';
        default:
          return shortCode || 'W3';
      }
    }

    function openWalletSelectorModal(wallets, dappMode = false) {
      const modal = document.getElementById('walletSelectorOverlay');
      const listEl = document.getElementById('walletSelectorList');
      if (!modal || !listEl) return;

      listEl.innerHTML = '';
      wallets.forEach(wallet => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'wallet-picker-item';

        const left = document.createElement('span');
        left.className = 'wallet-picker-left';

        const iconWrap = document.createElement('span');
        iconWrap.className = 'wallet-picker-icon';
        if (wallet.icon) {
          const img = document.createElement('img');
          img.src = wallet.icon;
          img.alt = wallet.name;
          iconWrap.appendChild(img);
        } else {
          iconWrap.innerHTML = getWalletBrandSvg(wallet.key, wallet.shortCode);
        }

        const label = document.createElement('span');
        label.textContent = wallet.name;

        const arrow = document.createElement('span');
        arrow.className = 'wallet-picker-arrow';
        arrow.textContent = wallet.provider ? 'Connect →' : 'Install →';

        left.appendChild(iconWrap);
        left.appendChild(label);
        btn.appendChild(left);
        btn.appendChild(arrow);

        btn.addEventListener('click', () => {
          if (!wallet.provider) {
            window.open(wallet.installUrl, '_blank', 'noopener');
            toast(wallet.name + ' is not installed in this browser. Install it, then reload this page.');
            return;
          }
          closeWalletSelectorModal();
          try {
            sessionStorage.setItem('st_selected_wallet', wallet.key);
          } catch (e) {}
          connectWithProvider(wallet.provider, dappMode, wallet.name);
        });

        listEl.appendChild(btn);
      });

      modal.classList.add('show');
      modal.setAttribute('aria-hidden', 'false');
    }

    /* On Android an intent link pinned to the app's package opens the installed app; elsewhere use the app's own scheme. */
    function buildAppLink(scheme, path, androidPackage, fallbackUrl) {
      if (/Android/i.test(navigator.userAgent || '')) {
        return 'intent://' + path + '#Intent;scheme=' + scheme + ';package=' + androidPackage +
          ';S.browser_fallback_url=' + encodeURIComponent(fallbackUrl) + ';end';
      }
      return scheme + '://' + path;
    }

    function copyTextNow(text) {
      const field = document.createElement('textarea');
      field.value = text;
      field.setAttribute('readonly', '');
      field.style.cssText = 'position:fixed; top:0; opacity:0;';
      document.body.appendChild(field);
      field.select();
      let copied = false;
      try {
        copied = document.execCommand('copy');
      } catch (err) {}
      field.remove();
      return copied;
    }

    /* Trust Wallet 26.47.17+ opens but ignores the page address in deep links, so the user pastes it there. */
    function showTrustWalletSteps(wallet, pageUrl, linkCopied = false) {
      const listEl = document.getElementById('walletSelectorList');
      if (!listEl) return;

      listEl.innerHTML = `
        <div style="text-align:left; font-size:.9rem; line-height:1.6;">
          <b>Website did not open in Trust Wallet?</b>
          <ol style="margin:8px 0 12px 18px; padding:0;">
            <li>${linkCopied ? 'The website link is already copied.' : 'Copy the website link below.'}</li>
            <li>Open Trust Wallet and tap the search icon.</li>
            <li>Paste the link and open it.</li>
          </ol>
          <input type="text" id="trustPageUrl" readonly style="width:100%; padding:10px; border-radius:10px; border:1px solid rgba(255,255,255,.2); background:rgba(255,255,255,.06); color:inherit; font-size:.8rem;">
        </div>
        <button type="button" id="trustCopyBtn" class="wallet-picker-item" style="justify-content:center;">${linkCopied ? 'Link Copied ✓' : 'Copy Link'}</button>
        <a id="trustOpenBtn" class="wallet-picker-item" style="justify-content:center;">Open Trust Wallet →</a>
      `;
      const input = document.getElementById('trustPageUrl');
      input.value = pageUrl;
      document.getElementById('trustOpenBtn').href = wallet.deepLink;
      document.getElementById('trustCopyBtn').addEventListener('click', async e => {
        const button = e.currentTarget;
        let copied = false;
        try {
          await navigator.clipboard.writeText(pageUrl);
          copied = true;
        } catch (err) {
          input.select();
          copied = document.execCommand('copy');
        }
        button.textContent = copied ? 'Link Copied ✓' : 'Press and hold the link to copy';
      });
    }

    const walletConnectProjectId = @json((string) config('services.walletconnect.project_id'));
    const walletConnectBufferShimUrl = @json(asset('front_assets/vendor/walletconnect/buffer-shim.js'));
    const walletConnectScriptUrl = @json(asset('front_assets/vendor/walletconnect/sign-client-2.21.0.umd.js'));
    const walletReturnUrl = @json(asset('wallet-return.html'));
    let walletConnectClient = null;

    /* Tells the wallet return page (opened in another tab) how far the login is. */
    function setWalletLoginState(step, url = '', wallet = 'Trust Wallet') {
      try {
        localStorage.setItem('st_wallet_login', JSON.stringify({ step, url, wallet, at: Date.now() }));
      } catch (e) {}
    }

    const trustRequestMaxAgeMs = 4 * 60 * 1000;
    let trustRequest = null;
    let trustPlainConnect = false;

    async function createTrustRequest() {
      const client = await getWalletConnectClient();
      if (trustPlainConnect) {
        const { uri, approval } = await client.connect({
          optionalNamespaces: {
            eip155: {
              chains: ['eip155:56'],
              methods: ['personal_sign'],
              events: ['accountsChanged', 'chainChanged']
            }
          }
        });
        return { client, uri, response: async () => ({ session: await approval() }) };
      }

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const nonceResponse = await fetch("{{ route('walletLoginNonce') }}", {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
      });
      if (!nonceResponse.ok) throw new Error('Could not start wallet verification.');
      const { nonce } = await nonceResponse.json();

      // Connect and sign in one approval. Wallets without support get a normal connect request instead.
      const { uri, response } = await client.authenticate({
        chains: ['eip155:56'],
        domain: window.location.host,
        uri: window.location.origin,
        nonce,
        statement: 'Sign in to prove you own this wallet. It costs no gas and sends no transaction.'
      });
      return { client, uri, response };
    }

    /* Prepared when the wallet list opens, so tapping Trust Wallet can open the app straight away. */
    function prepareTrustRequest() {
      if (trustRequest && Date.now() - trustRequest.createdAt < trustRequestMaxAgeMs) return trustRequest;
      const entry = { createdAt: Date.now(), ready: null };
      entry.promise = createTrustRequest().then(request => {
        // Start listening now; the result is awaited later, only if the user picks Trust Wallet.
        const result = request.response();
        result.catch(() => {});
        entry.ready = { client: request.client, uri: request.uri, result };
        return entry.ready;
      });
      entry.promise.catch(() => {
        if (trustRequest === entry) trustRequest = null;
      });
      trustRequest = entry;
      return entry;
    }

    async function getWalletConnectClient() {
      if (walletConnectClient) return walletConnectClient;
      if (!window['@walletconnect/sign-client']) {
        for (const src of [walletConnectBufferShimUrl, walletConnectScriptUrl]) {
          await new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = () => reject(new Error('WalletConnect could not be loaded.'));
            document.head.appendChild(script);
          });
        }
      }
      walletConnectClient = await window['@walletconnect/sign-client'].SignClient.init({
        projectId: walletConnectProjectId,
        metadata: {
          name: 'SYNC TRADE',
          description: 'SYNC TRADE wallet login',
          url: window.location.origin,
          icons: [],
          // Where the wallet sends the user after approval. The page picks up the login finished by this tab.
          redirect: { native: walletReturnUrl, universal: walletReturnUrl }
        }
      });
      return walletConnectClient;
    }

    function trustWalletConnectLink(query) {
      if (/Android/i.test(navigator.userAgent || '')) {
        return buildAppLink('trust', 'wc?' + query, 'com.wallet.crypto.trustapp', 'https://trustwallet.com/download');
      }
      return 'https://link.trustwallet.com/wc?' + query;
    }

    function showTrustConnectStep(title, detail, href = '') {
      const listEl = document.getElementById('walletSelectorList');
      if (!listEl) return;
      listEl.innerHTML = `
        <div style="text-align:center; font-size:.9rem; line-height:1.6;">
          <b id="trustStepTitle"></b>
          <p id="trustStepDetail" style="margin:6px 0 12px;"></p>
        </div>
        <a id="trustStepLink" class="wallet-picker-item" style="justify-content:center;">Open Trust Wallet →</a>
      `;
      document.getElementById('trustStepTitle').textContent = title;
      document.getElementById('trustStepDetail').textContent = detail;
      const link = document.getElementById('trustStepLink');
      if (href) {
        link.href = href;
      } else {
        link.style.display = 'none';
      }
    }

    function withTimeout(promise, ms) {
      return Promise.race([
        promise,
        new Promise((resolve, reject) => setTimeout(() => reject(new Error('WalletConnect timed out.')), ms))
      ]);
    }

    /* Connects and signs through WalletConnect: the page stays in this browser and Trust Wallet only approves. */
    async function connectTrustWithWalletConnect(wallet, pageUrl) {
      const entry = prepareTrustRequest();
      const appLinkFor = uri => trustWalletConnectLink('uri=' + encodeURIComponent(uri));
      const showApprove = uri => showTrustConnectStep(
        'Approve in Trust Wallet',
        'Tap Connect and stay in Trust Wallet for a moment. If it asks you to sign, approve that too.',
        appLinkFor(uri)
      );
      setWalletLoginState('started');
      if (entry.ready) {
        // The tapped link is opening the app right now; replace it only after that.
        const readyUri = entry.ready.uri;
        setTimeout(() => {
          if (trustRequest === entry) showApprove(readyUri);
        }, 300);
      } else {
        showTrustConnectStep('Please wait', 'Preparing a secure connection…');
      }
      if (entry.handled) return;
      entry.handled = true;
      try {
        const wasReady = entry.ready !== null;
        const { client, uri, result } = await withTimeout(entry.promise, 20000);
        if (!wasReady) {
          showApprove(uri);
          // iOS only opens the app from a real tap, so the button is used there.
          if (/Android/i.test(navigator.userAgent || '')) window.location.href = appLinkFor(uri);
        }

        const { auths, session } = await result;
        if (trustRequest === entry) trustRequest = null;
        if (auths && auths.length) {
          const { p: payload, s: proof } = auths[0];
          const signedAddress = payload.iss.split(':').pop();
          setConnected(signedAddress);
          const verified = await validateAndRedirect(signedAddress, false, 0, {
            message: client.formatAuthMessage({ request: payload, iss: payload.iss }),
            signature: proof.s
          });
          if (session) client.disconnect({ topic: session.topic, reason: { code: 6000, message: 'Login finished' } }).catch(() => {});
          if (!verified) throw new Error('Wallet signature was not accepted.');
          return;
        }

        const accounts = (session.namespaces.eip155 && session.namespaces.eip155.accounts) || [];
        const bscAccount = accounts.find(a => a.startsWith('eip155:56:'));
        if (!bscAccount) throw new Error('BNB Smart Chain was not approved.');
        const address = bscAccount.split(':')[2];

        client.once('session_request_sent', event => {
          const signLink = trustWalletConnectLink('requestId=' + event.id + '&sessionTopic=' + session.topic);
          setWalletLoginState('sign', signLink);
          showTrustConnectStep('One step left: Sign', 'Sign the message in Trust Wallet. No gas fee is charged.', signLink);
        });

        let signError = null;
        activeProvider = {
          request: async request => {
            try {
              return await client.request({ topic: session.topic, chainId: 'eip155:56', request });
            } catch (err) {
              signError = err;
              throw err;
            }
          }
        };
        setConnected(address);
        const verified = await validateAndRedirect(address, false);
        client.disconnect({ topic: session.topic, reason: { code: 6000, message: 'Login finished' } }).catch(() => {});
        if (signError) throw signError;
        if (!verified) throw new Error('Wallet signature was not accepted.');
      } catch (err) {
        console.error('WalletConnect error:', err);
        if (trustRequest && trustRequest !== entry) return; // An older request expired; a newer one is in use.
        trustRequest = null;
        trustPlainConnect = true;
        setWalletLoginState('failed');
        toast('Trust Wallet connection did not finish. You can use the link instead.');
        showTrustWalletSteps(wallet, pageUrl);
      }
    }

    function openMobileWalletAppModal() {
      const modal = document.getElementById('walletSelectorOverlay');
      const listEl = document.getElementById('walletSelectorList');
      if (!modal || !listEl) return;

      const deepLinkUrlObj = new URL(window.location.href);
      deepLinkUrlObj.searchParams.delete('logged_out');
      deepLinkUrlObj.searchParams.set('autoconnect', '1');
      if (sponsorId && sponsorId !== '1') {
        deepLinkUrlObj.searchParams.set('ref', sponsorId);
      }
      const currentUrl = deepLinkUrlObj.toString();
      const strippedUrl = currentUrl.replace(/^https?:\/\//i, '');
      const mobileWallets = [
        {
          key: 'safepal',
          name: 'SafePal',
          shortCode: 'SP',
          deepLink: buildAppLink(
            'safepalwallet',
            'dapp?url=' + encodeURIComponent(currentUrl) + '&lang=en',
            'io.safepal.wallet',
            'https://link.safepal.io/dapp?url=' + encodeURIComponent(currentUrl)
          )
        },
        {
          key: 'tokenpocket',
          name: 'TokenPocket',
          shortCode: 'TP',
          deepLink: 'tpdapp://open?params=' + encodeURIComponent(JSON.stringify({ url: currentUrl, chain: 'BSC', source: 'sync_trade' }))
        },
        {
          key: 'metamask',
          name: 'MetaMask',
          shortCode: 'MM',
          deepLink: 'https://link.metamask.io/dapp/' + strippedUrl
        },
        {
          key: 'trust',
          name: 'Trust Wallet',
          shortCode: 'TW',
          deepLink: buildAppLink(
            'trust',
            'open_url?coin_id=20000714&url=' + encodeURIComponent(currentUrl),
            'com.wallet.crypto.trustapp',
            'https://trustwallet.com/download'
          )
        }
      ];

      // Separate script: if it is missing, the other wallets fall back to their plain app links.
      const otherLogins = walletConnectProjectId && typeof walletLogins !== 'undefined' ? walletLogins : null;
      if (walletConnectProjectId) prepareTrustRequest();
      if (otherLogins) otherLogins.prepareAll();

      const subtitleEl = modal.querySelector('.dapp-sub');
      if (subtitleEl) subtitleEl.textContent = otherLogins ? 'Choose a wallet and approve the login in its app.' : 'Choose a wallet. This website will open inside its app.';

      listEl.innerHTML = '';
      mobileWallets.forEach(wallet => {
        const link = document.createElement('a');
        link.href = wallet.deepLink;
        link.className = 'wallet-picker-item';
        link.innerHTML = `
          <span class="wallet-picker-left">
            <span class="wallet-picker-icon">${getWalletBrandSvg(wallet.key, wallet.shortCode)}</span>
            <span>${wallet.name}</span>
          </span>
          <span class="wallet-picker-arrow">Open App →</span>
        `;
        link.addEventListener('click', e => {
          if (otherLogins && otherLogins.has(wallet.key)) {
            otherLogins.start(wallet.key, e, link, wallet.deepLink);
            return;
          }
          if (otherLogins) otherLogins.leave();
          if (wallet.key === 'trust') {
            if (walletConnectProjectId) {
              const { ready } = prepareTrustRequest();
              if (ready) {
                link.href = trustWalletConnectLink('uri=' + encodeURIComponent(ready.uri));
              } else {
                e.preventDefault();
              }
              connectTrustWithWalletConnect(wallet, currentUrl);
              return;
            }
            // The app opens straight away; the help below is only seen if the user has to come back.
            const linkCopied = copyTextNow(currentUrl);
            setTimeout(() => showTrustWalletSteps(wallet, currentUrl, linkCopied), 300);
            return;
          }
          closeWalletSelectorModal();
          let appOpened = false;
          const onHide = () => {
            if (document.hidden) appOpened = true;
          };
          document.addEventListener('visibilitychange', onHide, { once: true });
          setTimeout(() => {
            document.removeEventListener('visibilitychange', onHide);
            if (!appOpened) {
              toast('If ' + wallet.name + ' did not open, please open this site inside ' + wallet.name + ' DApp Browser.');
            }
          }, 2000);
        });
        listEl.appendChild(link);
      });

      modal.classList.add('show');
      modal.setAttribute('aria-hidden', 'false');
    }

    function isMobileDappEnvironment() {
      const provider = getProvider();
      if (!provider) return false;
      const ua = navigator.userAgent || '';
      const isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(ua);
      const isWalletUA = /\b(TrustWallet|MetaMaskMobile|SafePal|TokenPocket|BitKeep|BitgetWallet|OKApp|imToken|CoinbaseWallet|MathWallet)\b|Trust\//i.test(ua);
      return isMobile || isWalletUA;
    }

    function setDappFlagCookie(enabled) {
      try {
        if (enabled) {
          document.cookie = 'sync_trade_is_dapp=1; path=/; max-age=31536000; SameSite=Lax';
        } else {
          document.cookie = 'sync_trade_is_dapp=; path=/; max-age=0; SameSite=Lax';
        }
      } catch (e) {}
    }

    async function waitForDappProvider(timeoutMs = 1200) {
      const existing = getProvider();
      if (existing) {
        return existing;
      }

      return new Promise(resolve => {
        let settled = false;
        const finish = () => {
          if (settled) return;
          settled = true;
          window.removeEventListener('ethereum#initialized', onInit);
          clearInterval(poll);
          clearTimeout(timer);
          resolve(getProvider());
        };
        const onInit = () => finish();
        window.addEventListener('ethereum#initialized', onInit, { once: true });
        const poll = setInterval(() => {
          window.dispatchEvent(new Event('eip6963:requestProvider'));
          if (getProvider()) finish();
        }, 100);
        const timer = setTimeout(finish, timeoutMs);
      });
    }

    function isBscChain(chainId) {
      if (chainId === undefined || chainId === null) return false;
      if (typeof chainId === 'number') return chainId === 56;
      const str = String(chainId).trim().toLowerCase();
      return str === '0x38' || str === '56' || parseInt(str, 16) === 56;
    }

    async function ensureBscNetwork(provider) {
      try {
        const currentChain = await provider.request({ method: 'eth_chainId' });
        if (isBscChain(currentChain)) {
          return true;
        }
      } catch (err) {}

      try {
        await provider.request({
          method: 'wallet_switchEthereumChain',
          params: [{ chainId: BSC.chainId }]
        });
        return true;
      } catch (sw) {
        const code = sw && (sw.code || (sw.data && sw.data.originalError && sw.data.originalError.code));
        const msg = String((sw && sw.message) || '').toLowerCase();
        if (code === 4902 || msg.includes('unrecognized chain') || msg.includes('not added') || msg.includes('add')) {
          try {
            await provider.request({
              method: 'wallet_addEthereumChain',
              params: [BSC]
            });
            await provider.request({
              method: 'wallet_switchEthereumChain',
              params: [{ chainId: BSC.chainId }]
            });
            return true;
          } catch (addErr) {
            console.warn('Unable to add/switch BSC:', addErr);
          }
        }
        return false;
      }
    }

    const dappStepTimeoutMs = 10000;
    let dappStepTimer = null;

    /* A waiting step that gets no answer from the wallet offers the button, so the user never has to refresh. */
    function showDappOverlay(title, sub, showRetry = false, showDismiss = false) {
      const overlay = document.getElementById('dappAutoOverlay');
      if (!overlay) return;
      clearTimeout(dappStepTimer);
      if (!showRetry && !showDismiss) {
        dappStepTimer = setTimeout(() => showDappOverlay(
          'Waiting for Your Wallet',
          'If your wallet is not showing any request, tap below to continue.',
          true,
          true
        ), dappStepTimeoutMs);
      }
      const titleEl = document.getElementById('dappOverlayTitle');
      const subEl = document.getElementById('dappOverlaySub');
      const spinnerEl = document.getElementById('dappOverlaySpinner');
      const retryBtn = document.getElementById('dappRetryBtn');
      const dismissBtn = document.getElementById('dappDismissBtn');

      if (titleEl) titleEl.textContent = title;
      if (subEl) subEl.textContent = sub;
      if (spinnerEl) spinnerEl.style.display = showRetry ? 'none' : 'block';
      if (retryBtn) retryBtn.style.display = showRetry ? 'inline-flex' : 'none';
      if (dismissBtn) dismissBtn.style.display = showDismiss ? 'inline-block' : 'none';
      overlay.classList.add('show');
    }

    function showSignOverlay() {
      showDappOverlay('Verify Your Wallet', 'Please tap Sign in your wallet to continue. No gas fee is charged.', false, false);
    }

    function hideDappOverlay() {
      clearTimeout(dappStepTimer);
      const overlay = document.getElementById('dappAutoOverlay');
      if (overlay) overlay.classList.remove('show');
    }

    function setConnected(a) {
      account = a;
      const p = document.getElementById('walletAddr');
      if (p) {
        p.style.display = 'inline-block';
        p.textContent = short(a);
      }
    }

    let activeProvider = null;

@include('frontend.wallet-sign-request')

    /* Proves wallet ownership: the server issues a one-time message and the wallet signs it (no gas). */
    async function signWalletChallenge(provider, address, csrfToken, isDappMode = false) {
      const response = await fetch("{{ route('walletNonce') }}", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest",
          "Accept": "application/json",
          "X-CSRF-TOKEN": csrfToken
        },
        body: new URLSearchParams({ "address": address, "_token": csrfToken })
      });
      if (!response.ok) {
        const error = new Error('Could not start wallet verification.');
        error.httpStatus = response.status;
        throw error;
      }
      const { message } = await response.json();
      const hexMessage = '0x' + Array.from(new TextEncoder().encode(message), b => b.toString(16).padStart(2, '0')).join('');
      const params = [hexMessage, address];
      return isDappMode
        ? requestWalletSignature(provider, params)
        : provider.request({ method: 'personal_sign', params });
    }

    let isValidating = false;
    /* walletProof: message and signature already given by the wallet. Resolves to true once the server accepted the wallet. */
    async function validateAndRedirect(address, isDappMode = false, retryCount = 0, walletProof = null) {
      if (isValidating) {
        return false;
      }
      isValidating = true;
      toast('Connected: ' + short(address) + (walletProof ? '. Logging you in…' : '. Please sign the message in your wallet…'));
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

      try {
        if (isDappMode) showSignOverlay();
        const signature = walletProof
          ? walletProof.signature
          : await signWalletChallenge(activeProvider || getProvider(), address, csrfToken, isDappMode);
        if (isDappMode) {
          showDappOverlay('Signature Received', 'Logging you in…', false, false);
        }
        const response = await fetch("{{ route('addressValidate') }}", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest",
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: new URLSearchParams({
            "address": address,
            "signature": signature,
            "is_dapp_browser": isDappMode ? "1" : "0",
            ...(walletProof ? { "message": walletProof.message } : {}),
            ...(walletProof && walletProof.wallet ? { "wallet": walletProof.wallet } : {}),
            "_token": csrfToken
          })
        });

        if (response.status === 419 && retryCount < 1) {
          isValidating = false;
          window.location.reload();
          return false;
        }

        const data = await response.json();
        if (!response.ok) {
          account = null; // The wallet may have switched accounts, so the next try asks it again.
          throw new Error(data.message || 'Wallet verification failed.');
        }

        if (data.code === 1 || data.code === 0) {
          setWalletLoginState('done', data.redirect || (data.code === 1 ? memberDashboardUrl : registerBaseUrl));
        } else {
          setWalletLoginState('failed');
        }

        if (data.code === 1) {
          if (isDappMode) {
            showDappOverlay('Welcome Back!', 'Wallet verified. Opening your Member Dashboard…', false, false);
          }
          toast('Member verified! Redirecting to Member Dashboard…');
          setTimeout(() => {
            window.location.replace(data.redirect || memberDashboardUrl);
          }, isDappMode ? 150 : 400);
        } else if (data.code === -1) {
          isValidating = false;
          if (isDappMode) {
            showDappOverlay('Account Notice', data.message || 'Your account is blocked. Please contact support.', false, true);
          }
          toast(data.message || 'Your account is blocked.');
        } else {
          isValidating = false;
          if (isDappMode) {
            showDappOverlay('Registration Required', 'Opening registration form on BNB Smart Chain…', false, false);
          }
          toast('New wallet detected. Redirecting to Member Registration…');
          setTimeout(() => {
            window.location.replace(data.redirect || registerBaseUrl);
          }, isDappMode ? 150 : 500);
        }
        return true;
      } catch (err) {
        isValidating = false;
        console.error("Address validation error:", err);
        if (err && err.httpStatus === 419 && retryCount < 1) {
          window.location.reload();
          return false;
        }
        const rejected = err && (err.code === 4001 || String(err.message || '').toLowerCase().includes('reject'));
        if (isDappMode) {
          showDappOverlay(
            rejected ? 'Signature Required' : 'Connection Issue',
            rejected ? 'Sign the message to prove this wallet is yours. Tap below to try again.' : 'Could not verify your wallet right now. Please tap below to retry.',
            true,
            true
          );
        }
        toast(rejected ? 'Signature request rejected.' : 'Validation error. Please try again.');
        return false;
      }
    }

    let isConnecting = false;

    function bindAccountsChanged(provider, dappMode) {
      if (!provider || !provider.on || provider.__stAccountsBound) return;
      provider.__stAccountsBound = true;
      provider.on('accountsChanged', accs => {
        // Wallets also send this when the first connection is approved. connectWithProvider handles that one:
        // asking for a signature here would collide with the connect and network requests and get lost.
        if (isConnecting || isValidating) return;
        if (accs && accs.length) {
          // SafePal repeats this event for the account that is already connected, or before the user connects at all.
          if (account ? account.toLowerCase() === String(accs[0]).toLowerCase() : dappMode) return;
          setConnected(accs[0]);
          validateAndRedirect(accs[0], dappMode);
        } else if (!dappMode) {
          location.reload();
        }
      });
    }

    /* Starts the DApp login on a fresh page, because a request the wallet never answered cannot be cancelled. */
    function restartDappLogin() {
      const url = new URL(window.location.href);
      url.searchParams.delete('logged_out');
      url.searchParams.set('autoconnect', '1');
      url.hash = '';
      window.location.replace(url.toString());
    }

    async function connectWithProvider(provider, dappMode = false, walletLabel = '') {
      setDappFlagCookie(dappMode);
      activeProvider = provider;
      isConnecting = true;

      try {
        let accs = [];
        let connectPopupShown = false;
        if (dappMode) {
          try {
            accs = await provider.request({ method: 'eth_accounts' });
          } catch (silentErr) {
            accs = [];
          }
          // Some wallets report no account although this page is already connected; do not ask for permission again.
          if ((!accs || !accs.length) && account) accs = [account];
        }

        if (!accs || !accs.length) {
          connectPopupShown = true;
          accs = await provider.request({ method: 'eth_requestAccounts' });
        }

        if (!accs || !accs[0]) {
          if (dappMode) {
            showDappOverlay('DApp Wallet Ready', 'Tap below to enter directly with your DApp wallet on BNB Smart Chain.', true, true);
          } else {
            toast('No account selected.');
          }
          return;
        }

        if (dappMode) {
          showDappOverlay('Wallet Connected', 'Verifying your account…', false, false);
        } else {
          // Not in wallet apps: they show one more popup for a network change, and signing in does not need it.
          await ensureBscNetwork(provider);
        }

        bindAccountsChanged(provider, dappMode);
        // Wallet apps can drop a request sent while their previous popup is still closing.
        if (dappMode && connectPopupShown) await new Promise(resolve => setTimeout(resolve, 1200));

        setConnected(accs[0]);
        await validateAndRedirect(accs[0], dappMode);
      } catch (e) {
        console.error(e);
        const rejected = e && (e.code === 4001 || String(e.message || '').toLowerCase().includes('reject'));
        if (dappMode) {
          showDappOverlay(
            'Connect DApp Wallet',
            rejected ? 'Wallet authorization was cancelled. Tap below whenever you are ready.' : 'Tap below to continue directly with your wallet.',
            true,
            true
          );
          toast(rejected ? 'Connection request rejected.' : 'Tap Continue with DApp Wallet.');
        } else {
          toast(rejected ? 'Connection request rejected.' : ((walletLabel || 'Wallet') + ' connection failed.'));
        }
      } finally {
        isConnecting = false;
      }
    }

    async function connectWallet(fromDappOverlay = false) {
      if (isMemberAuthenticated) {
        window.location.href = memberDashboardUrl;
        return;
      }

      if ((isConnecting || isValidating) && (fromDappOverlay || isMobileDappEnvironment())) {
        // First tap repeats a sign request the wallet dropped; if that is not answered either, start over.
        if (resendWalletSignature(1)) {
          showSignOverlay();
        } else {
          restartDappLogin();
        }
        return;
      }

      if (isMobileBrowser() && !getProvider()) {
        if (hasWalletAppTraces()) showDappOverlay('Opening Your Wallet', 'Waiting for your wallet to connect…', false, false);
        await waitForDappProvider(walletWaitMs());
      } else if (fromDappOverlay) {
        await waitForDappProvider(400);
      }
      if (isConnecting || isValidating) return; // The automatic login started while this call was waiting.

      const dappMode = fromDappOverlay || isMobileDappEnvironment();
      const wallets = detectAvailableWallets();

      if (!wallets.length) {
        // The wallet list only helps outside a wallet app, where it opens the app.
        if (hasWalletAppTraces() || (isMobileBrowser() && !document.getElementById('walletSelectorOverlay'))) {
          showDappOverlay('Wallet Not Ready', 'Your wallet app did not connect to this page yet. Unlock the wallet, then tap below.', true, true);
          return;
        }
        if (dappMode) {
          hideDappOverlay();
        }
        if (isMobileBrowser()) {
          openMobileWalletAppModal();
          return;
        }
        toast('No Web3 wallet extension found. Please install SafePal, TokenPocket, MetaMask, or Trust Wallet.');
        return;
      }

      if (wallets.length === 1) {
        try {
          sessionStorage.setItem('st_selected_wallet', wallets[0].key);
        } catch (e) {}
        await connectWithProvider(wallets[0].provider, dappMode, wallets[0].name);
        return;
      }

      // Inside a wallet's own browser every injected provider belongs to that wallet, so never ask again.
      if (isMobileDappEnvironment()) {
        const own = wallets.find(w => w.provider === window.ethereum) || wallets[0];
        await connectWithProvider(own.provider, dappMode, own.name);
        return;
      }

      if (dappMode && fromDappOverlay) {
        hideDappOverlay();
      }
      openWalletSelectorModal(wallets, dappMode);
    }

    /* Support help: ?wallet_debug=1 shows what the wallet app gives to this page. */
    if (new URLSearchParams(window.location.search).get('wallet_debug') === '1') {
      document.addEventListener('DOMContentLoaded', () => setTimeout(() => {
        const names = ['ethereum', 'trustwallet', 'trustWallet', '_tw_', 'safepalProvider', 'safepal', 'tokenpocket', 'okxwallet', 'bitkeep'];
        const box = document.createElement('pre');
        box.style.cssText = 'position:fixed; left:0; right:0; bottom:0; z-index:10200; margin:0; padding:12px; white-space:pre-wrap; word-break:break-word; font-size:12px; background:#fff; color:#000;';
        box.textContent = [
          'Browser: ' + navigator.userAgent,
          ...names.map(name => name + ': ' + (window[name] ? (walletProviderFrom(window[name]) ? 'ready' : 'no provider') : '-')),
          'eip6963: ' + (eip6963Providers.map(p => p.info.name).join(', ') || '-'),
          'detected: ' + (detectAvailableWallets().map(w => w.name).join(', ') || 'none')
        ].join('\n');
        document.body.appendChild(box);
      }, 4000));
    }

    // Automatic DApp entry runs inside Mobile Wallet DApp Browsers or when arriving with ?autoconnect=1 + injected provider
    document.addEventListener('DOMContentLoaded', async () => {
      const urlParams = new URLSearchParams(window.location.search);
      const hasAutoConnectParam = urlParams.get('autoconnect') === '1';
      const provider = await waitForDappProvider(isMobileBrowser() ? 10000 : 1200);
      const dappMode = isMobileDappEnvironment() || (hasAutoConnectParam && !!provider);
      setDappFlagCookie(dappMode);

      bindAccountsChanged(provider, dappMode);

      if (!hasAutoConnectParam && (!dappMode || wasExplicitlyLoggedOut)) {
        return;
      }

      if (hasAutoConnectParam && !provider) {
        return;
      }

      if (isMemberAuthenticated) {
        window.location.replace(memberDashboardUrl);
        return;
      }

      if (isConnecting || isValidating) return; // The user already tapped Connect Wallet.

      closeWalletSelectorModal(); // It may be open if the wallet added its provider late.
      showDappOverlay('DApp Browser Detected', 'Connecting your wallet on BNB Smart Chain…', false, false);
      await connectWallet(true);
    });
