<script>
  /*
   * WalletConnect login for TokenPocket and SafePal. Trust Wallet has its own code in index.blade.php.
   * MetaMask is left out on purpose: it has no connect-and-sign over WalletConnect, so opening this website
   * inside MetaMask (its plain app link in index.blade.php) is quicker.
   * Every wallet gets its own client, storage, request and server login code: one WalletConnect client can only
   * keep a single connect-and-sign request, so sharing it would break the login of the other wallets.
   */
  const walletLogins = (() => {
    const isAndroid = /Android/i.test(navigator.userAgent || '');
    const requestMaxAgeMs = 4 * 60 * 1000;
    let activeWalletKey = '';
    let nonceQueue = Promise.resolve();

    /* The library is loaded by the Trust Wallet request. Waiting for it also keeps session writes one at a time. */
    async function waitForTrustRequest() {
      if (!trustRequest && !window['@walletconnect/sign-client']) prepareTrustRequest();
      if (trustRequest) await trustRequest.promise.catch(() => {});
      if (!window['@walletconnect/sign-client']) throw new Error('WalletConnect could not be loaded.');
    }

    /* One at a time: parallel requests would overwrite each other's login code in the session. */
    function fetchLoginNonce(walletKey) {
      const run = async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetch("{{ route('walletLoginNonce') }}", {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
          body: new URLSearchParams({ wallet: walletKey })
        });
        if (!response.ok) throw new Error('Could not start wallet verification.');
        return (await response.json()).nonce;
      };
      const next = nonceQueue.then(run);
      nonceQueue = next.catch(() => {});
      return next;
    }

    function createWalletLogin({ key, name, link }) {
      let clientPromise = null;
      let request = null;
      let plainConnect = false;

      function getClient() {
        if (!clientPromise) {
          clientPromise = window['@walletconnect/sign-client'].SignClient.init({
            projectId: walletConnectProjectId,
            customStoragePrefix: 'st-' + key,
            metadata: {
              name: 'SYNC TRADE',
              description: 'SYNC TRADE wallet login',
              url: window.location.origin,
              icons: [],
              redirect: { native: walletReturnUrl, universal: walletReturnUrl }
            }
          });
          clientPromise.catch(() => {
            clientPromise = null;
          });
        }
        return clientPromise;
      }

      async function createRequest() {
        await waitForTrustRequest();
        const client = await getClient();
        if (plainConnect) {
          const { uri, approval } = await client.connect({
            optionalNamespaces: {
              eip155: {
                chains: ['eip155:56'],
                methods: ['personal_sign'],
                events: ['accountsChanged', 'chainChanged']
              }
            }
          });
          return { client, uri, result: approval().then(session => ({ session })) };
        }

        const { uri, response } = await client.authenticate({
          chains: ['eip155:56'],
          domain: window.location.host,
          uri: window.location.origin,
          nonce: await fetchLoginNonce(key),
          statement: 'Sign in to prove you own this wallet. It costs no gas and sends no transaction.'
        });
        return { client, uri, result: response() };
      }

      function prepare() {
        if (request && Date.now() - request.createdAt < requestMaxAgeMs) return request;
        const entry = { createdAt: Date.now(), ready: null, handled: false };
        entry.promise = createRequest().then(ready => {
          ready.result.catch(() => {});
          entry.ready = ready;
          return ready;
        });
        entry.promise.catch(() => {
          if (request === entry) request = null;
        });
        request = entry;
        return entry;
      }

      const connectLink = uri => link('uri=' + encodeURIComponent(uri));

      function showStep(title, detail, buttons = []) {
        const listEl = document.getElementById('walletSelectorList');
        if (!listEl || activeWalletKey !== key) return;
        const text = document.createElement('div');
        text.style.cssText = 'text-align:center; font-size:.9rem; line-height:1.6;';
        const heading = document.createElement('b');
        heading.textContent = title;
        const paragraph = document.createElement('p');
        paragraph.style.margin = '6px 0 12px';
        paragraph.textContent = detail;
        text.append(heading, paragraph);
        listEl.replaceChildren(text, ...buttons.map(({ label, href, onClick }) => {
          const button = document.createElement('a');
          button.className = 'wallet-picker-item';
          button.style.justifyContent = 'center';
          button.textContent = label;
          button.href = href;
          if (onClick) button.addEventListener('click', onClick);
          return button;
        }));
      }

      const showApprove = uri => showStep(
        'Approve in ' + name,
        'Tap Connect and stay in ' + name + ' for a moment. If it asks you to sign, approve that too.',
        [{ label: 'Open ' + name + ' →', href: connectLink(uri) }]
      );

      async function login(entry) {
        const { client, uri, result } = entry.ready || await withTimeout(entry.promise, 25000);
        if (entry.openWhenReady) {
          showApprove(uri);
          // iOS only opens the app from a real tap, so the button is used there.
          if (isAndroid && activeWalletKey === key) window.location.href = connectLink(uri);
        }

        const { auths, session } = await result;
        if (request === entry) request = null;
        activeWalletKey = key;
        const endSession = () => {
          if (session) client.disconnect({ topic: session.topic, reason: { code: 6000, message: 'Login finished' } }).catch(() => {});
        };

        if (auths && auths.length) {
          const { p: payload, s: proof } = auths[0];
          const address = payload.iss.split(':').pop();
          setConnected(address);
          const verified = await validateAndRedirect(address, false, 0, {
            wallet: key,
            message: client.formatAuthMessage({ request: payload, iss: payload.iss }),
            signature: proof.s
          });
          endSession();
          if (!verified) throw new Error('Wallet signature was not accepted.');
          return;
        }

        const accounts = (session.namespaces.eip155 && session.namespaces.eip155.accounts) || [];
        const bscAccount = accounts.find(a => a.startsWith('eip155:56:'));
        if (!bscAccount) {
          endSession();
          throw new Error('BNB Smart Chain was not approved.');
        }
        const address = bscAccount.split(':')[2];
        client.once('session_request_sent', event => {
          const signLink = link('requestId=' + event.id + '&sessionTopic=' + session.topic);
          setWalletLoginState('sign', signLink, name);
          showStep('One step left: Sign', 'Sign the message in ' + name + '. No gas fee is charged.', [{ label: 'Open ' + name + ' →', href: signLink }]);
        });
        activeProvider = {
          request: signRequest => client.request({ topic: session.topic, chainId: 'eip155:56', request: signRequest })
        };
        setConnected(address);
        const verified = await validateAndRedirect(address, false);
        endSession();
        if (!verified) throw new Error('Wallet signature was not accepted.');
      }

      /* Runs inside the tap: points the tapped link at the app, or holds it back until the request is ready. */
      function start(event, linkEl, websiteLink) {
        activeWalletKey = key;
        const entry = prepare();
        setWalletLoginState('started', '', name);
        if (entry.ready) {
          const { uri } = entry.ready;
          linkEl.href = connectLink(uri);
          setTimeout(() => {
            if (request === entry) showApprove(uri);
          }, 300);
        } else {
          event.preventDefault();
          entry.openWhenReady = true;
          showStep('Please wait', 'Preparing a secure connection…');
        }
        if (entry.handled) return;
        entry.handled = true;
        login(entry).catch(err => {
          console.error(name + ' login error:', err);
          if (request && request !== entry) return; // An older request expired; a newer one is in use.
          request = null;
          plainConnect = true;
          if (activeWalletKey !== key) return; // The user moved on to another wallet.
          setWalletLoginState('failed', '', name);
          showStep(name + ' login did not finish', 'Try again, or open this website inside ' + name + '.', [
            { label: 'Try Again', href: '#', onClick: e => start(e, e.currentTarget, websiteLink) },
            { label: 'Open Website in ' + name + ' →', href: websiteLink }
          ]);
          prepare();
        });
      }

      return { prepare, start };
    }

    const tokenpocket = createWalletLogin({
      key: 'tokenpocket',
      name: 'TokenPocket',
      link: query => buildAppLink('tpoutside', 'wc?' + query, 'vip.mytokenpocket', 'https://www.tokenpocket.pro/en/download/app')
    });

    const safepal = createWalletLogin({
      key: 'safepal',
      name: 'SafePal',
      link: query => isAndroid
        ? buildAppLink('safepalwallet', 'wc?' + query, 'io.safepal.wallet', 'https://www.safepal.com/download')
        : 'https://link.safepal.io/wc?' + query
    });

    const wallets = { tokenpocket, safepal };

    return {
      prepareAll: () => Object.values(wallets).forEach(wallet => wallet.prepare()),
      has: key => key in wallets,
      start: (key, event, linkEl, websiteLink) => wallets[key].start(event, linkEl, websiteLink),
      leave: () => {
        activeWalletKey = '';
      }
    };
  })();
</script>
