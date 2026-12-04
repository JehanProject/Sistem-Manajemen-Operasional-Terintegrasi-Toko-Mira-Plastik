<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Arsip Transaksi - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/operations.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/archive.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/archive.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<main class="ops-page archive-page">
    <section class="ops-heading"><div><p class="ops-eyebrow"><span aria-hidden="true"></span>ARSIP</p><h1>Arsip Transaksi</h1><p class="ops-subtitle">Riwayat transaksi beserta status dan detailnya, hanya untuk ditinjau.</p></div></section>
    <section class="ops-panel archive-panel">
        <?php if ($dateError !== null): ?><p class="alert alert-danger" role="alert"><?= esc($dateError) ?></p><?php endif ?>
        <form class="ops-filter archive-filter" method="get" action="<?= site_url('arsip') ?>">
            <label>Dari tanggal<input class="form-control" type="date" name="from" value="<?= esc($from) ?>"></label>
            <label>Sampai tanggal<input class="form-control" type="date" name="to" value="<?= esc($to) ?>"></label>
            <label class="ops-filter-search">Cari faktur/pelanggan/kasir<input class="form-control" type="search" name="q" value="<?= esc($search) ?>" placeholder="Masukkan kata kunci"></label>
            <button class="btn archive-filter-submit" type="submit">Terapkan filter</button>
        </form>
        <div class="table-responsive archive-table-wrapper"><table class="table table-hover align-middle mb-0 archive-table">
            <thead><tr><th>Nomor faktur</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th>Jenis</th><th>Metode</th><th>Total</th><th>Status</th><th>Detail</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td class="archive-id"><?= esc($transaction['invoice_number']) ?></td>
                    <td class="archive-time"><?= esc($transaction['sold_at']) ?></td>
                    <td><?= esc($transaction['customer_name']) ?></td>
                    <td class="archive-user"><?= esc($transaction['full_name']) ?></td>
                    <td><?= esc(ucfirst(strtolower($transaction['sale_type']))) ?></td>
                    <td><?= esc(ucfirst(strtolower($transaction['payment_method']))) ?></td>
                    <td>Rp <?= esc(number_format((float) $transaction['total_amount'], 2, ',', '.')) ?></td>
                    <td><span class="ops-status <?= $transaction['status'] === 'POSTED' ? 'is-positive' : 'is-neutral' ?>"><?= esc($transaction['status']) ?></span></td>
                    <td><a href="<?= site_url('kasir/struk/' . $transaction['sale_id']) ?>">Lihat struk</a></td>
                </tr>
            <?php endforeach ?>
            <?php if ($transactions === []): ?><tr><td colspan="9" class="ops-empty">Belum ada transaksi pada periode ini.</td></tr><?php endif ?>
            </tbody>
        </table></div>
        <p class="ops-footnote">Arsip transaksi bersifat baca-saja dan menampilkan maksimal 200 transaksi terbaru. Log aktivitas dapat ditinjau pada menu Log Activity.</p>
    </section>
</main>
</div>
</div>
</body>
</html>
