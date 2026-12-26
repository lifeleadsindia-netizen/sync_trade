    /* Sends one sign request and never repeats it by itself: wallets such as SafePal show every request as its own
       popup and queue them, so the user would have to approve the same login again and again. */
    let repeatPendingSignature = null;

    function requestWalletSignature(provider, params) {
      return new Promise((resolve, reject) => {
        const finish = (settle, value) => {
          repeatPendingSignature = null;
          settle(value);
        };
        const send = isRepeat => {
          Promise.resolve()
            .then(() => provider.request({ method: 'personal_sign', params }))
            .then(signature => finish(resolve, signature))
            .catch(err => {
              const rejected = err && (err.code === 4001 || String(err.message || '').toLowerCase().includes('reject'));
              // A repeat can fail with "request already pending"; the first request may still be answered.
              if (!isRepeat || rejected) finish(reject, err);
            });
        };

        let repeats = 0;
        repeatPendingSignature = maxRepeats => {
          if (repeats >= maxRepeats) return false;
          repeats++;
          send(true);
          return true;
        };
        send(false);
      });
    }

    /* Only for a tap by the user, when the wallet dropped the request. The same message is sent, so any answer is valid. */
    function resendWalletSignature(maxRepeats = Infinity) {
      return repeatPendingSignature ? repeatPendingSignature(maxRepeats) : false;
    }
