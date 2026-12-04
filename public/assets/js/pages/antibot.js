// Verifica anti-bot dei moduli di registrazione e recupero password (vedi app/src/AntiBot.php).
// Il browser cerca il numero n per cui SHA-256(salt + n) è uguale al valore dato
// dal server: lo fa da solo mentre la persona compila il modulo.

const box = document.querySelector('[data-antibot]');
if (box) {
  const form = box.closest('form');
  const salt = form.querySelector('[name="ab_salt"]').value;
  const target = form.querySelector('[name="ab_challenge"]').value;
  const out = form.querySelector('[name="ab_number"]');
  const max = parseInt(box.dataset.max || '500000', 10);
  const button = form.querySelector('button[type="submit"]');
  const opened = Date.now();
  const MIN_MS = 3500; // il server rifiuta i moduli inviati prima di 3 secondi
  let done = false;
  let submitting = false;

  const send = () => {
    const wait = MIN_MS - (Date.now() - opened);
    if (wait > 0) { setTimeout(send, wait); return; }
    button.disabled = false;
    form.requestSubmit ? form.requestSubmit(button) : form.submit();
  };

  const solved = (n) => {
    out.value = String(n);
    done = true;
    if (submitting) send();
  };

  form.addEventListener('submit', (ev) => {
    if (done && Date.now() - opened >= MIN_MS) return;
    // la persona è stata più veloce del calcolo: si aspetta qualche istante
    ev.preventDefault();
    if (submitting) return;
    submitting = true;
    button.disabled = true;
    if (box.dataset.waiting) button.textContent = box.dataset.waiting;
    if (done) send();
  });

  solve(salt, target, max).then((n) => { if (n !== null) solved(n); });
}

async function solve(salt, target, max) {
  const enc = new TextEncoder();
  const subtle = window.crypto && window.crypto.subtle;
  const batch = 1000;
  for (let start = 0; start <= max; start += batch) {
    const end = Math.min(max, start + batch - 1);
    if (subtle) {
      const tries = [];
      for (let n = start; n <= end; n++) tries.push(subtle.digest('SHA-256', enc.encode(salt + n)));
      const hashes = await Promise.all(tries);
      for (let i = 0; i < hashes.length; i++) {
        if (hex(hashes[i]) === target) return start + i;
      }
    } else {
      // pagina senza https: SHA-256 scritto qui
      for (let n = start; n <= end; n++) {
        if (sha256Hex(salt + n) === target) return n;
      }
      await new Promise((r) => setTimeout(r, 0));
    }
  }
  return null;
}

function hex(buf) {
  const b = new Uint8Array(buf);
  let s = '';
  for (let i = 0; i < b.length; i++) s += b[i].toString(16).padStart(2, '0');
  return s;
}

// SHA-256 di una stringa ASCII (solo per le pagine senza crypto.subtle)
function sha256Hex(str) {
  const K = [
    0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
    0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
    0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
    0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
    0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
    0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
    0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
    0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
  ];
  const H = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
  const bytes = [];
  for (let i = 0; i < str.length; i++) bytes.push(str.charCodeAt(i) & 0xff);
  const bitLen = bytes.length * 8;
  bytes.push(0x80);
  while (bytes.length % 64 !== 56) bytes.push(0);
  for (let i = 7; i >= 0; i--) bytes.push(i >= 4 ? 0 : (bitLen >>> (i * 8)) & 0xff);
  const w = new Array(64);
  const rotr = (x, n) => (x >>> n) | (x << (32 - n));
  for (let off = 0; off < bytes.length; off += 64) {
    for (let i = 0; i < 16; i++) {
      w[i] = (bytes[off + i * 4] << 24) | (bytes[off + i * 4 + 1] << 16) | (bytes[off + i * 4 + 2] << 8) | bytes[off + i * 4 + 3];
    }
    for (let i = 16; i < 64; i++) {
      const s0 = rotr(w[i - 15], 7) ^ rotr(w[i - 15], 18) ^ (w[i - 15] >>> 3);
      const s1 = rotr(w[i - 2], 17) ^ rotr(w[i - 2], 19) ^ (w[i - 2] >>> 10);
      w[i] = (w[i - 16] + s0 + w[i - 7] + s1) | 0;
    }
    let [a, b, c, d, e, f, g, h] = H;
    for (let i = 0; i < 64; i++) {
      const t1 = (h + (rotr(e, 6) ^ rotr(e, 11) ^ rotr(e, 25)) + ((e & f) ^ (~e & g)) + K[i] + w[i]) | 0;
      const t2 = ((rotr(a, 2) ^ rotr(a, 13) ^ rotr(a, 22)) + ((a & b) ^ (a & c) ^ (b & c))) | 0;
      h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
    }
    H[0] = (H[0] + a) | 0; H[1] = (H[1] + b) | 0; H[2] = (H[2] + c) | 0; H[3] = (H[3] + d) | 0;
    H[4] = (H[4] + e) | 0; H[5] = (H[5] + f) | 0; H[6] = (H[6] + g) | 0; H[7] = (H[7] + h) | 0;
  }
  return H.map((x) => (x >>> 0).toString(16).padStart(8, '0')).join('');
}
