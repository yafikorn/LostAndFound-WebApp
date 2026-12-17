<form action="<?php echo e($formAction); ?>" method="POST" enctype="multipart/form-data" class="card card-body shadow-sm">
    <?php echo csrfInput(); ?>

    <fieldset class="mb-3">
        <legend class="form-label fs-6">Jenis postingan</legend>
        <div class="type-picker">
            <input type="radio" class="btn-check" name="post-type" id="post-type-lost" value="lost" <?php echo $formValues['post-type'] === 'lost' ? 'checked' : ''; ?> required>
            <label class="btn btn-outline-danger" for="post-type-lost">Saya kehilangan barang</label>
            <input type="radio" class="btn-check" name="post-type" id="post-type-found" value="found" <?php echo $formValues['post-type'] === 'found' ? 'checked' : ''; ?>>
            <label class="btn btn-outline-success" for="post-type-found">Saya menemukan barang</label>
        </div>
    </fieldset>

    <div class="row g-3">
        <div class="col-md-8">
            <label for="post-title" class="form-label">Judul</label>
            <input type="text" class="form-control" id="post-title" name="post-title" value="<?php echo e($formValues['post-title']); ?>" maxlength="100" required placeholder="Contoh: Dompet cokelat merk Eiger">
        </div>
        <div class="col-md-4">
            <label for="post-category" class="form-label">Kategori</label>
            <select class="form-select" id="post-category" name="post-category" required>
                <option value="">Pilih kategori</option>
                <?php foreach (POST_CATEGORIES as $categoryValue => $categoryLabel): ?>
                    <option value="<?php echo e($categoryValue); ?>" <?php echo $formValues['post-category'] === $categoryValue ? 'selected' : ''; ?>><?php echo e($categoryLabel); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-8">
            <label for="post-location" class="form-label">Lokasi</label>
            <input type="text" class="form-control" id="post-location" name="post-location" value="<?php echo e($formValues['post-location']); ?>" maxlength="100" required placeholder="Contoh: Kantin Gedung A lantai 1">
        </div>
        <div class="col-md-4">
            <label for="post-date" class="form-label">Tanggal kejadian</label>
            <input type="date" class="form-control" id="post-date" name="post-date" value="<?php echo e($formValues['post-date']); ?>" max="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="col-12">
            <label for="post-description" class="form-label">Deskripsi</label>
            <textarea class="form-control" id="post-description" name="post-description" rows="5" maxlength="2000" required placeholder="Ciri umum barang, waktu kejadian, dan di mana barang bisa diambil."><?php echo e($formValues['post-description']); ?></textarea>
        </div>
        <div class="col-12">
            <label for="secret-detail" class="form-label">Ciri rahasia <span class="text-body-secondary">(opsional, tidak ditampilkan ke publik)</span></label>
            <textarea class="form-control" id="secret-detail" name="secret-detail" rows="2" maxlength="300" placeholder="Contoh: ada stiker kucing di dalam, isi kartu atas nama R."><?php echo e($formValues['secret-detail']); ?></textarea>
            <div class="form-text">Jangan tulis ciri ini di deskripsi. Pakai untuk mencocokkan jawaban orang yang mengklaim barang.</div>
        </div>

        <?php if (isset($currentStatus)): ?>
            <div class="col-md-6">
                <label for="post-status" class="form-label">Status</label>
                <select class="form-select" id="post-status" name="post-status">
                    <?php foreach (POST_STATUSES as $statusValue => $statusLabel): ?>
                        <option value="<?php echo e($statusValue); ?>" <?php echo $currentStatus === $statusValue ? 'selected' : ''; ?>><?php echo e($statusLabel); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Pilih "Selesai" kalau barang sudah kembali ke pemiliknya.</div>
            </div>
        <?php endif; ?>

        <div class="col-12">
            <label for="post-photo" class="form-label">Foto <span class="text-body-secondary">(opsional, JPG/PNG, maks 2 MB)</span></label>
            <?php if ($currentImagePostId !== null): ?>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <img src="<?php echo BASE_URL; ?>/image.php?id=<?php echo (int) $currentImagePostId; ?>" alt="Foto saat ini" class="current-photo rounded border">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="remove-photo" name="remove-photo">
                        <label class="form-check-label" for="remove-photo">Hapus foto ini</label>
                    </div>
                </div>
            <?php endif; ?>
            <input type="file" class="form-control" id="post-photo" name="post-photo" accept="image/jpeg,image/png" data-max-bytes="<?php echo UPLOAD_MAX_BYTES; ?>" data-feedback="photo-feedback" data-preview="photo-preview">
            <div id="photo-feedback" class="invalid-feedback"></div>
            <img id="photo-preview" alt="Pratinjau foto" class="current-photo rounded border mt-2 d-none">
            <div class="form-text">Foto otomatis dibersihkan dari metadata (termasuk lokasi GPS). Hindari memotret KTM/KTP dengan data terlihat jelas.</div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><?php echo e($submitLabel); ?></button>
        <a class="btn btn-outline-secondary" href="<?php echo e($cancelUrl); ?>">Batal</a>
    </div>
</form>
