/*
 * The WalletConnect bundle calls Node's Buffer when it checks a connect-and-sign (wc_sessionAuthenticate) reply,
 * and browsers have no Buffer. This gives it only the calls it needs. It is a separate script and a `const`
 * on purpose: globalThis.Buffer stays undefined, so the bundle's own browser code paths are unchanged.
 */
const Buffer = (() => {
  class Bytes extends Uint8Array {
    toString(encoding = 'utf8') {
      if (encoding === 'hex') return Array.from(this, b => b.toString(16).padStart(2, '0')).join('');
      if (encoding === 'base64') return btoa(Array.from(this, b => String.fromCharCode(b)).join(''));
      return new TextDecoder().decode(this);
    }
  }
  return {
    from(input, encoding = 'utf8') {
      if (typeof input !== 'string') return Bytes.from(input);
      if (encoding === 'hex') return Bytes.from(input.match(/../g) || [], h => parseInt(h, 16));
      if (encoding === 'base64') {
        return Bytes.from(atob(input.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
      }
      return Bytes.from(new TextEncoder().encode(input));
    },
    isBuffer: () => false
  };
})();
