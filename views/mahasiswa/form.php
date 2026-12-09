<?php require BASE_PATH . '/views/layout/header.php'; ?>
<h1><?= e($judul) ?></h1>
<<<<<<< HEAD
<form method="post" action="<?= e($aksi) ?>">
=======
<form method="post" action="<?= e($aksi) ?>" enctype="multipart/form-data">
>>>>>>> dev-adi
    <?php if (isset($data['id'])): ?><input type="hidden" name="id" value="<?= (int) $data['id'] ?>"><?php endif; ?>

    <label>NIM
        <input name="nim" value="<?= e($data['nim'] ?? '') ?>">
        <?php if (isset($errors['nim'])): ?><span class="error"><?= e($errors['nim']) ?></span><?php endif; ?>
    </label>
    <label>Nama
        <input name="nama" value="<?= e($data['nama'] ?? '') ?>">
        <?php if (isset($errors['nama'])): ?><span class="error"><?= e($errors['nama']) ?></span><?php endif; ?>
    </label>
    <label>Prodi
        <input name="prodi" value="<?= e($data['prodi'] ?? '') ?>">
        <?php if (isset($errors['prodi'])): ?><span class="error"><?= e($errors['prodi']) ?></span><?php endif; ?>
    </label>
<<<<<<< HEAD
=======
    <label>Foto (JPG/PNG/WEBP, maks. 2 MB)
        <?php if (!empty($data['foto'])): ?>
            <img class="thumb" src="/berkas?k=foto&amp;f=<?= e($data['foto']) ?>" alt="Foto saat ini">
            <small>Foto saat ini &mdash; pilih berkas baru untuk menggantinya.</small>
        <?php endif; ?>
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($errors['foto'])): ?><span class="error"><?= e($errors['foto']) ?></span><?php endif; ?>
    </label>
>>>>>>> dev-adi
    <p><button class="btn" type="submit">Simpan</button> <a class="btn abu" href="/mahasiswa">Batal</a></p>
</form>
<?php require BASE_PATH . '/views/layout/footer.php'; ?>
