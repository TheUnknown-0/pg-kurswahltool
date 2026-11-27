/* Kompakter QR-Encoder für die Präsentation: Byte-Modus (UTF-8), Fehlerkorrektur M, Versionen 1 bis 10.
   Reicht für Adressen bis 213 Bytes. Nach ISO/IEC 18004; Selbsttest: tools/praesentation/qrtest.py.
   KwQR.matrix(text) liefert ein Feld von Zeilen (true = dunkel), KwQR.svg(text, rand) ein SVG als Text. */
(function (root) {
  'use strict';
  // je Version: [Fehlerkorrektur-Bytes je Block, Blöcke Gruppe 1, Datenbytes Gruppe 1, Blöcke Gruppe 2, Datenbytes Gruppe 2]
  var EC_M = [null, [10, 1, 16, 0, 0], [16, 1, 28, 0, 0], [26, 1, 44, 0, 0], [18, 2, 32, 0, 0], [24, 2, 43, 0, 0],
    [16, 4, 27, 0, 0], [18, 4, 31, 0, 0], [22, 2, 38, 2, 39], [22, 3, 36, 2, 37], [26, 4, 43, 1, 44]];
  var ALIGN = [null, [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

  function gmul(x, y) { var z = 0; for (var i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11d); z ^= ((y >>> i) & 1) * x; } return z & 255; }
  function rsDivisor(n) {
    var r = []; for (var i = 0; i < n - 1; i++) r.push(0); r.push(1);
    var root = 1;
    for (i = 0; i < n; i++) {
      for (var j = 0; j < n; j++) { r[j] = gmul(r[j], root); if (j + 1 < n) r[j] ^= r[j + 1]; }
      root = gmul(root, 2);
    }
    return r;
  }
  function rsRemainder(data, div) {
    var r = div.map(function () { return 0; });
    data.forEach(function (b) {
      var f = b ^ r.shift(); r.push(0);
      for (var i = 0; i < div.length; i++) r[i] ^= gmul(div[i], f);
    });
    return r;
  }
  function utf8(s) {
    if (typeof TextEncoder !== 'undefined') return Array.prototype.slice.call(new TextEncoder().encode(s));
    var b = unescape(encodeURIComponent(s)), out = []; for (var i = 0; i < b.length; i++) out.push(b.charCodeAt(i)); return out;
  }

  function codewords(bytes) {
    var ver, t;
    for (ver = 1; ver <= 10; ver++) {
      t = EC_M[ver];
      if (4 + (ver < 10 ? 8 : 16) + bytes.length * 8 <= (t[1] * t[2] + t[3] * t[4]) * 8) break;
    }
    if (ver > 10) throw new Error('Text zu lang für einen QR-Code bis Version 10');
    var cap = (t[1] * t[2] + t[3] * t[4]) * 8, bits = [];
    function put(v, n) { for (var i = n - 1; i >= 0; i--) bits.push((v >>> i) & 1); }
    put(4, 4); put(bytes.length, ver < 10 ? 8 : 16);
    bytes.forEach(function (b) { put(b, 8); });
    put(0, Math.min(4, cap - bits.length));
    while (bits.length % 8) bits.push(0);
    var data = [];
    for (var i = 0; i < bits.length; i += 8) { var v = 0; for (var j = 0; j < 8; j++) v = (v << 1) | bits[i + j]; data.push(v); }
    for (var p = 0; data.length < cap / 8; p++) data.push(p % 2 ? 0x11 : 0xec);
    // in Blöcke teilen, Fehlerkorrektur anhängen, verschränken
    var blocks = [], ecs = [], div = rsDivisor(t[0]), k = 0;
    for (var g = 0; g < t[1] + t[3]; g++) {
      var len = g < t[1] ? t[2] : t[4], blk = data.slice(k, k + len); k += len;
      blocks.push(blk); ecs.push(rsRemainder(blk, div));
    }
    var out = [], maxLen = Math.max(t[2], t[4]);
    for (i = 0; i < maxLen; i++) blocks.forEach(function (b) { if (i < b.length) out.push(b[i]); });
    for (i = 0; i < t[0]; i++) ecs.forEach(function (e) { out.push(e[i]); });
    return { ver: ver, data: out };
  }

  function build(cw, mask) {
    var ver = cw.ver, n = ver * 4 + 17, m = [], fn = [], x, y, i;
    for (y = 0; y < n; y++) { m.push([]); fn.push([]); for (x = 0; x < n; x++) { m[y].push(false); fn[y].push(false); } }
    function set(x, y, d) { m[y][x] = !!d; fn[y][x] = true; }
    for (i = 0; i < n; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
    [[3, 3], [n - 4, 3], [3, n - 4]].forEach(function (c) {
      for (var dy = -4; dy <= 4; dy++) for (var dx = -4; dx <= 4; dx++) {
        var xx = c[0] + dx, yy = c[1] + dy, d = Math.max(Math.abs(dx), Math.abs(dy));
        if (xx >= 0 && xx < n && yy >= 0 && yy < n) set(xx, yy, d !== 2 && d !== 4);
      }
    });
    var al = ALIGN[ver], last = al.length - 1;
    al.forEach(function (ay, a) {
      al.forEach(function (ax, b) {
        if ((a === 0 && b === 0) || (a === 0 && b === last) || (a === last && b === 0)) return;
        for (var dy = -2; dy <= 2; dy++) for (var dx = -2; dx <= 2; dx++) set(ax + dx, ay + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
      });
    });
    // Formatinformation (Stufe M = 00) und Versionsinformation
    var data = mask, rem = data;
    for (i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
    var fb = ((data << 10) | rem) ^ 0x5412, bit = function (v, k) { return ((v >>> k) & 1) === 1; };
    for (i = 0; i <= 5; i++) set(8, i, bit(fb, i));
    set(8, 7, bit(fb, 6)); set(8, 8, bit(fb, 7)); set(7, 8, bit(fb, 8));
    for (i = 9; i < 15; i++) set(14 - i, 8, bit(fb, i));
    for (i = 0; i < 8; i++) set(n - 1 - i, 8, bit(fb, i));
    for (i = 8; i < 15; i++) set(8, n - 15 + i, bit(fb, i));
    set(8, n - 8, true);
    if (ver >= 7) {
      rem = ver; for (i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
      var vb = (ver << 12) | rem;
      for (i = 0; i < 18; i++) { var a = n - 11 + i % 3, b = Math.floor(i / 3); set(a, b, bit(vb, i)); set(b, a, bit(vb, i)); }
    }
    // Daten im Zickzack, dann Maske
    var bitsTotal = cw.data.length * 8, k = 0;
    for (var right = n - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (var v = 0; v < n; v++) for (var j = 0; j < 2; j++) {
        x = right - j; var up = ((right + 1) & 2) === 0; y = up ? n - 1 - v : v;
        if (!fn[y][x] && k < bitsTotal) { m[y][x] = bit(cw.data[k >>> 3], 7 - (k & 7)); k++; }
      }
    }
    var MASK = [function (x, y) { return (x + y) % 2 === 0; }, function (x, y) { return y % 2 === 0; }, function (x) { return x % 3 === 0; },
      function (x, y) { return (x + y) % 3 === 0; }, function (x, y) { return (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; },
      function (x, y) { return x * y % 2 + x * y % 3 === 0; }, function (x, y) { return (x * y % 2 + x * y % 3) % 2 === 0; },
      function (x, y) { return ((x + y) % 2 + x * y % 3) % 2 === 0; }][mask];
    for (y = 0; y < n; y++) for (x = 0; x < n; x++) if (!fn[y][x] && MASK(x, y)) m[y][x] = !m[y][x];
    return m;
  }

  function penalty(m) {
    var n = m.length, p = 0, x, y, dark = 0;
    function lines(get) {
      for (var a = 0; a < n; a++) {
        var run = 1, s = '';
        for (var b = 0; b < n; b++) {
          s += get(a, b) ? '1' : '0';
          if (b > 0 && get(a, b) === get(a, b - 1)) { run++; if (run === 5) p += 3; else if (run > 5) p++; } else run = 1;
        }
        var re = /(?=(10111010000|00001011101))/g; while (re.exec(s)) { p += 40; re.lastIndex++; }
      }
    }
    lines(function (a, b) { return m[a][b]; });
    lines(function (a, b) { return m[b][a]; });
    for (y = 0; y < n - 1; y++) for (x = 0; x < n - 1; x++) { var c = m[y][x]; if (c === m[y][x + 1] && c === m[y + 1][x] && c === m[y + 1][x + 1]) p += 3; }
    for (y = 0; y < n; y++) for (x = 0; x < n; x++) if (m[y][x]) dark++;
    return p + Math.floor(Math.abs(dark * 20 - n * n * 10) / (n * n)) * 10;
  }

  function matrix(text, mask) {
    var cw = codewords(utf8(String(text)));
    if (mask !== undefined) return build(cw, mask);
    var best = null, bestP = Infinity;
    for (var k = 0; k < 8; k++) { var mm = build(cw, k), pp = penalty(mm); if (pp < bestP) { best = mm; bestP = pp; } }
    return best;
  }

  function svg(text, margin) {
    var m = matrix(text), n = m.length, q = margin || 0, d = '';
    for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) if (m[y][x]) d += 'M' + (x + q) + ' ' + (y + q) + 'h1v1h-1z';
    var s = n + 2 * q;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + s + ' ' + s + '" shape-rendering="crispEdges" role="img" aria-label="QR-Code">' +
      '<rect width="' + s + '" height="' + s + '" fill="#fff"/><path d="' + d + '" fill="#000"/></svg>';
  }

  root.KwQR = { matrix: matrix, svg: svg };
  if (typeof module !== 'undefined' && module.exports) module.exports = root.KwQR;
})(typeof window !== 'undefined' ? window : this);
