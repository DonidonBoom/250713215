/* ============================================================
   Kost.In - app.js
   Interaksi: navigasi, favorit, validasi unik, geolokasi,
   pratinjau foto, dan kalkulasi booking.
   ============================================================ */
(function () {
  'use strict';

  var body = document.body;
  var base = body ? (body.getAttribute('data-base') || '') : '';

  function byId(id) { return document.getElementById(id); }

  function csrfToken() {
    var m = document.querySelector('meta[name="csrf"]');
    return m ? m.getAttribute('content') : '';
  }

  function rupiah(n) {
    n = Math.round(Number(n) || 0);
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function toast(message, type) {
    var el = document.createElement('div');
    el.className = 'toast' + (type ? ' ' + type : '');
    el.setAttribute('role', 'status');
    el.textContent = message;
    document.body.appendChild(el);
    window.setTimeout(function () { el.classList.add('show'); }, 20);
    window.setTimeout(function () {
      el.classList.remove('show');
      window.setTimeout(function () {
        if (el.parentNode) { el.parentNode.removeChild(el); }
      }, 240);
    }, 2600);
  }

  /* ---------- Navigasi publik ---------- */
  var navToggle = byId('navToggle');
  var navLinks = byId('navLinks');
  if (navToggle && navLinks) {
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.addEventListener('click', function () {
      var open = navLinks.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    navLinks.addEventListener('click', function (ev) {
      if (ev.target && ev.target.tagName === 'A') {
        navLinks.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ---------- Favorit ---------- */
  window.toggleFav = function (id, el) {
    if (!id) { return; }
    var card = el && el.closest ? el.closest('.card') : null;
    var heart = card ? card.querySelector('.hb') : null;
    var buttons = card ? card.querySelectorAll('.hb, .btn') : [];

    function enableCard() {
      if (!card) { return; }
      var all = card.querySelectorAll('.hb, .btn');
      for (var k = 0; k < all.length; k++) { all[k].removeAttribute('disabled'); }
    }

    for (var i = 0; i < buttons.length; i++) { buttons[i].setAttribute('disabled', 'disabled'); }

    var payload = 'csrf=' + encodeURIComponent(csrfToken()) + '&id=' + encodeURIComponent(id);

    fetch(base + '/fav.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: payload
    }).then(function (res) {
      return res.json().then(function (data) { return { status: res.status, data: data }; });
    }).then(function (out) {
      var data = out.data || {};
      if (out.status === 401 && data.login) {
        window.location.href = data.login;
        return;
      }
      if (!data.ok) {
        enableCard();
        toast('Gagal memperbarui favorit. Silakan coba lagi.', 'err');
        return;
      }

      var hearts = document.querySelectorAll('#kost-' + id + ' .hb');
      for (var h = 0; h < hearts.length; h++) {
        hearts[h].classList.toggle('on', !!data.fav);
        hearts[h].removeAttribute('disabled');
      }

      if (!data.fav) {
        toast('Dihapus dari favorit.');
        if (byId('favEmpty') && card) { removeFavCard(card); }
      } else {
        toast('Ditambahkan ke favorit.');
      }

      var other = card ? card.querySelectorAll('.btn') : [];
      for (var b = 0; b < other.length; b++) { other[b].removeAttribute('disabled'); }
      if (heart) { heart.removeAttribute('disabled'); }
      enableCard();
    }).catch(function () {
      toast('Koneksi bermasalah. Coba lagi.', 'err');
      enableCard();
    });
  };

  function removeFavCard(card) {
    card.style.transition = 'opacity .2s ease, transform .2s ease';
    card.style.opacity = '0';
    card.style.transform = 'scale(.96)';
    window.setTimeout(function () {
      if (card.parentNode) { card.parentNode.removeChild(card); }
      updateFavCount();
    }, 210);
  }

  function updateFavCount() {
    var grid = byId('grid');
    var countEl = byId('favCount');
    var empty = byId('favEmpty');
    if (!grid) { return; }
    var count = grid.querySelectorAll('.card').length;
    if (countEl) {
      countEl.textContent = count + ' kost tersimpan';
    }
    if (empty) {
      empty.style.display = count === 0 ? '' : 'none';
    }
  }

  /* ---------- Filter mobile ---------- */
  window.toggleFilter = function () {
    var card = document.querySelector('.filter-card');
    if (!card) { return; }
    var shown = card.classList.toggle('show');
    if (shown) {
      var first = card.querySelector('input, select, button');
      if (first && first.focus) { first.focus(); }
    }
  };

  /* ---------- Deteksi username / email ---------- */
  function runCheck(input, form, hint) {
    var field = input.getAttribute('data-check');
    var value = input.value.trim();
    var exclude = input.getAttribute('data-exclude') || form.getAttribute('data-exclude') || '';
    var url = form.getAttribute('data-check-url');

    if (!field || !url) { return; }
    if (value === '') {
      input.setAttribute('data-check-state', '');
      if (hint) { hint.className = 'field-hint'; hint.textContent = ''; }
      return;
    }

    input.setAttribute('data-check-state', 'loading');
    if (hint) { hint.className = 'field-hint loading'; hint.textContent = 'Memeriksa ketersediaan...'; }

    var endpoint = url + '?field=' + encodeURIComponent(field) + '&value=' + encodeURIComponent(value)
      + (exclude ? '&exclude=' + encodeURIComponent(exclude) : '');

    fetch(endpoint, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      return res.json();
    }).then(function (data) {
      var good = !!(data && data.ok && data.available);
      input.setAttribute('data-check-state', good ? 'ok' : 'bad');
      if (hint) {
        hint.className = 'field-hint ' + (good ? 'ok' : 'bad');
        hint.textContent = (data && data.message) ? data.message : (good ? 'Tersedia.' : 'Tidak tersedia.');
      }
    }).catch(function () {
      input.setAttribute('data-check-state', '');
      if (hint) {
        hint.className = 'field-hint';
        hint.textContent = 'Tidak dapat memeriksa saat ini.';
      }
    });
  }

  function setupUniqueChecks() {
    var forms = document.querySelectorAll('form[data-check-url]');
    for (var f = 0; f < forms.length; f++) {
      (function (form) {
        var inputs = form.querySelectorAll('[data-check]');
        for (var i = 0; i < inputs.length; i++) {
          (function (input) {
            var hint = byId('hint-' + input.getAttribute('data-check'));
            var timer = null;

            input.addEventListener('input', function () {
              input.setAttribute('data-check-state', '');
              if (hint) { hint.className = 'field-hint'; hint.textContent = ''; }
              if (timer) { window.clearTimeout(timer); }
              timer = window.setTimeout(function () { runCheck(input, form, hint); }, 450);
            });

            input.addEventListener('blur', function () {
              if (timer) { window.clearTimeout(timer); }
              if (input.value.trim() !== '') { runCheck(input, form, hint); }
            });

            form.addEventListener('submit', function (ev) {
              if (input.getAttribute('data-check-state') === 'bad') {
                ev.preventDefault();
                input.focus();
                toast('Periksa kembali username/email Anda.', 'err');
              }
            });
          })(inputs[i]);
        }
      })(forms[f]);
    }
  }
  setupUniqueChecks();

  /* ---------- Kekuatan password (halaman daftar) ---------- */
  var pwInput = byId('pw');
  var pwHint = byId('hint-pw');
  if (pwInput && pwHint) {
    pwInput.addEventListener('input', function () {
      var v = pwInput.value;
      if (v === '') {
        pwHint.className = 'field-hint';
        pwHint.textContent = '';
      } else if (v.length < 8) {
        pwHint.className = 'field-hint bad';
        pwHint.textContent = 'Password minimal 8 karakter (' + v.length + '/8).';
      } else {
        pwHint.className = 'field-hint ok';
        pwHint.textContent = 'Password memenuhi syarat.';
      }
    });
  }

  /* ---------- Nama berkas terpilih ---------- */
  window.tampilNamaFile = function (input, targetId) {
    var target = byId(targetId);
    if (!target) { return; }
    var files = input && input.files ? input.files : [];
    if (!files.length) {
      target.textContent = 'Belum ada berkas dipilih';
      return;
    }
    var names = [];
    for (var i = 0; i < files.length; i++) { names.push(files[i].name); }
    target.textContent = names.join(', ');
  };

  /* ---------- Pratinjau + crop foto profil (geser & zoom) ---------- */
  var cropState = { img: null, zoom: 1, x: 0, y: 0 };

  function cropGeometry(size) {
    var img = cropState.img;
    if (!img) { return null; }
    var base = Math.max(size / img.width, size / img.height);
    var scale = base * cropState.zoom;
    var w = img.width * scale;
    var h = img.height * scale;
    var maxX = Math.max(0, (w - size) / 2);
    var maxY = Math.max(0, (h - size) / 2);
    cropState.x = Math.max(-maxX, Math.min(maxX, cropState.x));
    cropState.y = Math.max(-maxY, Math.min(maxY, cropState.y));
    return { w: w, h: h, dx: (size - w) / 2 + cropState.x, dy: (size - h) / 2 + cropState.y };
  }

  function drawCrop() {
    var canvas = byId('cropCanvas');
    if (!canvas) { return; }
    var ctx = canvas.getContext('2d');
    var size = canvas.width;
    ctx.clearRect(0, 0, size, size);
    ctx.fillStyle = '#EAF3FF';
    ctx.fillRect(0, 0, size, size);
    var g = cropGeometry(size);
    if (!g) { return; }
    ctx.drawImage(cropState.img, g.dx, g.dy, g.w, g.h);
  }

  window.avatarCropper = function (input) {
    var file = input && input.files ? input.files[0] : null;
    var box = byId('avatarCropper');
    if (!file) { return; }
    window.tampilNamaFile(input, 'avatarFileName');
    if (!/^image\//.test(file.type)) {
      toast('Pilih berkas gambar JPG, PNG, atau WEBP.', 'err');
      input.value = '';
      window.tampilNamaFile(input, 'avatarFileName');
      return;
    }
    var reader = new FileReader();
    reader.onload = function (ev) {
      var img = new Image();
      img.onload = function () {
        cropState.img = img;
        cropState.zoom = 1;
        cropState.x = 0;
        cropState.y = 0;
        var zoom = byId('cropZoom');
        if (zoom) { zoom.value = '1'; }
        if (box) { box.style.display = 'block'; }
        if (byId('avatarPreview')) { byId('avatarPreview').style.display = 'none'; }
        drawCrop();
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  };

  window.avatarCropCancel = function () {
    var box = byId('avatarCropper');
    var input = byId('foto');
    var crop = byId('fotoCrop');
    if (box) { box.style.display = 'none'; }
    if (input) { input.value = ''; }
    if (crop) { crop.value = ''; }
    window.tampilNamaFile(input, 'avatarFileName');
    cropState.img = null;
  };

  window.avatarCropApply = function () {
    if (!cropState.img) { toast('Pilih foto terlebih dahulu.', 'err'); return; }
    var out = document.createElement('canvas');
    out.width = 480;
    out.height = 480;
    var ctx = out.getContext('2d');
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, 480, 480);
    var g = cropGeometry(480);
    ctx.drawImage(cropState.img, g.dx, g.dy, g.w, g.h);

    var data = out.toDataURL('image/jpeg', 0.92);
    var crop = byId('fotoCrop');
    if (crop) { crop.value = data; }
    var preview = byId('avatarPreview');
    if (preview) { preview.src = data; preview.style.display = 'block'; }
    var box = byId('avatarCropper');
    if (box) { box.style.display = 'none'; }
    toast('Foto siap diunggah. Tekan "Upload Foto".');
  };

  (function setupCropper() {
    var stage = byId('cropStage');
    var canvas = byId('cropCanvas');
    var zoom = byId('cropZoom');
    if (zoom && canvas) {
      zoom.addEventListener('input', function () {
        cropState.zoom = parseFloat(zoom.value) || 1;
        drawCrop();
      });
    }
    if (!stage || !canvas) { return; }

    var dragging = false;
    var startX = 0;
    var startY = 0;
    var startOffX = 0;
    var startOffY = 0;

    function point(ev) {
      var t = ev.touches && ev.touches.length ? ev.touches[0] : ev;
      return { x: t.clientX, y: t.clientY };
    }
    function down(ev) {
      if (!cropState.img) { return; }
      ev.preventDefault();
      dragging = true;
      var p = point(ev);
      startX = p.x; startY = p.y;
      startOffX = cropState.x; startOffY = cropState.y;
      stage.classList.add('dragging');
    }
    function move(ev) {
      if (!dragging) { return; }
      ev.preventDefault();
      var p = point(ev);
      var ratio = canvas.width / (canvas.getBoundingClientRect().width || canvas.width);
      cropState.x = startOffX + (p.x - startX) * ratio;
      cropState.y = startOffY + (p.y - startY) * ratio;
      drawCrop();
    }
    function up() {
      dragging = false;
      stage.classList.remove('dragging');
    }

    stage.addEventListener('mousedown', down);
    document.addEventListener('mousemove', move);
    document.addEventListener('mouseup', up);
    stage.addEventListener('touchstart', down, { passive: false });
    document.addEventListener('touchmove', move, { passive: false });
    document.addEventListener('touchend', up);
    stage.addEventListener('wheel', function (ev) {
      if (!cropState.img) { return; }
      ev.preventDefault();
      var z = cropState.zoom + (ev.deltaY < 0 ? 0.08 : -0.08);
      z = Math.max(1, Math.min(3, z));
      cropState.zoom = z;
      if (zoom) { zoom.value = String(z); }
      drawCrop();
    }, { passive: false });
  })();

  /* ---------- Tarik & lepas berkas ---------- */
  function bindDrop(zoneId, inputId) {
    var zone = byId(zoneId);
    var input = byId(inputId);
    if (!zone || !input) { return; }
    function over(ev) {
      ev.preventDefault();
      ev.stopPropagation();
      zone.classList.add('dragging');
    }
    function leave(ev) {
      ev.preventDefault();
      ev.stopPropagation();
      zone.classList.remove('dragging');
    }
    function drop(ev) {
      ev.preventDefault();
      ev.stopPropagation();
      zone.classList.remove('dragging');
      if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length) {
        input.files = ev.dataTransfer.files;
        var evt = document.createEvent('HTMLEvents');
        evt.initEvent('change', true, false);
        input.dispatchEvent(evt);
      }
    }
    zone.addEventListener('dragenter', over);
    zone.addEventListener('dragover', over);
    zone.addEventListener('dragleave', leave);
    zone.addEventListener('drop', drop);
  }
  bindDrop('avatarDrop', 'foto');
  bindDrop('kostDrop', 'fotoInput');

  window.previewKostPhotos = function (input) {
    var box = byId('photoPreview');
    if (!input) { return; }
    if (!box) {
      window.tampilNamaFile(input, 'kostFileNames');
      return;
    }

    // Tambahkan pilihan baru ke daftar yang sudah dipilih, bukan menggantinya.
    // Ini membuat pengguna dapat memilih foto beberapa kali tanpa kehilangan foto sebelumnya.
    if (!input._skipKostMerge && input._kostPhotoFiles && input.files && input.files.length) {
      if (typeof DataTransfer !== 'undefined') {
        var merged = new DataTransfer();
        for (var oldIndex = 0; oldIndex < input._kostPhotoFiles.length; oldIndex++) {
          merged.items.add(input._kostPhotoFiles[oldIndex]);
        }
        for (var newIndex = 0; newIndex < input.files.length; newIndex++) {
          var candidate = input.files[newIndex];
          var duplicate = false;
          for (var checkIndex = 0; checkIndex < input._kostPhotoFiles.length; checkIndex++) {
            var existing = input._kostPhotoFiles[checkIndex];
            if (existing.name === candidate.name && existing.size === candidate.size && existing.lastModified === candidate.lastModified) {
              duplicate = true;
              break;
            }
          }
          if (!duplicate && merged.files.length < 5) { merged.items.add(candidate); }
        }
        input.files = merged.files;
      }
    }

    input._kostPhotoFiles = input.files ? Array.prototype.slice.call(input.files) : [];
    input._skipKostMerge = false;
    window.tampilNamaFile(input, 'kostFileNames');
    box.innerHTML = '';
    var files = input._kostPhotoFiles.slice();
    var max = Math.min(files.length, 5);

    for (var i = 0; i < max; i++) {
      (function (file, index) {
        if (!/^image\//.test(file.type)) {
          toast('Berkas ' + file.name + ' bukan gambar yang didukung.', 'err');
          return;
        }
        var wrap = document.createElement('div');
        wrap.className = 'photo-preview-item crop-photo-item';
        var canvas = document.createElement('canvas');
        canvas.width = 720; canvas.height = 540;
        canvas.className = 'kost-crop-canvas';
        canvas.setAttribute('aria-label', 'Atur posisi foto ' + file.name);
        var name = document.createElement('small');
        name.textContent = file.name;
        var remove = document.createElement('button');
        remove.type = 'button'; remove.className = 'photo-preview-remove';
        remove.textContent = 'Hapus foto';
        remove.setAttribute('aria-label', 'Hapus ' + file.name + ' dari pilihan');
        remove.addEventListener('click', function () {
          if (typeof DataTransfer === 'undefined') {
            toast('Browser tidak mendukung penghapusan pilihan foto. Silakan pilih ulang foto.', 'err');
            input.value = '';
          } else {
            var dt = new DataTransfer();
            for (var j = 0; j < input.files.length; j++) {
              if (j !== index) { dt.items.add(input.files[j]); }
            }
            input.files = dt.files;
            input._kostPhotoFiles = Array.prototype.slice.call(input.files);
          }
          input._skipKostMerge = true;
          window.previewKostPhotos(input);
        });
        var controls = document.createElement('div');
        controls.className = 'photo-crop-controls';
        var zoomLabel = document.createElement('label');
        zoomLabel.textContent = 'Ukuran foto';
        var zoom = document.createElement('input');
        zoom.type = 'range'; zoom.min = '1'; zoom.max = '2.5';
        zoom.step = '0.05'; zoom.value = '1';
        zoomLabel.appendChild(zoom); controls.appendChild(zoomLabel);
        var hint = document.createElement('span');
        hint.textContent = 'Geser foto untuk mengatur posisi';
        hint.className = 'crop-hint';
        var hidden = document.createElement('input');
        hidden.type = 'hidden'; hidden.name = 'foto_crop[' + index + ']';
        wrap.appendChild(canvas); wrap.appendChild(name); wrap.appendChild(remove);
        wrap.appendChild(controls); wrap.appendChild(hint); wrap.appendChild(hidden);
        box.appendChild(wrap);

        var img = new Image();
        var zoomValue = 1, offsetX = 0, offsetY = 0;
        var drawW = 0, drawH = 0, dragging = false, lastX = 0, lastY = 0;
        function draw() {
          var ctx = canvas.getContext('2d');
          var cw = canvas.width, ch = canvas.height;
          ctx.clearRect(0, 0, cw, ch);
          ctx.fillStyle = '#EAF3FF'; ctx.fillRect(0, 0, cw, ch);
          if (!img.complete || !img.naturalWidth) { return; }
          var baseScale = Math.max(cw / img.naturalWidth, ch / img.naturalHeight);
          drawW = img.naturalWidth * baseScale * zoomValue;
          drawH = img.naturalHeight * baseScale * zoomValue;
          offsetX = Math.min(0, Math.max(cw - drawW, offsetX));
          offsetY = Math.min(0, Math.max(ch - drawH, offsetY));
          if (drawW <= cw) { offsetX = (cw - drawW) / 2; }
          if (drawH <= ch) { offsetY = (ch - drawH) / 2; }
          ctx.drawImage(img, offsetX, offsetY, drawW, drawH);
          try { hidden.value = canvas.toDataURL('image/jpeg', 0.88); } catch (e) {}
        }
        img.onload = function () {
          var baseScale = Math.max(canvas.width / img.naturalWidth, canvas.height / img.naturalHeight);
          drawW = img.naturalWidth * baseScale; drawH = img.naturalHeight * baseScale;
          offsetX = (canvas.width - drawW) / 2;
          offsetY = (canvas.height - drawH) / 2;
          draw();
        };
        img.onerror = function () { toast('Tidak dapat membaca foto ' + file.name + '.', 'err'); };
        img.src = URL.createObjectURL(file);
        zoom.addEventListener('input', function () { zoomValue = parseFloat(zoom.value) || 1; draw(); });
        function point(ev) {
          var t = ev.touches && ev.touches.length ? ev.touches[0] : ev;
          var rect = canvas.getBoundingClientRect();
          return { x: (t.clientX - rect.left) * (canvas.width / rect.width), y: (t.clientY - rect.top) * (canvas.height / rect.height) };
        }
        function down(ev) { ev.preventDefault(); dragging = true; var pt = point(ev); lastX = pt.x; lastY = pt.y; canvas.classList.add('dragging'); }
        function move(ev) { if (!dragging) { return; } ev.preventDefault(); var pt = point(ev); offsetX += pt.x - lastX; offsetY += pt.y - lastY; lastX = pt.x; lastY = pt.y; draw(); }
        function up() { dragging = false; canvas.classList.remove('dragging'); }
        canvas.addEventListener('mousedown', down); document.addEventListener('mousemove', move); document.addEventListener('mouseup', up);
        canvas.addEventListener('touchstart', down, { passive: false }); document.addEventListener('touchmove', move, { passive: false }); document.addEventListener('touchend', up);
      })(files[i], i);
    }
    if (files.length > 5) { toast('Maksimal 5 foto. Hapus foto berlebih sebelum menyimpan.', 'warn'); }
  };

  /* ---------- Modal flash (sukses / gagal) ---------- */
  window.closeFlashModal = function () {
    var modal = byId('flashModal');
    if (!modal) { return; }
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    modal.style.display = 'none';
    if (modal.parentNode) { modal.parentNode.removeChild(modal); }
  };
  document.addEventListener('click', function (ev) {
    var target = ev.target;
    if (!target) { return; }
    var closeBtn = target.closest ? target.closest('[data-close-flash]') : null;
    if (closeBtn) {
      ev.preventDefault();
      ev.stopPropagation();
      window.closeFlashModal();
      return;
    }
    var modal = byId('flashModal');
    if (modal && target === modal) {
      ev.preventDefault();
      window.closeFlashModal();
    }
  });
  (function autoFlash() {
    var modal = byId('flashModal');
    if (!modal) { return; }
    modal.addEventListener('click', function (ev) {
      if (ev.target === modal) { window.closeFlashModal(); }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' || ev.keyCode === 27) { window.closeFlashModal(); }
    });
    window.setTimeout(function () { window.closeFlashModal(); }, 9000);
  })();


  /* ---------- Peta titik lokasi kost yang dapat dipilih manual ---------- */
  (function setupKostMap() {
    var mapEl = byId('kostMap');
    var latEl = byId('lat');
    var lngEl = byId('lng');
    var statusEl = byId('geoStatus');
    if (!mapEl || !latEl || !lngEl || !window.L) { return; }
    var initialLat = parseFloat(latEl.value);
    var initialLng = parseFloat(lngEl.value);
    var hasInitial = isFinite(initialLat) && isFinite(initialLng);
    var start = hasInitial ? [initialLat, initialLng] : [-7.7956, 110.3695];
    var map = window.L.map(mapEl).setView(start, hasInitial ? 16 : 12);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    var marker = null;
    function setPoint(lat, lng) {
      latEl.value = Number(lat).toFixed(6);
      lngEl.value = Number(lng).toFixed(6);
      if (!marker) { marker = window.L.marker([lat, lng], { draggable: true }).addTo(map); }
      else { marker.setLatLng([lat, lng]); }
      marker.off('dragend').on('dragend', function (ev) {
        var point = ev.target.getLatLng();
        latEl.value = point.lat.toFixed(6); lngEl.value = point.lng.toFixed(6);
        if (statusEl) { statusEl.textContent = 'Titik lokasi: ' + latEl.value + ', ' + lngEl.value; }
      });
      if (statusEl) { statusEl.textContent = 'Titik lokasi: ' + latEl.value + ', ' + lngEl.value + '. Klik peta atau geser pin untuk mengubahnya.'; }
    }
    if (hasInitial) { marker = window.L.marker(start, { draggable: true }).addTo(map); setPoint(initialLat, initialLng); }
    map.on('click', function (ev) { setPoint(ev.latlng.lat, ev.latlng.lng); });
    function syncManual() {
      var lat = parseFloat(latEl.value), lng = parseFloat(lngEl.value);
      if (isFinite(lat) && isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
        setPoint(lat, lng); map.setView([lat, lng], 16);
      }
    }
    latEl.addEventListener('change', syncManual); lngEl.addEventListener('change', syncManual);
    var locateBtn = byId('manualLocateBtn');
    if (locateBtn) { locateBtn.addEventListener('click', function () {
      if (!navigator.geolocation) { toast('Browser tidak mendukung geolokasi.', 'err'); return; }
      var label = locateBtn.innerHTML;
      locateBtn.disabled = true;
      locateBtn.textContent = 'Mengambil lokasi...';
      if (statusEl) { statusEl.textContent = 'Mengambil lokasi perangkat...'; }
      function done() { locateBtn.disabled = false; locateBtn.innerHTML = label; }
      navigator.geolocation.getCurrentPosition(function (pos) {
        done();
        setPoint(pos.coords.latitude, pos.coords.longitude);
        map.setView([pos.coords.latitude, pos.coords.longitude], 17);
        toast('Lokasi saat ini berhasil diambil. Anda masih bisa menggeser titiknya.');
      }, function (err) {
        done();
        var msg = 'Lokasi perangkat tidak dapat diambil. Coba lagi.';
        if (err && err.code === 1) { msg = 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.'; }
        else if (err && err.code === 3) { msg = 'Waktu pengambilan lokasi habis. Coba lagi.'; }
        else if (window.isSecureContext === false) { msg = 'Geolokasi hanya berjalan lewat HTTPS atau localhost.'; }
        if (statusEl) { statusEl.textContent = msg; }
        toast(msg, 'err');
      }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 });
    }); }
    window.setTimeout(function () { map.invalidateSize(); }, 250);
  })();

  /* ---------- Geolokasi pencarian ---------- */
  function setValue(id, value) {
    var el = byId(id);
    if (el) { el.value = value; }
  }

  window.useMyLocation = function (formId) {
    var form = byId(formId);
    var note = byId('geoNote');
    if (!form) { return; }
    if (!navigator.geolocation) {
      if (note) { note.textContent = 'Browser ini tidak mendukung geolokasi.'; }
      return;
    }
    if (note) { note.textContent = 'Mengambil lokasi Anda...'; }
    navigator.geolocation.getCurrentPosition(function (pos) {
      var lat = pos.coords.latitude.toFixed(6);
      var lng = pos.coords.longitude.toFixed(6);
      setValue('nearInput', '1');
      setValue('latInput', lat);
      setValue('lngInput', lng);
      setValue('srtInput', 'near');
      if (note) { note.textContent = 'Lokasi ditemukan. Mengurutkan kost terdekat...'; }
      form.submit();
    }, function (err) {
      var msg = err && err.code === 1
        ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.'
        : 'Lokasi tidak dapat diambil. Periksa koneksi lalu coba lagi.';
      if (note) { note.textContent = msg; }
      toast(msg, 'err');
    }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
  };

  /* ---------- Pemilih lokasi kost ---------- */
  window.pickLocation = function () {
    var status = byId('geoStatus');
    if (!navigator.geolocation) {
      if (status) { status.textContent = 'Browser ini tidak mendukung geolokasi.'; }
      return;
    }
    if (status) { status.textContent = 'Mengambil lokasi Anda...'; }
    navigator.geolocation.getCurrentPosition(function (pos) {
      var lat = pos.coords.latitude.toFixed(6);
      var lng = pos.coords.longitude.toFixed(6);
      setValue('lat', lat);
      setValue('lng', lng);

      var frame = byId('mapPreview');
      var placeholder = byId('mapPlaceholder');
      if (frame) {
        var d = 0.006;
        var bbox = (Number(lng) - d) + ',' + (Number(lat) - d) + ',' + (Number(lng) + d) + ',' + (Number(lat) + d);
        frame.src = 'https://www.openstreetmap.org/export/embed.html?bbox=' + bbox
          + '&layer=mapnik&marker=' + lat + ',' + lng;
        frame.style.display = 'block';
      }
      if (placeholder) { placeholder.style.display = 'none'; }
      if (status) { status.textContent = 'Lokasi tersimpan: ' + lat + ', ' + lng; }
      toast('Lokasi berhasil diambil.');
    }, function (err) {
      var msg = err && err.code === 1
        ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.'
        : 'Lokasi tidak dapat diambil. Coba lagi.';
      if (status) { status.textContent = msg; }
      toast(msg, 'err');
    }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
  };

  /* ---------- Kalkulasi booking ---------- */
  window.hitung = function () {
    var dur = byId('dur');
    var sewa = byId('sw');
    var fee = byId('fee');
    var total = byId('tot');
    var label = byId('lbl');
    if (!dur || !sewa || !fee || !total) { return; }

    var harga = parseInt(sewa.getAttribute('data-harga'), 10) || 0;
    var biaya = parseInt(fee.getAttribute('data-fee'), 10) || 0;
    var bulan = parseInt(dur.value, 10) || 1;
    var nilaiSewa = harga * bulan;

    sewa.textContent = rupiah(nilaiSewa);
    if (label) { label.textContent = 'Sewa ' + bulan + ' bulan'; }
    total.textContent = rupiah(nilaiSewa + biaya);
  };

  /* ---------- Format ribuan untuk input harga ---------- */
  function formatRibuan(input) {
    var digits = input.value.replace(/\D/g, '');
    if (digits === '') { input.value = ''; return; }
    input.value = Number(digits).toLocaleString('id-ID');
  }

  var priceInputs = document.querySelectorAll('input[inputmode="numeric"]');
  for (var p = 0; p < priceInputs.length; p++) {
    (function (input) {
      if (input.type === 'hidden') { return; }
      input.addEventListener('blur', function () { formatRibuan(input); });
    })(priceInputs[p]);
  }

  /* ---------- Peringatan sebelum meninggalkan form kost ---------- */
  var kostForm = byId('kostForm');
  if (kostForm) {
    var dirty = false;
    kostForm.addEventListener('input', function () { dirty = true; });
    kostForm.addEventListener('change', function () { dirty = true; });
    kostForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (ev) {
      if (!dirty) { return; }
      ev.preventDefault();
      ev.returnValue = '';
      return '';
    });
  }

  /* ---------- Slider hero beranda ---------- */
  var heroSlides = document.querySelectorAll('.hero-slide');
  var heroDotWrap = byId('heroDots');
  var heroIndex = 0;
  var heroTimer = null;
  var heroPaused = false;

  function heroGoTo(i) {
    if (!heroSlides.length) { return; }
    heroIndex = (i + heroSlides.length) % heroSlides.length;
    for (var s = 0; s < heroSlides.length; s++) {
      heroSlides[s].classList.toggle('active', s === heroIndex);
    }
    if (heroDotWrap) {
      var dots = heroDotWrap.querySelectorAll('button');
      for (var d = 0; d < dots.length; d++) { dots[d].classList.toggle('active', d === heroIndex); }
    }
  }
  function heroStart() {
    if (heroSlides.length < 2) { return; }
    if (heroTimer) { window.clearInterval(heroTimer); }
    heroTimer = window.setInterval(function () {
      if (!heroPaused) { heroGoTo(heroIndex + 1); }
    }, 5000);
  }
  window.heroGo = function (i) { heroGoTo(i); heroStart(); };
  window.heroSlide = function (dir) { heroGoTo(heroIndex + dir); heroStart(); };
  if (heroSlides.length) {
    heroStart();
    var heroWrap = byId('heroSlider');
    if (heroWrap) {
      heroWrap.addEventListener('mouseenter', function () { heroPaused = true; });
      heroWrap.addEventListener('mouseleave', function () { heroPaused = false; });
      heroWrap.addEventListener('focusin', function () { heroPaused = true; });
      heroWrap.addEventListener('focusout', function () { heroPaused = false; });
    }
  }

  /* ---------- Galeri detail kost + lightbox ---------- */
  var galSlides = document.querySelectorAll('.gallery-slide');
  var galThumbs = document.querySelectorAll('.gallery-thumb');
  var galIndex = 0;
  var lightboxOpen = false;

  function galRender() {
    for (var i = 0; i < galSlides.length; i++) {
      galSlides[i].classList.toggle('active', i === galIndex);
    }
    for (var t = 0; t < galThumbs.length; t++) {
      galThumbs[t].classList.toggle('active', t === galIndex);
    }
    var cur = byId('galleryCurrent');
    if (cur) { cur.textContent = String(galIndex + 1); }
    if (lightboxOpen) {
      var stage = byId('lightboxStage');
      if (stage && galSlides[galIndex]) {
        stage.innerHTML = '';
        var inner = galSlides[galIndex].querySelector('img');
        if (inner) {
          var big = document.createElement('img');
          big.src = inner.getAttribute('src');
          big.alt = inner.getAttribute('alt') || 'Foto kost';
          stage.appendChild(big);
        } else {
          stage.innerHTML = galSlides[galIndex].innerHTML;
        }
      }
    }
  }
  window.galleryGo = function (i) {
    if (!galSlides.length) { return; }
    galIndex = (i + galSlides.length) % galSlides.length;
    galRender();
  };
  window.gallerySlide = function (dir) { window.galleryGo(galIndex + dir); };

  window.openLightbox = function () {
    var lb = byId('lightbox');
    if (!lb || !galSlides.length) { return; }
    lightboxOpen = true;
    lb.classList.add('show');
    lb.setAttribute('aria-hidden', 'false');
    document.body.classList.add('lightbox-open');
    galRender();
  };
  window.closeLightbox = function () {
    var lb = byId('lightbox');
    if (!lb) { return; }
    lightboxOpen = false;
    lb.classList.remove('show');
    lb.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('lightbox-open');
  };
  (function setupLightbox() {
    var lb = byId('lightbox');
    if (!lb) { return; }
    lb.addEventListener('click', function (ev) {
      if (ev.target === lb) { window.closeLightbox(); }
    });
    document.addEventListener('keydown', function (ev) {
      if (!lightboxOpen) { return; }
      if (ev.key === 'Escape' || ev.keyCode === 27) { window.closeLightbox(); }
      if (ev.key === 'ArrowRight' || ev.keyCode === 39) { window.gallerySlide(1); }
      if (ev.key === 'ArrowLeft' || ev.keyCode === 37) { window.gallerySlide(-1); }
    });
    galRender();
  })();

  /* ---------- Hitung mundur batas pembayaran ---------- */
  var countdowns = document.querySelectorAll('.countdown');
  for (var cd = 0; cd < countdowns.length; cd++) {
    (function (el) {
      var remaining = parseInt(el.getAttribute('data-remaining'), 10);
      if (isNaN(remaining)) { return; }
      var value = el.querySelector('.cd-value');
      function tick() {
        if (remaining <= 0) {
          if (value) { value.textContent = '00:00:00'; }
          el.classList.add('expired');
          return;
        }
        var h = Math.floor(remaining / 3600);
        var m = Math.floor((remaining % 3600) / 60);
        var s = remaining % 60;
        function two(n) { return (n < 10 ? '0' : '') + n; }
        if (value) { value.textContent = two(h) + ':' + two(m) + ':' + two(s); }
        if (remaining < 3600) { el.classList.add('urgent'); }
        remaining--;
        window.setTimeout(tick, 1000);
      }
      tick();
    })(countdowns[cd]);
  }

  /* ---------- Sinkronisasi status booking penyewa ---------- */
  (function watchBookingStatus() {
    var cards = document.querySelectorAll('.booking-card-lg[data-booking-id]');
    if (!cards.length || !window.fetch) { return; }
    var expected = {};
    for (var i = 0; i < cards.length; i++) {
      expected[cards[i].getAttribute('data-booking-id')] = cards[i].getAttribute('data-booking-status');
    }
    function checkStatus() {
      fetch((base || '') + '/pesanan.php?status_check=1', {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (res) {
        if (!res.ok) { return null; }
        return res.json();
      }).then(function (rows) {
        if (!rows || !rows.length) { return; }
        for (var j = 0; j < rows.length; j++) {
          var id = String(rows[j].id);
          if (Object.prototype.hasOwnProperty.call(expected, id) && expected[id] !== rows[j].status) {
            window.location.reload();
            return;
          }
        }
      }).catch(function () {});
    }
    window.setInterval(checkStatus, 15000);
  })();

  /* ---------- Efek masuk halus ---------- */
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting) {
          entries[i].target.classList.add('in-view');
          observer.unobserve(entries[i].target);
        }
      }
    }, { threshold: 0.08 });
    var reveal = document.querySelectorAll('.card, .category-card, .why-card, .stat-card');
    for (var r = 0; r < reveal.length; r++) { observer.observe(reveal[r]); }
  }
})();
