// Konfirmasi sebelum menghapus
document.addEventListener('submit', function (ev) {
  var msg = ev.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) ev.preventDefault();
});

// Isi data buku otomatis dari API eksternal Open Library (berdasarkan ISBN)
(function () {
  var btn = document.getElementById('olFill');
  if (!btn) return;
  var msg = document.getElementById('olMsg');
  function say(t, bad) { msg.textContent = t; msg.style.color = bad ? '#b3261e' : ''; }
  btn.addEventListener('click', function () {
    var isbn = (document.getElementById('isbn').value || '').replace(/[^0-9Xx]/g, '');
    if (isbn.length !== 10 && isbn.length !== 13) { say('Isi ISBN 10 atau 13 digit dulu.', true); return; }
    say('Mengambil data dari Open Library…');
    btn.disabled = true;
    fetch('https://openlibrary.org/api/books?bibkeys=ISBN:' + isbn + '&format=json&jscmd=data')
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var b = d['ISBN:' + isbn];
        if (!b) { say('ISBN tidak ditemukan di Open Library. Isi manual saja.', true); return; }
        function set(id, v) { var el = document.getElementById(id); if (el && v) el.value = v; }
        set('title', b.title + (b.subtitle ? ': ' + b.subtitle : ''));
        set('author', (b.authors || []).map(function (a) { return a.name; }).join(', '));
        set('publisher', (b.publishers || []).map(function (p) { return p.name; }).join(', '));
        var y = (b.publish_date || '').match(/\d{4}/);
        if (y) set('year', y[0]);
        say('Data terisi dari Open Library. Periksa lagi sebelum menyimpan.');
      })
      .catch(function () { say('Gagal terhubung ke Open Library. Isi manual saja.', true); })
      .finally(function () { btn.disabled = false; });
  });
})();
