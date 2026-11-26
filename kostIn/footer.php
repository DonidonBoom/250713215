<?php
// footer.php -> bagian bawah semua halaman (menu bawah di HP + JavaScript)
// Isi $tanpa_bn = true di halaman yang tidak butuh menu bawah.
?>
<?php if (empty($tanpa_bn)) { ?>
<div class="bn">
  <a href="index.php"<?= on('home') ?>>Home</a>
  <a href="cari.php"<?= on('cari') ?>>Cari</a>
  <a href="favorit.php"<?= on('favorit') ?>>Favorit</a>
  <a href="<?= $user ? 'pesanan.php' : 'login.php' ?>"<?= in_array($aktif, array('pesanan', 'profil')) ? ' class="on"' : '' ?>>Profil</a>
</div>
<?php } ?>
<script type="text/javascript" src="app.js"></script>
</body>
</html>
