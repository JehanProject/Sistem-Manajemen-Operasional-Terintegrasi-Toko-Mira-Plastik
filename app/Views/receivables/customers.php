<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Data pelanggan grosir - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/receivables-customers.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/receivables-customers.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<main class="customers-page">
    <div class="customers-heading">
        <div>
            <p class="customers-eyebrow"><span aria-hidden="true"></span>PIUTANG &amp; GROSIR</p>
            <h1>Data pelanggan grosir</h1>
            <p class="muted">Kelola informasi pelanggan, plafon bon, dan status piutang terbuka. Pelanggan tanpa riwayat dapat dihapus; yang memiliki riwayat hanya dapat dinonaktifkan.</p>
        </div>
        <a class="button btn customers-back" href="<?= $roleCode === 'KASIR' ? site_url('kasir') : site_url('piutang') ?>"><?= $roleCode === 'KASIR' ? 'Kembali ke kasir' : 'Kembali ke piutang' ?></a>
    </div>
    <?php if ($success): ?><p class="notice alert alert-success" role="status"><?= esc($success) ?></p><?php endif ?>
    <?php if ($error): ?><p class="error alert alert-danger" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php foreach ($formErrors as $message): ?><p class="error alert alert-danger" role="alert"><?= esc($message) ?></p><?php endforeach ?>

    <section class="panel card customer-form-panel">
        <div class="customers-panel-heading">
            <div>
                <p class="customers-section-eyebrow">PELANGGAN BARU</p>
                <h2>Tambah pelanggan</h2>
                <p class="muted">Plafon bon adalah batas seluruh piutang terbuka pelanggan, bukan nilai per nota. <?= $roleCode === 'KASIR' ? 'Masukkan plafon sesuai persetujuan pelanggan/toko; pengaturan tenor toko tersedia pada alur Bon grosir.' : '' ?></p>
            </div>
        </div>
        <form class="customer-form" method="post" action="<?= site_url('piutang/pelanggan') ?>">
            <?= csrf_field() ?>
            <div class="customer-form-grid">
                <div class="customer-field"><label for="customer-name">Nama pelanggan</label><input class="form-control" id="customer-name" name="customer_name" maxlength="150" value="<?= esc((string) old('customer_name', '')) ?>" placeholder="Nama pemilik / PIC" required></div>
                <div class="customer-field"><label for="business-name">Nama usaha</label><input class="form-control" id="business-name" name="business_name" maxlength="150" value="<?= esc((string) old('business_name', '')) ?>" placeholder="Nama toko / warung"></div>
                <div class="customer-field"><label for="phone">Nomor telepon</label><input class="form-control" id="phone" name="phone" maxlength="40" value="<?= esc((string) old('phone', '')) ?>" placeholder="08xxxxxxxxxx"></div>
                <div class="customer-field"><label for="credit-limit">Plafon bon (Rp)</label><input class="form-control" id="credit-limit" name="credit_limit" type="number" min="0" step="0.01" value="<?= esc((string) old('credit_limit', '0')) ?>" required></div>
                <div class="customer-field customer-field-wide"><label for="address">Alamat</label><textarea class="form-control" id="address" name="address" rows="2" placeholder="Alamat lengkap pelanggan atau lokasi pengiriman"><?= esc((string) old('address', '')) ?></textarea></div>
            </div>
            <button class="btn btn-primary customer-submit" type="submit">Simpan pelanggan</button>
        </form>
    </section>

    <section class="panel card customer-list-panel">
        <div class="customers-panel-heading customer-list-heading">
            <div>
                <p class="customers-section-eyebrow">DATA PELANGGAN</p>
                <h2>Daftar pelanggan</h2>
            </div>
            <span class="customers-count"><?= esc(number_format(count(array_filter($customers, static fn ($customer) => (bool) $customer['is_active'])), 0, ',', '.')) ?> Pelanggan Aktif</span>
        </div>
        <div class="table-wrap">
            <table class="table table-hover align-middle customers-table">
                <thead><tr><th>Kode</th><th>Nama pelanggan</th><th>Usaha</th><th>Telepon</th><th>Plafon bon</th><th>Piutang terbuka</th><th>Status</th><?php if ($roleCode === 'OWNER'): ?><th>Aksi</th><?php endif ?></tr></thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= esc($customer['customer_code']) ?></td>
                        <td><?= esc($customer['customer_name']) ?></td>
                        <td><?= esc($customer['business_name'] ?? '-') ?></td>
                        <td><?= esc($customer['phone'] ?? '-') ?></td>
                        <td>
                            <?php if ($roleCode === 'OWNER'): ?>
                                <form class="credit-limit-form" method="post" action="<?= site_url('piutang/pelanggan/' . $customer['customer_id'] . '/plafon') ?>">
                                    <?= csrf_field() ?>
                                    <input class="form-control" name="credit_limit" type="number" min="<?= esc($customer['outstanding_amount']) ?>" step="0.01" value="<?= esc($customer['credit_limit']) ?>" required aria-label="Plafon bon pelanggan">
                                    <button class="btn btn-primary" type="submit">Ubah</button>
                                </form>
                            <?php else: ?>
                                Rp <?= esc(number_format((float) $customer['credit_limit'], 2, ',', '.')) ?>
                            <?php endif ?>
                        </td>
                        <td>Rp <?= esc(number_format((float) $customer['outstanding_amount'], 2, ',', '.')) ?></td>
                        <td><span class="customer-status <?= $customer['is_active'] ? 'is-active' : 'is-inactive' ?>"><?= $customer['is_active'] ? 'Aktif' : 'Tidak aktif' ?></span></td>
                        <?php if ($roleCode === 'OWNER'): ?>
                            <td>
                                <?php if ($customer['is_active']): ?>
                                    <form method="post" action="<?= site_url('piutang/pelanggan/' . $customer['customer_id'] . '/nonaktifkan') ?>">
                                        <?= csrf_field() ?>
                                        <button class="danger btn btn-danger" type="submit">Nonaktifkan</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= site_url('piutang/pelanggan/' . $customer['customer_id'] . '/aktifkan') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-primary" type="submit">Aktifkan</button>
                                    </form>
                                <?php endif ?>
                                <?php if (! isset($customersWithHistory[(int) $customer['customer_id']])): ?>
                                    <form method="post" action="<?= site_url('piutang/pelanggan/' . $customer['customer_id'] . '/hapus') ?>" data-confirm="Hapus permanen akun pelanggan ini? Tindakan ini tidak dapat dibatalkan.">
                                        <?= csrf_field() ?>
                                        <button class="danger btn btn-danger" type="submit">Hapus</button>
                                    </form>
                                <?php endif ?>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if ($customers === []): ?><tr><td colspan="<?= $roleCode === 'OWNER' ? '8' : '7' ?>" class="muted">Belum ada pelanggan grosir.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</div>
</div>
</body>
</html>
