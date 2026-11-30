<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->include('layout/bootstrap_assets') ?>
    <title>Log Activity - Mira Plastik</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/administration.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/pages/administration-activity.css') . '?v=' . filemtime(FCPATH . 'assets/css/pages/administration-activity.css')) ?>">
</head>
<body>
<?= $this->include('layout/sidebar') ?>
<main class="admin-page admin-activity-page">
    <section class="admin-heading"><div><p class="admin-eyebrow"><span aria-hidden="true"></span>AUDIT</p><h1>Log Activity</h1><p>Jejak audit bersifat baca-saja dan tidak dapat diubah atau dihapus.</p></div></section>
    <section class="admin-panel activity-panel">
        <form class="admin-search admin-search-wide activity-filter" method="get" action="<?= site_url('aktivitas') ?>">
            <label>Dari tanggal<input class="form-control" type="date" name="from" value="<?= esc($from) ?>"></label>
            <label>Sampai tanggal<input class="form-control" type="date" name="to" value="<?= esc($to) ?>"></label>
            <label class="admin-search-query">Cari pengguna/aksi/modul<input class="form-control" type="search" name="q" value="<?= esc($search) ?>" placeholder="Masukkan kata kunci"></label>
            <button class="btn activity-filter-submit" type="submit">Terapkan filter</button>
        </form>
        <div class="table-responsive activity-table-wrapper"><table class="table table-hover align-middle mb-0 activity-table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Peran</th><th>Aktivitas</th><th>Modul</th><th>ID data</th><th>Rincian</th></tr></thead>
            <tbody>
            <?php foreach ($events as $event): ?><?php $details = $event['after_data'] ?: $event['before_data']; ?><tr><td class="activity-time"><?= esc($event['created_at']) ?></td><td class="activity-user"><span class="activity-user-inline"><span class="activity-user-avatar" aria-hidden="true"><?php if (is_string($event['profile_photo']) && $event['profile_photo'] !== ''): ?><img src="<?= esc(site_url('profil/foto/' . $event['user_id'] . '/' . $event['profile_photo'] . '?v=' . rawurlencode($event['profile_photo'])), 'attr') ?>" alt=""><?php else: ?><?= esc(mb_strtoupper(mb_substr($event['full_name'], 0, 1))) ?><?php endif ?></span><span><?= esc($event['full_name']) ?></span></span></td><td class="activity-role"><?= esc($event['role_name']) ?></td><td class="activity-action"><?= esc($event['action']) ?></td><td class="activity-module"><?= esc($event['entity_type']) ?></td><td class="activity-id"><?= esc($event['entity_id'] ?? '—') ?></td><td><?php if ($details): ?><details><summary class="activity-details-summary">Lihat</summary><pre class="admin-json"><?= esc($details) ?></pre></details><?php else: ?>—<?php endif ?></td></tr><?php endforeach ?>
            <?php if ($events === []): ?><tr><td colspan="7" class="admin-empty">Belum ada aktivitas pada periode ini.</td></tr><?php endif ?>
            </tbody>
        </table></div>
        <p class="admin-footnote">Menampilkan maksimal 200 aktivitas terbaru.</p>
    </section>
</main>
</div>
</div>
</body>
</html>
