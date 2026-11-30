<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Kelola Profil - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/user-center.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/user-center.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<?php
$profilePhotoUrl = is_string($user['profile_photo']) && $user['profile_photo'] !== ''
    ? site_url('profil/foto/' . $user['user_id'] . '/' . $user['profile_photo'])
    : null;
$profileNameParts = preg_split('/\s+/', trim((string) $user['full_name'])) ?: [];
$profileInitials = mb_strtoupper(
    mb_substr($profileNameParts[0] ?? '', 0, 1)
    . (count($profileNameParts) > 1 ? mb_substr($profileNameParts[1], 0, 1) : ''),
);
?>
<main class="user-center-page user-profile-page">
    <section class="user-center-heading">
        <div><p class="user-center-eyebrow"><span aria-hidden="true"></span>AKUN SAYA</p><h1>Kelola Profil</h1><p>Perbarui foto profil, informasi akun, dan kata sandi Anda.</p></div>
    </section>
    <?php if ($success): ?><p class="alert alert-success" role="status"><?= esc($success) ?></p><?php endif ?>
    <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= esc($error) ?></p><?php endif ?>
    <section class="user-center-panel user-profile-panel">
        <div class="user-center-panel-heading"><h2>Informasi akun</h2><span class="user-center-role"><?= esc($user['role_name']) ?></span></div>
        <div class="user-profile-photo-row">
            <div class="user-profile-photo-avatar">
                <?php if ($profilePhotoUrl): ?>
                    <img src="<?= esc($profilePhotoUrl . '?v=' . rawurlencode($user['profile_photo']), 'attr') ?>" alt="<?= esc($user['full_name']) ?>">
                <?php else: ?>
                    <span><?= esc($profileInitials) ?></span>
                <?php endif ?>
                <span class="user-profile-photo-badge" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M4 7h3l1.5-2h7L17 7h3v12H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                </span>
            </div>
            <div class="user-profile-photo-copy">
                <strong>Foto profil</strong>
                <p id="profile-photo-help">Format JPG, PNG, atau WEBP maksimal 2 MB. Foto ditampilkan pada header dan log aktivitas.</p>
                <div class="user-profile-photo-actions">
                    <form method="post" action="<?= site_url('profil/foto') ?>" enctype="multipart/form-data" data-profile-photo-upload>
                        <?= csrf_field() ?>
                        <label class="user-profile-photo-picker">
                            <input class="user-profile-photo-input" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-help" required>
                            <span>Tambah foto profil</span>
                        </label>
                    </form>
                    <?php if ($profilePhotoUrl): ?>
                        <form method="post" action="<?= site_url('profil/foto/hapus') ?>">
                            <?= csrf_field() ?>
                            <button class="user-profile-photo-remove" type="submit" data-confirm="Hapus foto profil ini?">Hapus foto</button>
                        </form>
                    <?php endif ?>
                </div>
            </div>
        </div>
        <form class="user-profile-form" method="post" action="<?= site_url('profil') ?>">
            <?= csrf_field() ?>
            <label>Nama lengkap<input class="form-control" name="full_name" value="<?= esc(old('full_name', $user['full_name'])) ?>" maxlength="150" required></label>
            <label>Username<input class="form-control" name="username" value="<?= esc(old('username', $user['username'])) ?>" minlength="3" maxlength="100" pattern="[A-Za-z0-9._\-]+" autocomplete="username" required></label>
            <div class="user-profile-divider"><h3>Ubah kata sandi</h3><p>Kosongkan jika tidak ingin mengganti kata sandi. Kata sandi baru minimal 6 karakter.</p></div>
            <label>Kata sandi saat ini<input class="form-control" name="current_password" type="password" autocomplete="current-password"></label>
            <label>Kata sandi baru<input class="form-control" name="new_password" type="password" minlength="6" maxlength="255" autocomplete="new-password"></label>
            <label>Konfirmasi kata sandi baru<input class="form-control" name="confirm_password" type="password" minlength="6" maxlength="255" autocomplete="new-password"></label>
            <div class="user-profile-actions"><button class="btn btn-primary" type="submit">Simpan profil</button></div>
        </form>
    </section>
</main>
</div>
</div>
</body>
</html>
