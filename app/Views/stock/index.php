<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Stok Toko &amp; Gudang - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/stock-index.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/stock-index.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<main class="stock-page">
    <section class="stock-heading">
        <div><p class="stock-eyebrow"><span aria-hidden="true"></span>OPERASIONAL TOKO</p><h1>Stok Toko &amp; Gudang</h1><p>Pantau persediaan di dua lokasi berdasarkan saldo terkini.</p></div>
        <div class="stock-actions">
            <?php if ($canManage): ?>
                <a class="btn btn-primary" href="<?= site_url('stok/mutasi') ?>">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7h13l-3-3m3 3-3 3M17 17H4l3 3m-3-3 3-3"/></svg>
                    Mutasi stok
                </a>
                <a class="btn stock-action-secondary" href="<?= site_url('stok/penyesuaian') ?>">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 17h16"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>
                    Penyesuaian stok
                </a>
            <?php endif ?>
            <a class="btn stock-action-secondary" href="<?= site_url('stok/riwayat') ?>">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h11M4 17h7"/><circle cx="18" cy="16" r="3"/><path d="M18 14v2l1 1"/></svg>
                Riwayat pergerakan
            </a>
        </div>
    </section>
    <?php if ($success): ?><p class="notice alert alert-success" role="status"><?= esc($success) ?></p><?php endif ?>
    <?php if ($error): ?><p class="error alert alert-danger" role="alert"><?= esc($error) ?></p><?php endif ?>

    <section class="stock-summary" aria-label="Ringkasan stok">
        <div><span>Total jenis barang</span><strong><?= esc(count($products)) ?></strong></div>
        <div class="is-restock"><span>Perlu restock</span><strong><?= esc($restockCount) ?></strong></div>
        <div class="is-out"><span>Barang habis</span><strong><?= esc($outOfStockCount) ?></strong></div>
    </section>

    <section class="panel card">
        <div class="stock-table-heading"><div><h2>Daftar persediaan</h2><p>Saldo stok toko, gudang, dan batas minimum.</p></div><span class="stock-period">Saldo terkini</span></div>
        <form class="stock-search" method="get" action="<?= site_url('stok') ?>">
            <label class="visually-hidden" for="stock-search">Cari barang</label>
            <div class="stock-search-field">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                <input class="form-control" id="stock-search" type="search" name="q" value="<?= esc($search) ?>" placeholder="Cari kode, nama, atau kategori">
            </div>
            <button class="btn stock-search-button" type="submit">Cari</button>
        </form>
        <div class="table-wrap">
            <table class="table table-hover align-middle stock-table">
                <thead><tr><th>Barang</th><th>Stok toko</th><th>Stok gudang</th><th>Batas minimum</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <?php
                        $total = $product['TOKO'] + $product['GUDANG'];
                        $status = $total <= 0 ? 'Habis' : ($total <= $product['min_stock'] ? 'Menipis' : 'Aman');
                    ?>
                    <tr>
                        <td><strong><?= esc($product['product_name']) ?><?= $product['is_active'] ? '' : ' (nonaktif)' ?></strong><small class="stock-product-code"><?= esc($product['product_code']) ?> · <?= esc($product['category_name']) ?></small></td>
                        <td><?= esc(format_quantity($product['TOKO'], 6)) ?> <?= esc($product['unit_symbol']) ?></td>
                        <td><?= esc(format_quantity($product['GUDANG'], 6)) ?> <?= esc($product['unit_symbol']) ?></td>
                        <td><?= esc(format_quantity($product['min_stock'])) ?> <?= esc($product['unit_symbol']) ?></td>
                        <td><span class="stock-badge <?= $total <= 0 ? 'is-out' : ($total <= $product['min_stock'] ? 'is-low' : 'is-safe') ?>"><?= esc($status) ?></span></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($products === []): ?><tr><td colspan="5" class="stock-empty"><?= $search === '' ? 'Belum ada barang. Tambahkan data barang terlebih dahulu.' : 'Tidak ada barang yang cocok dengan pencarian.' ?></td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</div>
</div>
</body>
</html>
