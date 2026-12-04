<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Piutang - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/receivables-index.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/receivables-index.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<main class="receivables-page">
    <div class="toolbar">
        <div class="page-heading">
            <p class="page-eyebrow"><span aria-hidden="true"></span>KEUANGAN TOKO</p>
            <h1>Piutang pelanggan</h1>
            <p class="muted">Bon grosir, sisa tagihan, jatuh tempo, serta pembayaran cicilan/pelunasan.</p>
        </div>
        <nav class="page-actions" aria-label="Menu piutang">
            <a class="button btn receivables-cashier" href="<?= site_url('kasir') ?>">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8h16v12H4zM6 8V5h12v3M8 12h3m-3 4h8"/><circle cx="16" cy="12" r="1"/></svg>
                Kasir
            </a>
            <?php if ($roleCode === 'OWNER'): ?>
                <a class="button btn receivables-secondary" href="<?= site_url('piutang/pelanggan') ?>">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-8h4m-2-2v4"/></svg>
                    Data pelanggan
                </a>
                <a class="button btn receivables-secondary" href="<?= site_url('piutang/kebijakan') ?>">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Kebijakan tenor
                </a>
            <?php endif ?>
        </nav>
    </div>

    <?php if ($success): ?><p class="notice alert alert-success" role="status"><?= esc($success) ?></p><?php endif ?>
    <?php if ($error): ?><p class="error alert alert-danger" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if ($accounts === []): ?><p class="error alert alert-danger" role="alert">Akun kas/bank aktif belum tersedia; pembayaran piutang belum dapat dicatat.</p><?php endif ?>

    <section class="panel card receivables-panel">
        <div class="panel-heading">
            <div>
                <p class="panel-eyebrow">DAFTAR TAGIHAN</p>
                <h2>Tagihan yang masih terbuka</h2>
            </div>
            <span class="receivables-open-count"><?= esc(number_format(count($receivables), 0, ',', '.')) ?> Tagihan Terbuka</span>
        </div>
        <div class="receivable-search">
            <label for="receivable-search">Cari nama pelanggan grosir atau nama toko</label>
            <input class="form-control" id="receivable-search" type="search" autocomplete="off" aria-controls="receivables-table" placeholder="Ketik nama pelanggan atau toko...">
        </div>
        <p class="table-hint">Geser tabel ke samping untuk melihat semua kolom dan mencatat pembayaran.</p>
        <div class="table-wrap">
            <table class="table table-hover align-middle receivables-table" id="receivables-table">
                <thead><tr><th>Pelanggan</th><th>Faktur</th><th>Total bon</th><th>Sudah dibayar</th><th>Penyesuaian</th><th>Sisa tagihan</th><th>Jatuh tempo</th><th>Status</th><th>Catat pembayaran</th></tr></thead>
                <tbody id="receivables-table-body">
                <?php foreach ($receivables as $receivable): ?>
                    <?php $isOverdue = $receivable['due_date'] !== null && $receivable['due_date'] < date('Y-m-d'); ?>
                    <tr id="receivable-<?= esc($receivable['receivable_id']) ?>" data-customer-search="<?= esc($receivable['customer_name'] . ' ' . ($receivable['business_name'] ?? '')) ?>">
                        <td>
                            <strong class="customer-name"><?= esc($receivable['customer_code']) ?> · <?= esc($receivable['customer_name']) ?></strong>
                            <?php if ($receivable['business_name']): ?><span class="cell-note"><?= esc($receivable['business_name']) ?></span><?php endif ?>
                        </td>
                        <td class="invoice-cell"><?= esc($receivable['invoice_number'] ?? 'Saldo piutang awal') ?></td>
                        <td class="money-cell">Rp <?= esc(number_format((float) $receivable['original_amount'], 2, ',', '.')) ?></td>
                        <td class="money-cell">Rp <?= esc(number_format((float) $receivable['paid_amount'], 2, ',', '.')) ?></td>
                        <td class="money-cell">Rp <?= esc(number_format((float) $receivable['adjusted_amount'], 2, ',', '.')) ?></td>
                        <td class="money-cell"><strong>Rp <?= esc(number_format((float) $receivable['outstanding_amount'], 2, ',', '.')) ?></strong></td>
                        <td class="<?= $isOverdue ? 'overdue' : '' ?> due-cell"><?= esc($receivable['due_date'] ?? 'Tidak ditentukan') ?><?= $isOverdue ? '<span class="cell-note">Terlambat</span>' : '' ?></td>
                        <td><span class="receivable-status"><?= esc($receivable['status']) ?></span></td>
                        <td>
                            <?php if ($accounts !== []): ?>
                                <form class="payment-form" method="post" action="<?= site_url('piutang/' . $receivable['receivable_id'] . '/pembayaran') ?>">
                                    <?= csrf_field() ?>
                                    <input class="form-control" name="amount" type="text" inputmode="decimal" maxlength="18" placeholder="Contoh: 445.000" required aria-label="Jumlah pembayaran dalam rupiah">
                                    <small class="payment-amount-hint">Gunakan titik untuk pemisah ribuan.</small>
                                    <select class="form-select" name="payment_method" required aria-label="Metode pembayaran">
                                        <option value="TUNAI">Tunai</option>
                                        <option value="TRANSFER">Transfer</option>
                                    </select>
                                    <select class="form-select" name="cash_account_id" required aria-label="Akun kas/bank">
                                        <?php foreach ($accounts as $account): ?>
                                            <option value="<?= esc($account['cash_account_id']) ?>" data-type="<?= esc($account['account_type']) ?>">
                                                <?= esc($account['account_name']) ?>
                                            </option>
                                        <?php endforeach ?>
                                    </select>
                                    <button class="btn btn-payment" type="submit">Catat pembayaran</button>
                                </form>
                            <?php else: ?><span class="muted">Akun belum tersedia</span><?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <tr id="receivable-search-empty" hidden><td colspan="9" class="muted">Tidak ada tagihan untuk nama pelanggan atau toko tersebut.</td></tr>
                <?php if ($receivables === []): ?><tr><td colspan="9" class="muted">Belum ada bon atau saldo piutang yang terbuka.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel card">
        <h2>Riwayat pembayaran terbaru</h2>
        <p class="table-hint">Geser tabel ke samping untuk melihat seluruh riwayat.</p>
        <div class="table-wrap">
            <table class="table table-hover align-middle payments-table">
                <thead><tr><th>Waktu</th><th>Pelanggan</th><th>Faktur</th><th>Jumlah</th><th>Metode</th><th>Akun</th><th>Dicatat oleh</th></tr></thead>
                <tbody>
                <?php foreach ($recentPayments as $payment): ?>
                    <tr>
                        <td><?= esc($payment['paid_at']) ?></td>
                        <td><?= esc($payment['customer_name']) ?></td>
                        <td><?= esc($payment['invoice_number'] ?? 'Saldo piutang awal') ?></td>
                        <td>Rp <?= esc(number_format((float) $payment['amount'], 2, ',', '.')) ?></td>
                        <td><?= esc($payment['payment_method']) ?></td>
                        <td><?= esc($payment['account_name']) ?></td>
                        <td><?= esc($payment['full_name']) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($recentPayments === []): ?><tr><td colspan="7" class="muted">Belum ada pembayaran piutang yang dicatat.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</div>
</div>
<script src="<?= esc(base_url('assets/js/pages/receivables.js')) ?>" defer></script>
</body>
</html>
