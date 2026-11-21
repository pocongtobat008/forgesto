<?php
/**
 * @var array $queue
 * @var array $progress
 * @var array $filters
 * @var array $groups
 * @var int $minPercent
 * @var array $history
 * @var array $recommendation
 * @var array $postedAll
 * @var array $recheck
 * @var string $tab
 */
use App\Core\View;
use App\Core\Request;

$sumTotal   = array_sum(array_map(static fn ($r) => (int) $r['total'], $progress));
$sumPosted  = array_sum(array_map(static fn ($r) => (int) $r['posted'], $progress));
$sumAudited = array_sum(array_map(static fn ($r) => (int) $r['audited'], $progress));
$groupsOk = 0;
foreach ($progress as $r) {
    if ((int) $r['needed'] > 0 && (int) $r['audited'] >= (int) $r['needed']) { $groupsOk++; }
}
$groupCount = count($progress);

/* ---- helper tampilan qty (Sistem / Hitung / Selisih) ---- */
$__qdiff = static function ($expected, $counted): ?int {
    if ($expected === null || $counted === null) { return null; }
    return (int) $counted - (int) $expected;
};
$__qcls = static function (?int $d): string {
    if ($d === null) { return ''; }
    return $d > 0 ? 'is-plus' : ($d < 0 ? 'is-minus' : 'is-zero');
};
$__qtxt = static function (?int $d): string {
    return $d === null ? '—' : (($d > 0 ? '+' : '') . $d);
};

/* ---- payload detail kaya (dibaca drawer detail generik sf-tables-expand.js) ---- */
$__xrdGroup = static function (array $row, int $audited, int $needed, int $pct, bool $ok, int $minPercent): string {
    $f = [
        ['k' => 'Kode Group', 'v' => (string) $row['code']],
        ['k' => 'Total Item', 'v' => (string) (int) $row['total']],
        ['k' => 'Terposting', 'v' => (string) (int) $row['posted']],
        ['k' => 'Sudah Diaudit', 'v' => (string) $audited],
        ['k' => 'Target minimal (' . $minPercent . '%)', 'v' => (string) $needed],
        ['k' => 'Sisa belum diaudit', 'v' => (string) max(0, $needed - $audited)],
        ['k' => 'Progres', 'v' => $pct . '%'],
        ['k' => 'Status target', 'v' => $ok ? 'Target tercapai' : 'Belum capai target'],
        ['k' => 'Belum dihitung', 'v' => (string) (int) ($row['not_counted'] ?? 0)],
        ['k' => 'Menunggu audit', 'v' => (string) (int) ($row['not_audited'] ?? 0)],
        ['k' => 'Perlu cek ulang', 'v' => (string) (int) ($row['recount_count'] ?? 0)],
    ];

    return (string) json_encode([
        'title'  => (string) $row['name'],
        'code'   => (string) $row['code'],
        'url'    => url('items?group_id=' . (int) $row['id']),
        'note'   => sprintf('%s · %d item · target minimal %d%% (%d item)', $row['name'], (int) $row['total'], $minPercent, $needed),
        'fields' => $f,
    ], JSON_UNESCAPED_UNICODE);
};

$__xrdItem = static function (array $it, bool $recon = false): string {
    $f = [
        ['k' => 'Kode', 'v' => (string) ($it['code'] ?? '')],
        ['k' => 'Group', 'v' => (string) ($it['group_name'] ?? '')],
        ['k' => 'Kategori', 'v' => (string) ($it['category'] ?? '')],
        ['k' => 'Lokasi', 'v' => (string) ($it['location_name'] ?? '')],
        ['k' => 'Device', 'v' => (string) ($it['device_name'] ?? '')],
        ['k' => 'Satuan', 'v' => (string) ($it['unit'] ?? '')],
        ['k' => 'Harga Satuan', 'v' => isset($it['unit_price']) ? 'Rp ' . number_format((float) $it['unit_price'], 0, ',', '.') : ''],
    ];

    if (can_see_stock_qty() && array_key_exists('expected_qty', $it)) {
        $f[] = ['k' => 'Qty Sistem', 'v' => $it['expected_qty'] === null ? '—' : (string) (int) $it['expected_qty']];
    }

    $counted = $recon ? ($it['recon_counted'] ?? null) : ($it['counted_qty'] ?? null);
    $f[] = ['k' => $recon ? 'Hitung Cek Ulang' : 'Hasil Hitung', 'v' => $counted === null ? '—' : (string) (int) $counted];

    if ($recon) {
        $st = (string) ($it['recon_status'] ?? '');
        $f[] = ['k' => 'Status Cek Ulang', 'v' => ['draft' => 'Draft', 'pending_verify' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'][$st] ?? $st];
    } else {
        $f[] = ['k' => 'Status Audit', 'v' => (string) ($it['audit_status'] ?? '')];
    }

    $f[] = ['k' => 'Dihitung Oleh', 'v' => (string) ($it['counted_by_name'] ?? '')];
    $f[] = ['k' => 'Waktu Hitung', 'v' => ! empty($it['counted_at']) ? (string) $it['counted_at'] : ''];
    $f[] = ['k' => 'Diposting Oleh', 'v' => (string) ($it['posted_by_name'] ?? '')];
    $f[] = ['k' => 'Waktu Posting', 'v' => ! empty($it['posted_at']) ? (string) $it['posted_at'] : ''];
    $f[] = ['k' => 'Observer', 'v' => (string) ($it['observers'] ?? '')];
    $f[] = ['k' => 'Auditor', 'v' => (string) ($it['auditors'] ?? '')];

    $f = array_values(array_filter($f, static fn (array $x): bool => trim((string) $x['v']) !== ''));

    return (string) json_encode([
        'title'  => (string) ($it['name'] ?? ''),
        'code'   => (string) ($it['code'] ?? ''),
        'url'    => url('items/' . (int) ($it['id'] ?? 0)),
        'fields' => $f,
    ], JSON_UNESCAPED_UNICODE);
};

?>
<?= page_hero() ?>
<div class="page-head has-hero">
    <div>
        <h1><?= __('Audit') ?></h1>
        <p>Lakukan pengecekan minimal <?= (int) $minPercent ?>% data per group yang didelegasikan.</p>
    </div>
    <div class="spacer"></div>
    <button type="button" class="btn btn-brand" data-scan-open aria-label="<?= __('Scan barcode atau QR') ?>">
        <?= icon('scan') ?> <?= __('Scan Barcode') ?>
    </button>
    <a class="btn btn-outline" href="<?= url('audit/history') ?>"><?= icon('list') ?> Riwayat Audit</a>
</div>

<?= \App\Core\View::partial('partials/process-trail', ['trail' => $trail ?? [], 'trailGroupId' => $trailGroupId ?? null]) ?>
<?php
$cfCol = $filters['col'] ?? [];
$xfBtn = static fn (string $k, string $lbl): string => '<button type="button" class="xf-btn' . (! empty($cfCol[$k]) ? ' is-active' : '') . '" data-xf="' . $k . '" aria-label="' . e(__('Filter kolom :l', ['l' => __($lbl)])) . '" aria-haspopup="dialog" title="Filter">' . icon('filter') . '</button>';

// --- Tiga tab Audit ---
$__at = $tab ?? 'sample';
$__tabBase = $_GET;
unset($__tabBase['tab'], $__tabBase['page']);
$__tabLink = static function (string $t) use ($__tabBase): string {
    $q = $__tabBase; $q['tab'] = $t;
    return url('audit') . '?' . http_build_query($q);
};
$__recCount  = count($recommendation);
$__postCount = (int) $postedAll['total'];
$__rechCount = (int) $recheck['total'];
?>

<div class="grid grid-4 grid-tablet-4">
    <div class="stat is-brand" style="--i:0">
        <div class="stat-icon"><?= icon('layers') ?></div>
        <span class="stat-label"><?= __('Group capai target') ?></span>
        <div class="stat-value"><?= (int) $groupsOk ?></div>
        <div class="stat-meta">dari <?= (int) $groupCount ?> group sudah memenuhi <?= (int) $minPercent ?>%</div>
    </div>
    <div class="stat is-info" style="--i:1">
        <div class="stat-icon"><?= icon('package') ?></div>
        <span class="stat-label"><?= __('Total item') ?></span>
        <div class="stat-value"><?= (int) $sumTotal ?></div>
        <div class="stat-meta"><?= (int) $sumPosted ?> terposting</div>
    </div>
    <div class="stat is-success" style="--i:2">
        <div class="stat-icon"><?= icon('clipboard-check') ?></div>
        <span class="stat-label"><?= __('Sudah diaudit') ?></span>
        <div class="stat-value"><?= (int) $sumAudited ?></div>
        <div class="stat-meta"><?= percent((int) $sumAudited, (int) $sumTotal) ?>% dari total</div>
    </div>
    <div class="stat is-warning" style="--i:3">
        <div class="stat-icon"><?= icon('clock') ?></div>
        <span class="stat-label"><?= __('Antrean audit') ?></span>
        <div class="stat-value"><?= (int) $queue['total'] ?></div>
        <div class="stat-meta"><?= __('item menunggu dicek') ?></div>
    </div>
</div>

<style>
.coverage-toolbar { gap: 0.75rem !important; padding: 0.75rem 1.15rem !important; }
.coverage-filters { display: flex; align-items: center; gap: 0.75rem; flex: 0 0 auto; }
.coverage-search-group {
    position: relative;
    display: flex;
    align-items: center;
    flex: 1 1 240px;
    max-width: 340px;
}
.coverage-search-group svg {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #94a3b8;
    pointer-events: none;
}
.coverage-search-group .coverage-search {
    display: flex;
    align-items: center;
    width: 100%;
    position: relative;
}
.coverage-search-group input {
    width: 100%;
    min-height: 40px;
    padding: .5rem .8rem .5rem 2.1rem;
    font-size: .9rem;
    border: 1px solid var(--slate-200, #e2e8f0);
    border-radius: 11px;
    background: var(--surface, #fff);
    color: inherit;
}
.coverage-search-group input:focus {
    outline: none;
    border-color: #f2620f;
    box-shadow: 0 0 0 3px rgba(242, 98, 15, .13);
}
.coverage-status {
    min-height: 40px;
    min-width: 130px;
    padding: .5rem .8rem;
    font-size: .9rem;
    border: 1px solid var(--slate-200, #e2e8f0);
    border-radius: 11px;
    background: var(--surface, #fff);
    color: inherit;
}
@media (max-width: 820px) {
    .coverage-heading p { display: none; }
}
@media (max-width: 600px) {
    .coverage-toolbar { flex-direction: column; align-items: stretch !important; gap: 0.75rem !important; }
    .coverage-filters { flex-direction: column; gap: 0.75rem; width: 100%; }
    .coverage-search-group { width: 100%; max-width: none; min-width: 0; }
    .coverage-status { width: 100%; min-width: 0; }
}
</style>
<div class="card mt-2 coverage-card">
    <div class="card-toolbar coverage-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.9rem 1.15rem;border-bottom:1px solid var(--border);">
        <div class="coverage-heading" style="min-width:220px;flex:1 1 260px;">
            <h2 style="font-size:1.05rem;font-weight:700;margin:0;display:flex;align-items:center;gap:.5rem;"><?= icon('chart') ?> Cakupan Audit per Group</h2>
            <p style="margin:.25rem 0 0;color:var(--muted);font-size:.78rem;">Pantau pencapaian target audit setiap group.</p>
        </div>
        <form method="get" action="<?= Request::path() ?>" id="cov-filter-form" data-v="1795249839" class="coverage-filters" style="display:flex;align-items:center;gap:.75rem;flex:0 1 auto;min-width:0;margin:0;">
            <label class="sr-only" for="cov-search">Cari group</label>
            <div class="coverage-search-group">
                <label class="coverage-search" for="cov-search">
                    <?= icon('search') ?>
                    <input id="cov-search" type="search" name="cov_q" value="<?= e($__covQ ?? '') ?>" placeholder="<?= __('Cari nama atau kode group') ?>" autocomplete="off">
                </label>
            </div>
            <label class="sr-only" for="cov-status">Filter status cakupan</label>
            <select id="cov-status" name="cov_f" class="coverage-status" style="padding:0 0.75rem;border-radius:var(--radius-sm);font-size:0.82rem;">
                <option value="all" <?= ($__covF ?? 'all') === 'all' ? 'selected' : '' ?>><?= __('Semua status') ?></option>
                <option value="ok" <?= ($__covF ?? 'all') === 'ok' ? 'selected' : '' ?>><?= __('Target OK') ?></option>
                <option value="below" <?= ($__covF ?? 'all') === 'below' ? 'selected' : '' ?>><?= __('Di bawah target') ?></option>
            </select>
            <?php foreach ($_GET as $k => $v_get): ?>
                <?php if (!in_array($k, ['cov_q', 'cov_f', 'cov_page'])): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v_get) ?>">
                <?php endif; ?>
            <?php endforeach; ?>

        </form>

        <span class="badge badge-brand" style="white-space:nowrap;">Target minimal <?= (int) $minPercent ?>%</span>
    </div>
    <div data-cov-wrapper>
    <div class="table-wrap">
        <table class="data" id="audit-coverage-table" data-colmgr-key="audit-cov-v1" data-colmgr-prefix="audit-cov"><caption class="sr-only">Cakupan audit per group</caption>
            <thead>
                <tr>
                    <th data-col="group"><?= __('Group') ?></th>
                    <th data-col="total" class="col-hide-tablet t-center"><?= __('Total') ?></th>
                    <th data-col="posted" class="col-hide-tablet t-center"><?= __('Terposting') ?></th>
                    <th data-col="audited" class="col-hide-tablet t-center"><?= __('Sudah diaudit') ?></th>
                    <th data-col="target" class="t-center">Target (<?= (int) $minPercent ?>%)</th>
                    <th data-col="progress" class="col-progress"><?= __('Progres') ?></th>
                    <th data-col="aksi" class="t-right"><?= __('Aksi') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $__covQ = trim((string)($_GET['cov_q'] ?? ''));
                    $__covF = (string)($_GET['cov_f'] ?? 'all');
                    
                    $__filteredProgress = $progress;
                    if ($__covQ !== '' || $__covF !== 'all') {
                        $__filteredProgress = array_filter($progress, function($r) use ($__covQ, $__covF, $minPercent) {
                            $matchQ = ($__covQ === '' || stripos((string)$r['name'], $__covQ) !== false || stripos((string)$r['code'], $__covQ) !== false);
                            
                            $needed = (int)$r['needed'];
                            $audited = (int)$r['audited'];
                            $ok = ($needed > 0 && $audited >= $needed);
                            
                            $matchF = true;
                            if ($__covF === 'ok') $matchF = $ok;
                            elseif ($__covF === 'below') $matchF = !$ok;
                            
                            return $matchQ && $matchF;
                        });
                    }

                    $__covPage = max(1, (int) ($_GET['cov_page'] ?? 1));
                    $__covPer = 10;
                    $__covTotal = count($__filteredProgress);
                    $__covLast = max(1, (int) ceil($__covTotal / $__covPer));
                    $__covOffset = ($__covPage - 1) * $__covPer;
                    $__covRows = array_slice($__filteredProgress, $__covOffset, $__covPer);
                ?>
                <?php if ($__covTotal === 0): ?>
                    <tr><td colspan="7" class="text-center faint" style="padding:1.5rem;"><?= __('Belum ada group.') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($__covRows as $row): ?>
                        <?php
                        $needed = (int) $row['needed'];
                        $audited = (int) $row['audited'];
                        $ok = $audited >= $needed && $needed > 0;
                        $pct = $needed > 0 ? min(100, (int) round($audited / $needed * 100)) : 0;
                        $__json = $__xrdGroup($row, $audited, $needed, $pct, $ok, (int) $minPercent);
                        ?>
                        <tr data-xrd-json="<?= e($__json) ?>">
                            <td data-label="<?= __('Group') ?>">
                                <div class="cell-title"><?= e($row['name']) ?></div>
                                <div class="cell-sub"><?= e($row['code']) ?></div>
                            </td>
                            <td data-label="<?= __('Total') ?>" class="col-hide-tablet t-center mono tabular"><?= (int) $row['total'] ?></td>
                            <td data-label="<?= __('Terposting') ?>" class="col-hide-tablet t-center mono tabular"><?= (int) $row['posted'] ?></td>
                            <td data-label="<?= __('Diaudit') ?>" class="col-hide-tablet t-center mono tabular"><?= $audited ?></td>
                            <td data-label="<?= __('Target') ?>" class="t-center mono tabular"><?= $needed ?></td>
                            <td data-label="<?= __('Progres') ?>">
                                <div class="coverage <?= $ok ? 'is-ok' : 'is-warn' ?>">
                                    <div class="bar <?= $ok ? 'is-success' : 'is-warning' ?> cov-bar">
                                        <span style="width:<?= $pct ?>%"></span>
                                    </div>
                                    <span class="cov-pct"><?= $pct ?>%</span>
                                </div>
                            </td>
                            <td data-label="" class="t-right">
                                <a class="btn btn-outline btn-xs" href="<?= url('items?group_id=' . (int) $row['id'] . '&count_status=posted&audit_status=pending') ?>"><?= icon('eye') ?> Lihat data</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($__covTotal > $__covPer): ?>
    <div class="pg-bar">
        <div class="pg-mode">
            <span class="pg-mode-info">Menampilkan <?= (int)($__covOffset + 1) ?>&ndash;<?= min($__covOffset + $__covPer, $__covTotal) ?> dari <?= $__covTotal ?> group</span>
        </div>
        <nav class="pagination" aria-label="Navigasi halaman">
            <?php
            $__covLink = function (int $target) {
                $params = array_merge($_GET, ['cov_page' => $target]);
                return Request::path() . '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
            };
            ?>
            <?php if ($__covPage > 1): ?>
                <a href="<?= e($__covLink($__covPage - 1)) ?>" aria-label="Halaman sebelumnya"><?= icon('chev-left') ?></a>
            <?php else: ?>
                <span class="is-disabled"><?= icon('chev-left') ?></span>
            <?php endif; ?>
            <?php $__start = max(1, $__covPage - 2); $__end = min($__covLast, $__covPage + 2); ?>
            <?php if ($__start > 1): ?>
                <a href="<?= e($__covLink(1)) ?>">1</a>
                <?php if ($__start > 2): ?><span class="is-disabled">&hellip;</span><?php endif; ?>
            <?php endif; ?>
            <?php for ($i = $__start; $i <= $__end; $i++): ?>
                <?php if ($i === $__covPage): ?>
                    <span class="is-active"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e($__covLink($i)) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($__end < $__covLast): ?>
                <?php if ($__end < $__covLast - 1): ?><span class="is-disabled">&hellip;</span><?php endif; ?>
                <a href="<?= e($__covLink($__covLast)) ?>"><?= $__covLast ?></a>
            <?php endif; ?>
            <?php if ($__covPage < $__covLast): ?>
                <a href="<?= e($__covLink($__covPage + 1)) ?>" aria-label="Halaman berikutnya"><?= icon('chev-right') ?></a>
            <?php else: ?>
                <span class="is-disabled"><?= icon('chev-right') ?></span>
            <?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
    </div>
</div>

<div class="sf-tabs audit-tabs" style="margin:1.25rem 0 .75rem;" role="tablist" aria-label="<?= __('Kelompok audit') ?>">
    <a class="tab-pill<?= $__at === 'sample' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $__at === 'sample' ? 'true' : 'false' ?>" href="<?= e($__tabLink('sample')) ?>" data-tab-id="sample">
        <?= icon('info') ?> Rekomendasi <?= (int) $minPercent ?>% <span class="tab-count"><?= $__recCount ?></span>
    </a>
    <a class="tab-pill<?= $__at === 'posted' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $__at === 'posted' ? 'true' : 'false' ?>" href="<?= e($__tabLink('posted')) ?>" data-tab-id="posted">
        <?= icon('send') ?> Semua diposting <span class="tab-count"><?= $__postCount ?></span>
    </a>
    <a class="tab-pill<?= $__at === 'recheck' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $__at === 'recheck' ? 'true' : 'false' ?>" href="<?= e($__tabLink('recheck')) ?>" data-tab-id="recheck">
        <?= icon('refresh') ?> Cek ulang Admin STO <span class="tab-count"><?= $__rechCount ?></span>
    </a>
</div>

<div id="audit-tab-content">
<?php if ($__at === 'sample'): ?>
<!-- ====================================================================== -->
<!-- Tab 1: Rekomendasi sampel 10%                                          -->
<!-- ====================================================================== -->
<div class="card mt-2">
    <div class="card-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.85rem 1.15rem;border-bottom:1px solid var(--border);">
        <form method="get" action="<?= url('audit') ?>" id="audit-filter" class="filters" style="display:flex;align-items:center;gap:.75rem;margin:0;flex-wrap:wrap;">
            <input type="hidden" name="tab" value="<?= e($__at) ?>">
            <div class="form-group" style="margin:0;">
                <select id="group_id" name="group_id" data-auto-submit aria-label="<?= __('Group') ?>" style="min-height:38px;">
                    <option value=""><?= __('Semua group') ?></option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?= (int) $group['id'] ?>" <?= (int) ($filters['group_id'][0] ?? 0) === (int) $group['id'] ? 'selected' : '' ?>>
                            <?= e($group['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('audit?tab=' . e($__at)) ?>"><?= icon('x') ?> Reset</a>
        </form>
        <div class="table-toolbar" style="margin-left:auto;">
            <span class="badge badge-warning"><?= (int) $__recCount ?> item disarankan</span>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data" id="audit-sample-table" data-colmgr-key="audit-sample-v2" data-colmgr-prefix="audit-sample" data-colmgr-preset="code,name,group,expected,counted,diff" data-qty-count="<?= can_see_stock_qty() ? 3 : 1 ?>"><caption class="sr-only">Rekomendasi audit belum memenuhi target</caption>
            <thead>
                <tr>
                    <th data-col="code" class="xf-th"><span class="xf-label"><?= __('Kode') ?></span><?= $xfBtn('code', 'Kode') ?></th>
                    <th data-col="name" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Nama') ?></span><?= $xfBtn('name', 'Nama') ?></th>
                    <th data-col="group" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Group') ?></span><?= $xfBtn('group', 'Group') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="expected" class="t-center xf-th" title="<?= __('Qty sistem (stok menurut sistem)') ?>"><span class="xf-label"><?= __('Sistem') ?></span><?= can_see_stock_qty() ? $xfBtn('expected', 'Sistem') : '' ?></th><?php endif; ?>
                    <th data-col="counted" class="t-center xf-th" title="<?= __('Qty hasil hitung petugas') ?>"><span class="xf-label"><?= __('Hitung') ?></span><?= $xfBtn('counted', 'Hitung') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="diff" class="t-center xf-th" title="<?= __('Selisih = qty hitung − qty sistem') ?>"><span class="xf-label"><?= __('Selisih') ?></span><?= $xfBtn('diff', 'Selisih') ?></th><?php endif; ?>
                    <th data-col="aksi" class="t-right"><?= __('Aksi') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($__recCount === 0): ?>
                    <tr><td colspan="<?= can_see_stock_qty() ? 7 : 6 ?>"><div class="empty-state"><div class="empty-icon"><?= icon('check') ?></div><h3><?= __('Tidak ada rekomendasi') ?></h3><p>Semua group sudah memenuhi target <?= (int) $minPercent ?>% audit.</p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($recommendation as $item): ?>
                        <?php $__json = $__xrdItem($item); ?>
                        <tr data-xrd-json="<?= e($__json) ?>">
                            <td data-label="<?= __('Kode') ?>"><?= e($item['code']) ?></td>
                            <td data-label="<?= __('Nama') ?>" class="cell-title"><?= e($item['name']) ?></td>
                            <td data-label="<?= __('Group') ?>" class="col-hide-tablet"><?= e($item['group_name']) ?></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Qty Sistem') ?>" class="t-center mono tabular qcell qcell-sys"><span class="qcell-lbl"><?= __('Sistem') ?></span><span class="qcell-val"><?= (int) $item['expected_qty'] ?></span></td><?php endif; ?>
                            <?php $__d = $__qdiff($item['expected_qty'] ?? null, $item['counted_qty'] ?? null); ?>
                            <td data-label="<?= __('Qty Hitung') ?>" class="t-center mono tabular qcell qcell-count"><span class="qcell-lbl"><?= __('Hitung') ?></span><span class="qcell-val"><?= $item['counted_qty'] === null ? '—' : (int) $item['counted_qty'] ?></span></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Selisih') ?>" class="t-center mono tabular qcell qcell-diff <?= $__qcls($__d) ?>"><span class="qcell-lbl"><?= __('Selisih') ?></span><span class="qcell-val"><?= $__qtxt($__d) ?></span></td><?php endif; ?>
                            <td data-label="" class="t-right">
                                <?php if (empty($isReadOnly)): ?>
                                <form method="post" action="<?= url('audit/' . (int) $item['id'] . '/check') ?>" class="form-count-action form-audit-action">
                                    <?= csrf_field() ?>
                                    <input type="number" name="audited_qty" min="0" value="<?= $item['counted_qty'] === null ? '' : (int) $item['counted_qty'] ?>" placeholder="0"
                                           class="input-counted-qty input-audit-qty" aria-label="<?= __('Jumlah hasil audit fisik') ?>" required>
                                    <button type="button" class="btn btn-outline btn-xs btn-count-action btn-audit-action" aria-label="<?= __('Simpan hasil audit') ?>" title="<?= __('Simpan hasil audit') ?>"><?= icon('check') ?></button>
                                    <button type="button" class="btn btn-ghost btn-xs js-audit-open"
                                            data-action="<?= url('audit/' . (int) $item['id'] . '/check') ?>"
                                            data-code="<?= e($item['code']) ?>" data-name="<?= e($item['name']) ?>"
                                            data-group="<?= e($item['group_name']) ?>"
                                            data-expected="<?= can_see_stock_qty() ? (int) $item['expected_qty'] : '—' ?>"
                                            data-counted="<?= $item['counted_qty'] === null ? '—' : (int) $item['counted_qty'] ?>"
                                            aria-label="<?= __('Buka form audit lengkap') ?>" title="<?= __('Buka form audit lengkap (catatan)') ?>"><?= icon('clipboard-check') ?></button>
                                </form>
                                <?php else: ?>
                                    <span class="badge badge-subtle"><?= icon('lock') ?> Terkunci</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($__at === 'posted'): ?>
<!-- ====================================================================== -->
<!-- Tab 2: Semua item diposting observer                                   -->
<!-- ====================================================================== -->
<div class="card mt-2">
    <div class="card-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.85rem 1.15rem;border-bottom:1px solid var(--border);">
        <form method="get" action="<?= url('audit') ?>" id="audit-filter" class="filters" style="display:flex;align-items:center;gap:.75rem;margin:0;flex-wrap:wrap;">
            <input type="hidden" name="tab" value="<?= e($__at) ?>">
            <div class="form-group" style="margin:0;">
                <select id="group_id" name="group_id" data-auto-submit aria-label="<?= __('Group') ?>" style="min-height:38px;">
                    <option value=""><?= __('Semua group') ?></option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?= (int) $group['id'] ?>" <?= (int) ($filters['group_id'][0] ?? 0) === (int) $group['id'] ? 'selected' : '' ?>>
                            <?= e($group['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('audit?tab=' . e($__at)) ?>"><?= icon('x') ?> Reset</a>
        </form>
        <div class="table-toolbar" style="margin-left:auto;">
            <span class="badge badge-info"><?= $__postCount ?> item</span>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data" id="audit-posted-table" data-colmgr-key="audit-posted-v2" data-colmgr-prefix="audit-posted" data-colmgr-preset="code,name,group,expected,counted,diff,audit" data-qty-count="<?= can_see_stock_qty() ? 3 : 1 ?>"><caption class="sr-only">Audit yang sudah diposting</caption>
            <thead>
                <tr>
                    <th data-col="code" class="xf-th"><span class="xf-label"><?= __('Kode') ?></span><?= $xfBtn('code', 'Kode') ?></th>
                    <th data-col="name" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Nama') ?></span><?= $xfBtn('name', 'Nama') ?></th>
                    <th data-col="group" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Group') ?></span><?= $xfBtn('group', 'Group') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="expected" class="t-center xf-th" title="<?= __('Qty sistem (stok menurut sistem)') ?>"><span class="xf-label"><?= __('Sistem') ?></span><?= can_see_stock_qty() ? $xfBtn('expected', 'Sistem') : '' ?></th><?php endif; ?>
                    <th data-col="counted" class="t-center xf-th" title="<?= __('Qty hasil hitung petugas') ?>"><span class="xf-label"><?= __('Hitung') ?></span><?= $xfBtn('counted', 'Hitung') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="diff" class="t-center xf-th" title="<?= __('Selisih = qty hitung − qty sistem') ?>"><span class="xf-label"><?= __('Selisih') ?></span><?= $xfBtn('diff', 'Selisih') ?></th><?php endif; ?>
                    <th data-col="audit" class="t-center xf-th"><span class="xf-label"><?= __('Status audit') ?></span><?= $xfBtn('audit', 'Status audit') ?></th>
                    <th data-col="aksi" class="t-right"><?= __('Aksi') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($postedAll['items'] === []): ?>
                    <tr><td colspan="<?= can_see_stock_qty() ? 8 : 7 ?>" class="text-center faint" style="padding:1.4rem;"><?= __('Belum ada item diposting.') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($postedAll['items'] as $item): ?>
                        <?php $__as = (string) $item['audit_status']; ?>
                        <?php $__json = $__xrdItem($item); ?>
                        <tr data-xrd-json="<?= e($__json) ?>">
                            <td data-label="<?= __('Kode') ?>"><?= e($item['code']) ?></td>
                            <td data-label="<?= __('Nama') ?>" class="cell-title"><?= e($item['name']) ?></td>
                            <td data-label="<?= __('Group') ?>" class="col-hide-tablet"><?= e($item['group_name']) ?></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Qty Sistem') ?>" class="t-center mono tabular qcell qcell-sys"><span class="qcell-lbl"><?= __('Sistem') ?></span><span class="qcell-val"><?= (int) $item['expected_qty'] ?></span></td><?php endif; ?>
                            <?php $__d = $__qdiff($item['expected_qty'] ?? null, $item['counted_qty'] ?? null); ?>
                            <td data-label="<?= __('Qty Hitung') ?>" class="t-center mono tabular qcell qcell-count"><span class="qcell-lbl"><?= __('Hitung') ?></span><span class="qcell-val"><?= $item['counted_qty'] === null ? '—' : (int) $item['counted_qty'] ?></span></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Selisih') ?>" class="t-center mono tabular qcell qcell-diff <?= $__qcls($__d) ?>"><span class="qcell-lbl"><?= __('Selisih') ?></span><span class="qcell-val"><?= $__qtxt($__d) ?></span></td><?php endif; ?>
                            <td data-label="<?= __('Status audit') ?>" class="t-center">
                                <span class="badge <?= $__as === 'audited' ? 'badge-success' : ($__as === 'discrepancy' ? 'badge-danger' : ($__as === 'resolved' ? 'badge-info' : 'badge-danger')) ?>">
                                    <?= e(['pending' => __('Belum diaudit'), 'audited' => __('Sesuai'), 'discrepancy' => __('Selisih'), 'resolved' => __('Selesai')][$__as] ?? $__as) ?>
                                </span>
                            </td>
                            <td data-label="" class="t-right">
                                <?php if ($__as === 'pending'): ?>
                                    <form method="post" action="<?= url('audit/' . (int) $item['id'] . '/check') ?>" class="form-count-action form-audit-action">
                                        <?= csrf_field() ?>
                                        <input type="number" name="audited_qty" min="0" value="<?= $item['counted_qty'] === null ? '' : (int) $item['counted_qty'] ?>" placeholder="0"
                                               class="input-counted-qty input-audit-qty" aria-label="<?= __('Jumlah hasil audit fisik') ?>" required>
                                        <button type="button" class="btn btn-outline btn-xs btn-count-action btn-audit-action" aria-label="<?= __('Simpan hasil audit') ?>" title="<?= __('Simpan hasil audit') ?>"><?= icon('check') ?></button>
                                        <button type="button" class="btn btn-ghost btn-xs js-audit-open"
                                                data-action="<?= url('audit/' . (int) $item['id'] . '/check') ?>"
                                                data-code="<?= e($item['code']) ?>" data-name="<?= e($item['name']) ?>"
                                                data-group="<?= e($item['group_name']) ?>"
                                                data-expected="<?= can_see_stock_qty() ? (int) $item['expected_qty'] : '—' ?>"
                                                data-counted="<?= $item['counted_qty'] === null ? '—' : (int) $item['counted_qty'] ?>"
                                                aria-label="<?= __('Buka form audit lengkap') ?>" title="<?= __('Buka form audit lengkap (catatan)') ?>"><?= icon('clipboard-check') ?></button>
                                    </form>
                                <?php else: ?>
                                    <a class="btn btn-outline btn-xs" href="<?= url('items/' . (int) $item['id']) ?>"><?= icon('eye') ?> Detail</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= View::partial('partials/pagination', ['paginator' => $postedAll, 'query' => array_filter(['tab' => $__at, 'group_id' => $filters['group_id'][0] ?? ''])]) ?>
</div>

<?php elseif ($__at === 'recheck'): ?>
<!-- ====================================================================== -->
<!-- Tab 3: Instruksi cek ulang Admin STO                                  -->
<!-- ====================================================================== -->
<div class="card mt-2">
    <div class="card-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.85rem 1.15rem;border-bottom:1px solid var(--border);">
        <form method="get" action="<?= url('audit') ?>" id="audit-filter" class="filters" style="display:flex;align-items:center;gap:.75rem;margin:0;flex-wrap:wrap;">
            <input type="hidden" name="tab" value="<?= e($__at) ?>">
            <div class="form-group" style="margin:0;">
                <select id="group_id" name="group_id" data-auto-submit aria-label="<?= __('Group') ?>" style="min-height:38px;">
                    <option value=""><?= __('Semua group') ?></option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?= (int) $group['id'] ?>" <?= (int) ($filters['group_id'][0] ?? 0) === (int) $group['id'] ? 'selected' : '' ?>>
                            <?= e($group['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('audit?tab=' . e($__at)) ?>"><?= icon('x') ?> Reset</a>
        </form>
        <div class="table-toolbar" style="margin-left:auto;">
            <span class="badge badge-warning"><?= $__rechCount ?> item</span>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data" id="audit-recheck-table" data-colmgr-key="audit-recheck-v2" data-colmgr-prefix="audit-recheck" data-colmgr-preset="code,name,group,location,expected,counted,diff,status" data-qty-count="<?= can_see_stock_qty() ? 3 : 1 ?>"><caption class="sr-only">Cek ulang Admin STO</caption>
            <thead>
                <tr>
                    <th data-col="code" class="xf-th"><span class="xf-label"><?= __('Kode') ?></span><?= $xfBtn('code', 'Kode') ?></th>
                    <th data-col="name" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Nama') ?></span><?= $xfBtn('name', 'Nama') ?></th>
                    <th data-col="group" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Group') ?></span><?= $xfBtn('group', 'Group') ?></th>
                    <th data-col="location" class="col-hide-tablet xf-th"><span class="xf-label"><?= __('Lokasi') ?></span><?= $xfBtn('location', 'Lokasi') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="expected" class="t-center xf-th" title="<?= __('Qty sistem (stok menurut sistem)') ?>"><span class="xf-label"><?= __('Sistem') ?></span><?= can_see_stock_qty() ? $xfBtn('expected', 'Sistem') : '' ?></th><?php endif; ?>
                    <th data-col="counted" class="t-center xf-th" title="<?= __('Qty hasil hitung petugas') ?>"><span class="xf-label"><?= __('Hitung') ?></span><?= $xfBtn('counted', 'Hitung') ?></th>
                    <?php if (can_see_stock_qty()): ?><th data-col="diff" class="t-center xf-th" title="<?= __('Selisih = qty hitung − qty sistem') ?>"><span class="xf-label"><?= __('Selisih') ?></span><?= $xfBtn('diff', 'Selisih') ?></th><?php endif; ?>
                    <th data-col="status" class="t-center xf-th"><span class="xf-label"><?= __('Status') ?></span><?= $xfBtn('status', 'Status') ?></th>
                    <th data-col="aksi" class="t-right"><?= __('Aksi') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recheck['items'] === []): ?>
                    <tr><td colspan="<?= can_see_stock_qty() ? 9 : 8 ?>"><div class="empty-state"><div class="empty-icon"><?= icon('check') ?></div><h3><?= __('Tidak ada permintaan cek ulang') ?></h3><p><?= __('Belum ada item yang diminta dicek ulang oleh Admin STO.') ?></p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($recheck['items'] as $item): ?>
                        <?php $__rs = (string) $item['recon_status']; ?>
                        <?php $__json = $__xrdItem($item, true); ?>
                        <tr data-xrd-json="<?= e($__json) ?>">
                            <td data-label="<?= __('Kode') ?>"><?= e($item['code']) ?></td>
                            <td data-label="<?= __('Nama') ?>" class="cell-title"><?= e($item['name']) ?></td>
                            <td data-label="<?= __('Group') ?>" class="col-hide-tablet"><?= e($item['group_name']) ?></td>
                            <td data-label="<?= __('Lokasi') ?>" class="col-hide-tablet"><?= e($item['location_name'] ?: '-') ?></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Qty Sistem') ?>" class="t-center mono tabular qcell qcell-sys"><span class="qcell-lbl"><?= __('Sistem') ?></span><span class="qcell-val"><?= (int) $item['expected_qty'] ?></span></td><?php endif; ?>
                            <?php $__d = $__qdiff($item['expected_qty'] ?? null, $item['recon_counted'] ?? null); ?>
                            <td data-label="<?= __('Qty Hitung') ?>" class="t-center mono tabular qcell qcell-count"><span class="qcell-lbl"><?= __('Hitung') ?></span><span class="qcell-val"><?= $item['recon_counted'] === null ? '—' : (int) $item['recon_counted'] ?></span></td>
                            <?php if (can_see_stock_qty()): ?><td data-label="<?= __('Selisih') ?>" class="t-center mono tabular qcell qcell-diff <?= $__qcls($__d) ?>"><span class="qcell-lbl"><?= __('Selisih') ?></span><span class="qcell-val"><?= $__qtxt($__d) ?></span></td><?php endif; ?>
                            <td data-label="<?= __('Status') ?>" class="t-center">
                                <span class="badge <?= $__rs === 'verified' ? 'badge-success' : ($__rs === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                                    <?= e(['draft' => 'Draft', 'pending_verify' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'][$__rs] ?? $__rs) ?>
                                </span>
                            </td>
                            <td data-label="" class="t-right">
                                <div class="btn-group" style="justify-content:flex-end;gap:8px;">
                                    <a class="btn btn-outline btn-xs" href="<?= url('reconciliation/' . (int) $item['recon_id']) ?>"><?= icon('eye') ?> Detail</a>
                                    <form method="post" action="<?= url('audit/' . (int) $item['id'] . '/check') ?>" class="form-count-action form-audit-action">
                                        <?= csrf_field() ?>
                                        <input type="number" name="audited_qty" min="0" value="<?= $item['recon_counted'] === null ? '' : (int) $item['recon_counted'] ?>" placeholder="0"
                                               class="input-counted-qty input-audit-qty" aria-label="<?= __('Jumlah hasil audit fisik') ?>" required>
                                        <button type="button" class="btn btn-outline btn-xs btn-count-action btn-audit-action" aria-label="<?= __('Simpan hasil audit') ?>" title="<?= __('Simpan hasil audit') ?>"><?= icon('check') ?></button>
                                        <button type="button" class="btn btn-ghost btn-xs js-audit-open"
                                                data-action="<?= url('audit/' . (int) $item['id'] . '/check') ?>"
                                                data-code="<?= e($item['code']) ?>" data-name="<?= e($item['name']) ?>"
                                                data-group="<?= e($item['group_name']) ?>"
                                                data-expected="<?= can_see_stock_qty() ? (int) $item['expected_qty'] : '—' ?>"
                                                data-counted="<?= $item['recon_counted'] === null ? '—' : (int) $item['recon_counted'] ?>"
                                                aria-label="<?= __('Buka form audit lengkap') ?>" title="<?= __('Buka form audit lengkap (catatan)') ?>"><?= icon('clipboard-check') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= View::partial('partials/pagination', ['paginator' => $recheck, 'query' => array_filter(['tab' => $__at, 'group_id' => $filters['group_id'][0] ?? ''])]) ?>
</div>
<?php endif; ?>
</div>

<!-- ====================================================================== -->
<!-- Riwayat Audit Terakhir                                                 -->
<!-- ====================================================================== -->
<div class="card mt-2">
    <div class="card-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.85rem 1.15rem;border-bottom:1px solid var(--border);">
        <h3 style="font-size:1rem;font-weight:700;margin:0;display:flex;align-items:center;gap:.5rem;"><?= icon('clock') ?> Audit terakhir</h3>
        <div class="spacer"></div>
        <a class="btn btn-ghost btn-xs" href="<?= url('audit/history') ?>">Semua riwayat</a>
    </div>
    <div class="table-wrap">
        <table class="data"><caption class="sr-only">Audit terakhir</caption>
            <thead>
                <tr><th><?= __('Item') ?></th><th class="col-hide-tablet"><?= __('Group') ?></th><th class="col-hide-tablet t-center"><?= __('Hasil') ?></th><th class="col-hide-tablet"><?= __('Auditor') ?></th><th class="col-hide-tablet"><?= __('Waktu') ?></th></tr>
            </thead>
            <tbody>
                <?php if ($history['items'] === []): ?>
                    <tr><td colspan="5" class="faint text-center" style="padding:1.2rem;"><?= __('Belum ada audit.') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($history['items'] as $audit): ?>
                        <tr>
                            <td data-label="<?= __('Item') ?>"><?= e($audit['item_code']) ?> <?= e($audit['item_name']) ?></td>
                            <td data-label="<?= __('Group') ?>" class="col-hide-tablet"><?= e($audit['group_name']) ?></td>
                            <td data-label="<?= __('Hasil') ?>" class="col-hide-tablet t-center">
                                <span class="badge <?= $audit['result'] === 'match' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $audit['result'] === 'match' ? __('Sesuai') : __('Selisih') ?>
                                </span>
                            </td>
                            <td data-label="<?= __('Auditor') ?>" class="col-hide-tablet"><?= e($audit['auditor_name'] ?: '-') ?></td>
                            <td data-label="<?= __('Waktu') ?>" class="col-hide-tablet text-sm faint nowrap"><?= e(format_date($audit['audited_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ====================================================================== -->
<!-- Modal Audit inline (menggantikan lompat halaman /audit/{id}/check)     -->
<!-- ====================================================================== -->
<div class="sf-modal-backdrop" id="audit-modal" role="dialog" aria-modal="true" aria-labelledby="audit-modal-title">
    <div class="sf-modal">
        <div class="sf-modal-head">
            <h3 id="audit-modal-title"><?= icon('clipboard-check') ?> <?= __('Input Hasil Pengecekan') ?></h3>
            <button type="button" class="sf-modal-x" data-sf-close aria-label="<?= __('Tutup') ?>">&times;</button>
        </div>
        <form method="post" action="<?= url('audit/0/check') ?>">
            <?= csrf_field() ?>
            <div class="sf-modal-body">
                <div class="sf-ctx">
                    <span><?= __('Kode') ?>: <strong id="audit-modal-code">—</strong></span>
                    <span><?= __('Nama') ?>: <strong id="audit-modal-name">—</strong></span>
                    <span>Group: <strong id="audit-modal-group">—</strong></span>
                </div>
                <div class="sf-compare">
                    <?php if (can_see_stock_qty()): ?>
                        <div><div class="k"><?= __('Qty Sistem') ?></div><div class="v" id="audit-modal-expected">—</div></div>
                    <?php endif; ?>
                    <div><div class="k"><?= __('Hasil Hitung Observer') ?></div><div class="v" id="audit-modal-counted">—</div></div>
                </div>
                <div class="form-group mb-md">
                    <label for="audit-modal-qty" class="font-semibold text-xs uppercase tracking-wider"><?= __('Jumlah Hasil Audit Fisik') ?> <span class="text-danger">*</span></label>
                    <input type="number" id="audit-modal-qty" name="audited_qty" min="0" required
                           inputmode="numeric" style="font-size:1.25rem;font-weight:700;padding:.6rem .8rem;font-family:var(--font-mono);">
                </div>
                <div class="sf-delta-chip" id="audit-modal-delta" <?= can_see_stock_qty() ? '' : 'hidden' ?>>—</div>
                <div class="form-group">
                    <label for="audit-modal-note" class="font-semibold text-xs uppercase tracking-wider"><?= __('Catatan Audit') ?></label>
                    <textarea id="audit-modal-note" name="note" maxlength="255" rows="2"
                              placeholder="<?= __('Keterangan hasil pengecekan (opsional)') ?>"></textarea>
                </div>
            </div>
            <div class="sf-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-sf-close><?= __('Batal') ?></button>
                <button type="submit" class="btn btn-brand btn-sm"><?= icon('check') ?> <?= __('Simpan Hasil Audit') ?></button>
            </div>
        </form>
    </div>
</div>


<!-- Bottom Action Bar (Mobile/Tablet) -->
<div class="bottom-action-bar">
    <button type="button" class="btn btn-primary" data-scan-open style="flex: 1;">
        <?= icon('scan') ?> <?= __('Scan Barcode') ?>
    </button>
</div>

<!-- Modal scanner barcode kamera -->
<div class="modal-backdrop" data-scan-modal role="dialog" aria-modal="true" aria-label="<?= __('Scan barcode') ?>">
    <div class="modal">
        <div class="modal-header">
            <h3><?= icon('scan') ?> <?= __('Scan Barcode / QR') ?></h3>
            <div class="spacer"></div>
            <button type="button" class="icon-btn" data-scan-close aria-label="<?= __('Tutup') ?>"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div id="scanner-viewport" role="status" aria-live="polite"></div>
            <p class="scanner-hint"><?= __('Arahkan kamera ke barcode atau QR code untuk memeriksa item audit.') ?></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Audit-specific barcode handler (USB scanner & Camera scanner)
    window.stoHandleBarcodeScan = function (code) {
        code = (code || '').trim();
        if (!code) return;
        if (typeof showToast === 'function') {
            showToast('Mencari ' + code + '…', 'info');
        } else if (typeof sfToast === 'function') {
            sfToast('Mencari ' + code + '…', 'info');
        }

        // 1. Cari dulu pada baris tabel di halaman aktif
        var targetBtn = null;
        var rows = document.querySelectorAll('table.data tbody tr');
        for (var i = 0; i < rows.length; i++) {
            var btn = rows[i].querySelector('.js-audit-open');
            if (btn) {
                var c = (btn.getAttribute('data-code') || '').toLowerCase();
                if (c === code.toLowerCase()) {
                    targetBtn = btn;
                    break;
                }
            }
        }

        if (targetBtn) {
            targetBtn.click();
            if (typeof showToast === 'function') showToast('Item ' + code + ' ditemukan', 'success');
            return;
        }

        // 2. Lookup via /items/lookup bila tidak ada di tabel aktif
        fetch('/items/lookup?code=' + encodeURIComponent(code), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data || !data.found) {
                var msg = data && data.message ? data.message : 'Item ' + code + ' tidak ditemukan.';
                if (typeof showToast === 'function') showToast(msg, 'warning');
                else alert(msg);
                return;
            }
            var it = data.item;
            var m = document.getElementById('audit-modal');
            if (!m) return;
            var form = m.querySelector('form');
            form.setAttribute('action', '/audit/' + it.id + '/check');
            var set = function (sel, val, isText) {
                var el = m.querySelector(sel); if (!el) return;
                if (isText) el.textContent = val; else el.value = val;
            };
            set('#audit-modal-code', it.code, true);
            set('#audit-modal-name', it.name, true);
            set('#audit-modal-group', it.group, true);
            set('#audit-modal-expected', it.expected_qty !== null ? it.expected_qty : '—', true);
            set('#audit-modal-counted', it.counted_qty !== null ? it.counted_qty : '—', true);
            var ai = m.querySelector('#audit-modal-qty');
            if (ai) ai.value = it.counted_qty !== null ? it.counted_qty : '';
            var note = m.querySelector('#audit-modal-note'); if (note) note.value = '';

            var exp = it.expected_qty !== null ? parseInt(it.expected_qty, 10) : NaN;
            var q = it.counted_qty !== null ? parseInt(it.counted_qty, 10) : NaN;
            var out = m.querySelector('#audit-modal-delta');
            if (out) {
                if (isNaN(exp) || isNaN(q)) {
                    out.textContent = '—';
                    out.className = 'sf-delta-chip';
                } else {
                    var d = q - exp;
                    out.textContent = (d > 0 ? '+' : '') + d + ' unit (' + q + ' vs sistem ' + exp + ')';
                    out.className = 'sf-delta-chip ' + (d === 0 ? 'is-zero' : (d > 0 ? 'is-pos' : 'is-neg'));
                }
            }
            if (typeof openModal === 'function') openModal('audit-modal');
            else m.classList.add('is-open');
            if (typeof showToast === 'function') showToast('Item ' + it.code + ' dibuka untuk audit', 'success');
        })
        .catch(function () {
            if (typeof showToast === 'function') showToast('Gagal memuat item ' + code, 'danger');
        });
    };

    function auditToast(msg, type) {
        if (typeof sfToast === 'function') sfToast(msg, type || 'info');
        else if (typeof showToast === 'function') showToast(msg, type || 'info');
    }

    function saveAuditDirect(form, btn) {
        var row = form.closest('tr');
        var input = form.querySelector('input[name="audited_qty"]');
        var qty = parseInt(input.value, 10);
        if (isNaN(qty) || qty < 0) { auditToast('Masukkan jumlah valid', 'error'); input.focus(); return; }
        if (btn.disabled) return;
        btn.disabled = true;

        fetch(form.getAttribute('action'), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) throw data;
            auditToast(data.message, data.is_match ? 'success' : 'warning');
            
            var table = row.closest('table');
            if (table.id === 'audit-sample-table') {
                row.style.opacity = '0'; row.style.transform = 'translateX(20px)';
                setTimeout(() => { row.remove(); window.dispatchEvent(new Event('sf:refresh-motion')); }, 300);
                var link = document.querySelector('.tab-pill[href*="tab=sample"] .tab-count');
                if (link) link.textContent = Math.max(0, parseInt(link.textContent, 10) - 1);
            } else {
                var badge = row.querySelector('td[data-label="Status audit"] .badge') || row.querySelector('td[data-label="Status"] .badge');
                if (badge) {
                    badge.className = 'badge ' + (data.is_match ? 'badge-success' : 'badge-danger');
                    badge.textContent = data.is_match ? 'Sesuai' : 'Selisih';
                }
                form.parentNode.innerHTML = '<a class="btn btn-outline btn-xs" href="<?= url("items") ?>/' + data.item_id + '"><?= icon("eye") ?> Detail</a>';
            }
        })
        .catch(err => { btn.disabled = false; auditToast(err.message || 'Gagal menyimpan', 'error'); });
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-audit-action');
        if (btn) { e.preventDefault(); saveAuditDirect(btn.closest('form'), btn); }
    });

    // Cegah reload saat tekan Enter di input qty
    document.addEventListener('submit', function(e) {
        var form = e.target.closest('.form-audit-action');
        if (form) {
            e.preventDefault();
            var btn = form.querySelector('.btn-audit-action');
            saveAuditDirect(form, btn);
        }
    });

    // ===== AJAX Tab Switching =====
    var tabContent = document.getElementById('audit-tab-content');
    var tabPills = document.querySelectorAll('.tab-pill[data-tab-id]');
    var basePath = document.body.getAttribute('data-base-url') || '';
    
    function buildUrl(path) {
        return basePath + '/' + path.replace(/^\//, '');
    }

    // Keep the user's viewport anchored to the table when Audit tabs or
    // coverage filters replace only a partial via AJAX.
    function auditScrollY() {
        return window.scrollY || window.pageYOffset || 0;
    }
    function restoreAuditScroll(y) {
        var restore = function() {
            var maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo(0, Math.min(y, maxY));
        };
        if (window.requestAnimationFrame) window.requestAnimationFrame(restore);
        else restore();
    }
    
    function switchTab(tabId, pushUrl) {
        var previousScrollY = auditScrollY();
        // Update active states
        tabPills.forEach(function(pill) {
            var isActive = pill.getAttribute('data-tab-id') === tabId;
            pill.classList.toggle('is-active', isActive);
            pill.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        
        // Build query string preserving current params
        var params = new URLSearchParams(window.location.search);
        params.set('tab', tabId);
        params.delete('page');
        var queryString = params.toString();
        var fetchUrl = buildUrl('audit/partial/' + tabId) + '?' + queryString;
        
        if (pushUrl !== false) {
            var newUrl = buildUrl('audit') + '?' + queryString;
            history.pushState({tab: tabId, ajax: true}, '', newUrl);
        }
        
        // Fetch partial content
        if (tabContent) {
            tabContent.style.opacity = '0.5';
            fetch(fetchUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function(res) { return res.text(); })
            .then(function(html) {
                tabContent.innerHTML = html;
                tabContent.style.opacity = '1';
                restoreAuditScroll(previousScrollY);
                // Re-bind audit actions in new content
                window.dispatchEvent(new Event('sf:refresh-motion'));
            })
            .catch(function() {
                tabContent.style.opacity = '1';
                auditToast('Gagal memuat tab', 'error');
            });
        }
    }
    
    tabPills.forEach(function(pill) {
        pill.addEventListener('click', function(e) {
            e.preventDefault();
            var tabId = pill.getAttribute('data-tab-id');
            switchTab(tabId, true);
        });
    });
    
    // Handle back/forward
    window.addEventListener('popstate', function(e) {
        var params = new URLSearchParams(window.location.search);
        var tabId = params.get('tab') || 'sample';
        switchTab(tabId, false);
    });
    
    // ===== AJAX Coverage Table =====
    var covForm = document.getElementById('cov-filter-form');
    var covWrapper = document.querySelector('[data-cov-wrapper]');
    
    function refreshCoverage() {
        if (!covWrapper) return;
        var previousScrollY = auditScrollY();
        var params = new URLSearchParams(window.location.search);
        var fetchUrl = buildUrl('audit/coverage-partial') + '?' + params.toString();
        
        covWrapper.style.opacity = '0.5';
        
        fetch(fetchUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function(res) { return res.text(); })
        .then(function(html) {
            covWrapper.innerHTML = html;
            covWrapper.style.opacity = '1';
            restoreAuditScroll(previousScrollY);
            bindCoveragePagination();
        })
        .catch(function() {
            covWrapper.style.opacity = '1';
            auditToast('Gagal memuat cakupan', 'error');
        });
    }
    
    function bindCoveragePagination() {
        if (!covWrapper) return;
        var covPagination = covWrapper.querySelectorAll('.pagination a');
        covPagination.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                var href = link.getAttribute('href');
                var url2 = new URL(href, window.location.origin);
                var params = new URLSearchParams(window.location.search);
                url2.searchParams.forEach(function(val, key) {
                    params.set(key, val);
                });
                var newUrl = buildUrl('audit') + '?' + params.toString();
                history.pushState({cov: true}, '', newUrl);
                refreshCoverage();
            });
        });
    }
    
    // Coverage search/filter form
    if (covForm) {
        covForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(covForm);
            var params = new URLSearchParams(window.location.search);
            params.set('cov_q', formData.get('cov_q') || '');
            params.set('cov_f', formData.get('cov_f') || 'all');
            params.delete('cov_page');
            var newUrl = buildUrl('audit') + '?' + params.toString();
            history.pushState({cov: true}, '', newUrl);
            refreshCoverage();
        });
        
        // Auto-submit on filter change
        var covSelect = covForm.querySelector('select[name="cov_f"]');
        if (covSelect) {
            covSelect.addEventListener('change', function() {
                covForm.dispatchEvent(new Event('submit'));
            });
        }
        
        // Debounced search
        var covSearch = covForm.querySelector('input[name="cov_q"]');
        if (covSearch) {
            var covTimer = null;
            covSearch.addEventListener('input', function() {
                clearTimeout(covTimer);
                covTimer = setTimeout(function() {
                    covForm.dispatchEvent(new Event('submit'));
                }, 400);
            });
        }
    }
    
    bindCoveragePagination();
});
</script>

<?php
$cfLabels = [
    'code' => __('Kode'), 'name' => __('Nama Item'), 'group' => __('Group'), 'location' => __('Lokasi'),
    'expected' => __('Stok Sistem'), 'counted' => __('Hitung'), 'audit' => __('Status Audit'), 'status' => __('Status')
];
$cfDisplay = [
    'unaudited' => 'Belum audit', 'audited' => 'Sudah audit', 'sample' => 'Sampel', 'recheck' => 'Cek ulang',
    'draft' => 'Draft', 'pending_verify' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'
];
$cfForm = 'audit-filter';
$cfDistinct = url('items/distinct');
require __DIR__ . '/../partials/colfilter.php';
?>


