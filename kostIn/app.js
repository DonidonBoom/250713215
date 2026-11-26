// app.js -> satu-satunya JavaScript: hitung total di halaman booking.
// (Harga asli tetap dihitung ulang oleh server saat disimpan.)
function $(id) { return document.getElementById(id); }

function rp(n) {
  return 'Rp ' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function hitung() {
  var bulan = parseInt($('dur').value, 10);
  var harga = parseInt($('sw').title, 10);     // harga per bulan
  var biaya = parseInt($('biaya').title, 10);  // biaya layanan
  $('lbl').innerHTML = 'Sewa ' + bulan + ' bulan';
  $('sw').innerHTML  = rp(harga * bulan);
  $('tot').innerHTML = rp(harga * bulan + biaya);
}
