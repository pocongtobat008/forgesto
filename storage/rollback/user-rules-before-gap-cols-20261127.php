<?php
/**
 * View: Rules Akses per Peran (Role-Based Access Control)
 * Maintenance eksklusif oleh Power Admin.
 *
 * @var string $selectedRole
 * @var array  $rules
 * @var array  $systemMenus
 * @var array  $countsMap
 * @var array  $roles
 */

$selectedRole = (string) ($selectedRole ?? 'observer');

$mainRoles = [
    'observer' => [
        'name'      => 'Observer',
        'sub'       => 'Petugas Lapangan',
        'desc'      => 'Input hitung fisik, scan barcode, & memo STO',
        'icon'      => 'user-check',
        'color'     => '#10b981',
        'badge_cls' => 'badge-success',
    ],
    'audit' => [
        'name'      => 'Auditor',
        'sub'       => 'Pemeriksa Fisik',
        'desc'      => 'Sampling fisik min 10% & verifikasi audit',
        'icon'      => 'clipboard-check',
        'color'     => '#3b82f6',
        'badge_cls' => 'badge-info',
    ],
    'adminsto' => [
        'name'      => 'Admin STO',
        'sub'       => 'Koordinator STO',
        'desc'      => 'Kontrol data STO, approval & posting semua group',
        'icon'      => 'sliders',
        'color'     => '#f59e0b',
        'badge_cls' => 'badge-brand',
    ],
    'poweradmin' => [
        'name'      => 'Power Admin',
        'sub'       => 'Super Administrator',
        'desc'      => 'Hak akses penuh sistem & pengelola aturan role',
        'icon'      => 'shield',
        'color'     => '#ef4444',
        'badge_cls' => 'badge-danger',
    ],
];

$activeMeta = $mainRoles[$selectedRole] ?? $mainRoles['observer'];
$activeCount = (int) ($countsMap[$selectedRole] ?? 0);
?>

<?= page_hero() ?>
<div class="page-head has-hero">
    <div>
        <div class="breadcrumbs">
            <a href="<?= url('dashboard') ?>"><?= __('nav.dashboard') ?></a> &rsaquo;
            <a href="<?= url('users') ?>"><?= __('User & Role') ?></a> &rsaquo;
            <span><?= __('Rules Hak Akses Role') ?></span>
        </div>
        <h1>
            <span><?= icon('shield') ?></span>
            <?= __('Rules Hak Akses per Peran (Role)') ?>
        </h1>
        <p>
            <?= __('Konfigurasi hak akses menu, tombol tindakan, dan batasan kolom tabel dikelola berdasarkan peran. Aturan ini otomatis berlaku untuk <strong>SEMUA</strong> pengguna yang bertugas di peran tersebut.') ?>
            <span class="badge badge-danger"><?= icon('lock') ?> <?= __('Power Admin Control') ?></span>
        </p>
    </div>
    <div class="spacer"></div>
    <div class="btn-group">
        <a href="<?= url('users') ?>" class="btn btn-outline"><?= icon('users') ?> <?= __('Daftar User (:total)', ['total' => array_sum($countsMap)]) ?></a>
        <button type="button" class="btn btn-outline" id="btn-open-custom-modal"><?= icon('plus') ?> <?= __('Tambah Menu Khusus') ?></button>
    </div>
</div>

<!-- SECTION 1: 4 ROLE SELECTION CARDS (UTAMA) -->
<div>
    <div class="ur-roles-head">
        <label class="ur-roles-title">
            <?= icon('users') ?> <?= __('Pilih Peran (Role) yang Ingin Dikelola:') ?>
        </label>
        <span class="ur-roles-hint">
            Klik salah satu kartu peran untuk mengonfigurasi aturannya
        </span>
    </div>

    <!-- 4 Role Cards Grid -->
    <div class="ur-roles-grid">
        <?php foreach ($mainRoles as $rKey => $rMeta): ?>
            <?php 
                $isActive = ($selectedRole === $rKey);
                $uCount = (int) ($countsMap[$rKey] ?? 0);
            ?>
            <a href="<?= url('user-rules?role=' . $rKey) ?>" 
               class="ur-role-card <?= $isActive ? 'is-active' : '' ?>"
              >
                
                <div>
                    <div>
                        <div>
                            <?= icon($rMeta['icon']) ?>
                        </div>
                        <div>
                            <div>
                                <?= e($rMeta['name']) ?>
                            </div>
                            <div>
                                <?= e($rMeta['sub']) ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($isActive): ?>
                        <span class="badge badge-brand">
                            Aktif
                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <?= e($rMeta['desc']) ?>
                </div>

                <div>
                    <span class="badge <?= $rMeta['badge_cls'] ?>">
                        <?= icon('users') ?> <?= $uCount ?> Pengguna
                    </span>
                    <span>
                        <?= $isActive ? 'Sedang Dikelola &rarr;' : 'Pilih &rarr;' ?>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Active Role Information & Quick Presets Banner -->
    <div class="card ur-active-role">
        <div class="card-body">
            <div class="ur-active-inner">
                <div class="ur-active-id">
                    <div class="ur-active-ico">
                        <?= icon('shield-check') ?>
                    </div>
                    <div class="ur-active-copy">
                        <div class="ur-active-title">
                            <span class="ur-active-eyebrow">Sedang Mengatur Peran:</span>
                            <strong><?= e($activeMeta['name']) ?> (<?= e($activeMeta['sub']) ?>)</strong>
                            <span class="badge <?= $activeMeta['badge_cls'] ?>"><?= $activeCount ?> Pengguna Terdaftar</span>
                        </div>
                        <div class="ur-active-desc">
                            Aturan menu, tombol aksi, dan kolom di bawah ini berlaku untuk <strong>SEMUA</strong> petugas yang bertugas sebagai <strong><?= e($activeMeta['name']) ?></strong>. Petugas baru otomatis mewarisi konfigurasi ini tanpa perlu pengaturan per-orang.
                        </div>
                    </div>
                </div>

                <!-- Quick Presets -->
                <div class="flex items-center gap ur-active-actions">
                <button type="button" class="btn btn-outline btn-sm" id="btn-preset-all" title="<?= __('Beri semua centang hak akses untuk role ini') ?>">
                    <?= icon('check') ?> <?= __('Buka Semua') ?>
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="btn-preset-readonly" title="<?= __('Hanya izin melihat menu, matikan tombol aksi') ?>">
                    <?= icon('eye') ?> <?= __('Read-Only') ?>
                </button>
                <form method="post" action="<?= url('user-rules/reset') ?>" data-confirm="<?= e(__('Reset semua rules role :role kembali ke standar sistem?', ['role' => $activeMeta['name']])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" value="<?= e($selectedRole) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm" title="<?= __('Kembalikan ke aturan bawaan sistem') ?>">
                        <?= icon('refresh') ?> <?= __('Reset Default') ?>
                    </button>
                </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2: STATS / SUMMARY COUNTERS -->
<?php
$totalMenus = count($rules);
$viewCount = 0;
$actionCount = 0;
$postCount = 0;
$hiddenColsCount = 0;
foreach ($rules as $r) {
    if (! empty($r['can_view'])) $viewCount++;
    if (! empty($r['can_add']) || ! empty($r['can_edit']) || ! empty($r['can_delete'])) $actionCount++;
    if (! empty($r['can_post']) || ! empty($r['can_pic_post'])) $postCount++;
    $hiddenColsCount += count($r['hidden_columns'] ?? []);
}
?>
<div class="grid grid-4 grid-tablet-4 ur-stats">
    <div class="card ur-stat">
        <div class="card-body">
            <div class="ur-stat-ico">
                <?= icon('eye') ?>
            </div>
            <div class="ur-stat-text">
                <div class="ur-stat-value mono tabular"><?= $viewCount ?> <span>/ <?= $totalMenus ?></span></div>
                <div class="ur-stat-label"><?= __('Menu Diizinkan') ?></div>
            </div>
        </div>
    </div>

    <div class="card ur-stat">
        <div class="card-body">
            <div class="ur-stat-ico">
                <?= icon('plus') ?>
            </div>
            <div class="ur-stat-text">
                <div class="ur-stat-value mono tabular"><?= $actionCount ?> <span><?= __('Menu') ?></span></div>
                <div class="ur-stat-label"><?= __('Hak Tambah / Edit / Hapus') ?></div>
            </div>
        </div>
    </div>

    <div class="card ur-stat">
        <div class="card-body">
            <div class="ur-stat-ico">
                <?= icon('send') ?>
            </div>
            <div class="ur-stat-text">
                <div class="ur-stat-value mono tabular"><?= $postCount ?> <span><?= __('Menu') ?></span></div>
                <div class="ur-stat-label"><?= __('Hak Posting &amp; PIC') ?></div>
            </div>
        </div>
    </div>

    <div class="card ur-stat">
        <div class="card-body">
            <div class="ur-stat-ico">
                <?= icon('eye-off') ?>
            </div>
            <div class="ur-stat-text">
                <div class="ur-stat-value mono tabular"><?= $hiddenColsCount ?> <span><?= __('Kolom') ?></span></div>
                <div class="ur-stat-label"><?= __('Kolom Tabel Dibatasi') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 3: FORM ATURAN MENU & TABEL -->
<form method="post" action="<?= url('user-rules/save') ?>" id="form-user-rules">
    <?= csrf_field() ?>
    <input type="hidden" name="role" value="<?= e($selectedRole) ?>">

    <div class="card">
        <!-- Toolbar & Filter Tabs -->
        <div class="card-header">
            <div class="flex items-center gap">
                <span class="sf-pill is-active" data-group-filter="all"><?= __('Semua Menu') ?> (<?= $totalMenus ?>)</span>
                <span class="sf-pill" data-group-filter="operasional"><?= __('Operasional') ?></span>
                <span class="sf-pill" data-group-filter="master"><?= __('Data Master') ?></span>
                <span class="sf-pill" data-group-filter="lainnya"><?= __('Lainnya') ?></span>
                <span class="sf-pill" data-group-filter="custom"><?= __('Menu Khusus') ?></span>
            </div>

            <div>
                <input type="search" id="search-rules-menu" class="sf-rule-input" placeholder="<?= __('Cari menu atau kolom...') ?>">
                <span><?= icon('search') ?></span>
            </div>
        </div>

        <!-- Tabel Matriks Rules -->
        <div class="table-wrap">
            <table class="data" id="table-user-rules"><caption class="sr-only">Matriks hak akses per peran</caption>
                <thead>
                    <tr>
                        <th><?= __('Menu / Halaman') ?></th>
                        <th class="t-center" title="<?= __('Tampilkan menu di sidebar dan izinkan akses buka halaman') ?>"><?= __('Lihat Menu') ?></th>
                        <th class="t-center" title="<?= __('Izinkan tombol tambah data baru') ?>"><?= __('Tambah') ?></th>
                        <th class="t-center" title="<?= __('Izinkan tombol edit/ubah data') ?>"><?= __('Edit') ?></th>
                        <th class="t-center" title="<?= __('Izinkan tombol hapus data') ?>"><?= __('Hapus') ?></th>
                        <th class="t-center" title="<?= __('Izinkan tombol posting data') ?>"><?= __('Posting') ?></th>
                        <th class="t-center" title="<?= __('Otoritas khusus PIC posting observer') ?>"><?= __('PIC Posting') ?></th>
                        <th title="<?= __('Batasi kolom tabel yang tidak boleh dilihat oleh role ini') ?>"><?= __('Batasan Kolom Tabel') ?></th>
                        <th class="t-right"><?= __('Tipe') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rules as $mKey => $r): ?>
                        <?php
                        $isCustom = ! empty($r['is_custom']);
                        $grp = $r['group'] ?? 'operasional';
                        $availCols = $r['available_cols'] ?? [];
                        $hiddenCols = $r['hidden_columns'] ?? [];
                        ?>
                        <tr class="rule-row" data-group="<?= e($grp) ?>" data-key="<?= e($mKey) ?>" data-name="<?= e(strtolower($r['menu_name'])) ?>">
                            <!-- Nama Menu & Icon -->
                            <td>
                                <div>
                                    <div>
                                        <?= icon($r['icon'] ?: 'sliders') ?>
                                    </div>
                                    <div>
                                        <strong><?= e($r['menu_name']) ?></strong>
                                        <div class="mono">/<?= e($mKey) ?></div>
                                    </div>
                                </div>
                                <input type="hidden" name="rules[<?= e($mKey) ?>][menu_name]" value="<?= e($r['menu_name']) ?>">
                                <input type="hidden" name="rules[<?= e($mKey) ?>][is_custom]" value="<?= $isCustom ? '1' : '0' ?>">
                            </td>

                            <!-- 1. LIHAT MENU -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= e(__('Izin lihat menu /:k', ['k' => $mKey])) ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_view]" value="1" class="chk-action chk-view" aria-label="<?= e(__('Lihat menu') . ' ' . $mKey) ?>" <?= ! empty($r['can_view']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 2. TAMBAH -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= __('Tombol Tambah') ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_add]" value="1" class="chk-action chk-add" aria-label="<?= e(__('Tambah') . ' ' . $mKey) ?>" <?= ! empty($r['can_add']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 3. EDIT -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= __('Tombol Edit') ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_edit]" value="1" class="chk-action chk-edit" aria-label="<?= e(__('Edit') . ' ' . $mKey) ?>" <?= ! empty($r['can_edit']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 4. HAPUS -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= __('Tombol Hapus') ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_delete]" value="1" class="chk-action chk-delete" aria-label="<?= e(__('Hapus') . ' ' . $mKey) ?>" <?= ! empty($r['can_delete']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 5. POSTING -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= __('Tombol Posting') ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_post]" value="1" class="chk-action chk-post" aria-label="<?= e(__('Posting') . ' ' . $mKey) ?>" <?= ! empty($r['can_post']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 6. PIC POSTING -->
                            <td class="t-center">
                                <label class="sf-switch" title="<?= __('Otoritas PIC Posting') ?>">
                                    <input type="checkbox" name="rules[<?= e($mKey) ?>][can_pic_post]" value="1" class="chk-action chk-pic-post" aria-label="<?= e(__('Posting PIC') . ' ' . $mKey) ?>" <?= ! empty($r['can_pic_post']) ? 'checked' : '' ?>>
                                    <span class="sf-slider"></span>
                                </label>
                            </td>

                            <!-- 7. BATASAN KOLOM TABEL -->
                            <td>
                                <?php if ($availCols !== []): ?>
                                    <div class="col-restriction-box">
                                        <?php foreach ($availCols as $colKey => $colLabel): ?>
                                            <?php $isColHidden = in_array($colKey, $hiddenCols, true); ?>
                                            <label class="col-pill-toggle <?= $isColHidden ? 'is-hidden-pill' : 'is-shown-pill' ?>" title="<?= $isColHidden ? __('Kolom ini DISEMBUYIKAN dari role ini') : __('Kolom ini DITAMPILKAN ke role ini') ?>">
                                                <input type="checkbox" name="rules[<?= e($mKey) ?>][hidden_columns][]" value="<?= e($colKey) ?>" class="col-hidden-input" <?= $isColHidden ? 'checked' : '' ?>>
                                                <span class="col-pill-icon"><?= $isColHidden ? icon('eye-off') : icon('eye') ?></span>
                                                <span class="col-pill-name"><?= e($colLabel) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span>- <?= __('Tidak ada batasan tabel') ?> -</span>
                                <?php endif; ?>
                            </td>

                            <!-- 8. TIPE / AKSI KHUSUS -->
                            <td class="t-right">
                                <?php if ($isCustom): ?>
                                    <div class="flex items-center gap">
                                        <span class="badge badge-warning"><?= __('Khusus') ?></span>
                                        <button type="button" class="btn btn-ghost btn-xs btn-del-custom" data-key="<?= e($mKey) ?>" title="<?= __('Hapus Menu Khusus') ?>">
                                            <?= icon('trash') ?>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="badge badge-outline"><?= __('Sistem') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Sticky Bottom Bar -->
        <div class="card-footer">
            <div class="flex items-center gap">
                <span>
                    <span><?= icon('shield-check') ?></span>
                    <span><?= __('Aturan ini akan diterapkan langsung untuk') ?> <strong><?= __('SEMUA') ?></strong> <?= __('pengguna ber-role') ?> <strong><?= e($activeMeta['name']) ?></strong> (<?= $activeCount ?> <?= __('user') ?>).</span>
                </span>
            </div>

            <div class="flex items-center gap">
                <a href="<?= url('user-rules?role=' . $selectedRole) ?>" class="btn btn-ghost"><?= __('Batal / Muat Ulang') ?></a>
                <button type="submit" class="btn btn-primary">
                    <?= icon('shield-check') ?> <?= __('Simpan Rule Role :role', ['role' => $activeMeta['name']]) ?>
                </button>
            </div>
        </div>
    </div>
</form>

<!-- MODAL TAMBAH MENU KHUSUS -->
<div class="sf-modal-backdrop" id="modal-custom-menu" role="dialog" aria-modal="true">
    <div class="sf-modal">
        <div class="sf-modal-head">
            <div>
                <div>
                    <?= icon('plus') ?>
                </div>
                <h3><?= __('Tambah Menu Khusus untuk Role :role', ['role' => $activeMeta['name']]) ?></h3>
            </div>
            <button type="button" class="sf-modal-x" id="btn-close-custom-modal" aria-label="<?= __('Tutup') ?>">&times;</button>
        </div>
        <form method="post" action="<?= url('user-rules/custom/add') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= e($selectedRole) ?>">
            <div class="sf-modal-body">
                <p>
                    <?= __('Tambahkan menu khusus atau jalur rute baru untuk role <strong>:role</strong>.', ['role' => $activeMeta['name']]) ?>
                </p>

                <div class="form-group">
                    <label for="custom_name">
                        <?= __('Nama Menu Khusus:') ?>
                    </label>
                    <input type="text" id="custom_name" name="custom_name" class="sf-rule-input" placeholder="<?= __('Contoh: Laporan Penyesuaian STO') ?>" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="custom_key">
                        <?= __('Key / Slug Rute Menu:') ?>
                    </label>
                    <input type="text" id="custom_key" name="custom_key" class="sf-rule-input mono" placeholder="<?= __('Contoh: laporan-khusus') ?>" required autocomplete="off">
                    <span class="hint"><?= __('Gunakan huruf kecil, angka, garis hubung (-).') ?></span>
                </div>

                <div>
                    <label>
                        <?= __('Izin Akses Default Menu Khusus:') ?>
                    </label>
                    <div class="custom-perm-grid">
                        <!-- 1. LIHAT MENU -->
                        <div class="custom-perm-tile" data-chk="chk_custom_view">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('eye') ?></span>
                                <span><?= __('Lihat Menu') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_view" name="can_view" value="1" checked class="custom-perm-chk" aria-label="<?= e(__('Lihat Menu')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>

                        <!-- 2. TAMBAH DATA -->
                        <div class="custom-perm-tile" data-chk="chk_custom_add">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('plus') ?></span>
                                <span><?= __('Tambah Data') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_add" name="can_add" value="1" class="custom-perm-chk" aria-label="<?= e(__('Tambah Data')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>

                        <!-- 3. EDIT DATA -->
                        <div class="custom-perm-tile" data-chk="chk_custom_edit">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('edit') ?></span>
                                <span><?= __('Edit Data') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_edit" name="can_edit" value="1" class="custom-perm-chk" aria-label="<?= e(__('Edit Data')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>

                        <!-- 4. HAPUS DATA -->
                        <div class="custom-perm-tile" data-chk="chk_custom_del">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('trash') ?></span>
                                <span><?= __('Hapus Data') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_del" name="can_delete" value="1" class="custom-perm-chk" aria-label="<?= e(__('Hapus Data')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>

                        <!-- 5. POSTING DATA -->
                        <div class="custom-perm-tile" data-chk="chk_custom_post">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('upload') ?></span>
                                <span><?= __('Posting Data') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_post" name="can_post" value="1" class="custom-perm-chk" aria-label="<?= e(__('Posting')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>

                        <!-- 6. PIC POSTING -->
                        <div class="custom-perm-tile" data-chk="chk_custom_pic">
                            <div class="perm-tile-label">
                                <span class="perm-tile-icon"><?= icon('shield-check') ?></span>
                                <span><?= __('PIC Posting') ?></span>
                            </div>
                            <label class="sf-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" id="chk_custom_pic" name="can_pic_post" value="1" class="custom-perm-chk" aria-label="<?= e(__('Posting PIC')) ?>">
                                <span class="sf-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="sf-modal-foot">
                <button type="button" class="btn btn-outline" id="btn-cancel-custom-modal"><?= __('Batal') ?></button>
                <button type="submit" class="btn btn-primary">
                    <?= icon('plus') ?> <?= __('Simpan Menu Khusus') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- FORM HAPUS CUSTOM MENU (Hidden) -->
<form method="post" action="<?= url('user-rules/custom/delete') ?>" id="form-delete-custom">
    <?= csrf_field() ?>
    <input type="hidden" name="role" value="<?= e($selectedRole) ?>">
    <input type="hidden" name="menu_key" id="delete-custom-menu-key" value="">
</form>

<style>
/* Spacing parity with other menus: container padding 16px/18px, gap 12px */
main.content .ur-roles-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px}
main.content .ur-roles-title{display:flex;align-items:center;gap:6px;margin:0;font-size:12px;line-height:16px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#64748b}
main.content .ur-roles-title svg{width:14px;height:14px}
main.content .ur-roles-hint{font-size:12px;line-height:16px;color:#64748b}
main.content .ur-active-role{margin-top:12px!important}
main.content .ur-stats{margin-bottom:0!important}
main.content .ur-stats .card{margin:0!important}
main.content .ur-stats .card+.card{margin:0!important}
main.content .col-restriction-box{display:flex;flex-wrap:wrap;gap:3px;align-items:flex-start;max-height:98px;overflow-y:auto;overflow-x:hidden;padding-right:4px;scrollbar-width:thin}
main.content .col-pill-toggle{display:inline-flex;align-items:center;gap:3px;max-width:100%;padding:1px 6px;border-radius:999px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:10px;line-height:14px;cursor:pointer;user-select:none;white-space:nowrap}
main.content .col-pill-toggle .col-pill-name{overflow:hidden;text-overflow:ellipsis}
main.content .col-pill-toggle.is-shown-pill{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
main.content .col-pill-toggle.is-hidden-pill{background:#fef2f2;border-color:#fecaca;color:#b91c1c;text-decoration:line-through}
main.content .col-pill-icon{display:inline-flex;align-items:center;flex:0 0 auto}
main.content .col-pill-icon svg{width:11px;height:11px}
main.content #form-user-rules>.card{margin-top:12px!important}
main.content .col-hidden-input{display:none;position:absolute;opacity:0;pointer-events:none}
main.content .ur-role-card{padding:18px 20px!important}
main.content .ur-role-card>div:first-child>div:first-child>div:last-child{gap:4px!important}
@media(max-width:560px){
  main.content .page-head{flex-wrap:wrap!important}
  main.content .page-head .btn-group{flex:1 1 100%!important;width:100%!important;margin-left:0!important;flex-wrap:wrap!important}
  main.content .page-head .btn-group .btn{flex:1 1 100%!important;min-width:0!important;justify-content:center!important}
}
main.content .ur-active-role .card-body{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:18px 20px!important}
main.content .ur-active-inner{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;width:100%}
main.content .ur-active-id{display:flex;align-items:flex-start;gap:12px;flex:1 1 320px;min-width:0}
main.content .ur-active-ico{display:flex;align-items:center;justify-content:center;width:40px;height:40px;flex:0 0 40px;border-radius:10px;background:#eff6ff;color:#2563eb}
main.content .ur-active-ico svg{width:20px;height:20px}
main.content .ur-active-copy{min-width:0}
main.content .ur-active-title{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin:0 0 8px}
main.content .ur-active-eyebrow{font-size:12px;line-height:16px;font-weight:700;letter-spacing:.03em;text-transform:uppercase;color:#64748b}
main.content .ur-active-title strong{font-size:14px;line-height:20px;font-weight:700;color:#0f172a}
main.content .ur-active-desc{font-size:12.5px;line-height:20px;color:#64748b}
main.content .ur-active-actions{flex:0 0 auto;flex-wrap:wrap;gap:8px}
main.content .ur-stats{margin-top:12px}
main.content .ur-stat .card-body{display:flex;align-items:center;gap:12px;padding:18px 20px!important}
main.content .ur-stat-ico{display:flex;align-items:center;justify-content:center;width:40px;height:40px;flex:0 0 40px;border-radius:10px;background:#eff6ff;color:#2563eb}
main.content .ur-stat-ico svg{width:20px;height:20px}
main.content .ur-stat-text{display:flex;flex-direction:column;gap:4px;min-width:0}
main.content .ur-stat-value{font-size:20px;line-height:26px;font-weight:700;color:#0f172a}
main.content .ur-stat-value span{font-size:12px;line-height:18px;font-weight:600;color:#64748b}
main.content .ur-stat-label{font-size:12px;line-height:18px;color:#64748b}
@media(max-width:900px){main.content .ur-active-actions{flex:1 1 100%}}
/* Styling Tambahan User Rules */
.sf-rule-input {
    width: 100%;
    padding: .5rem .75rem;
    border: 1px solid var(--border, #cbd5e1);
    background: var(--surface, #ffffff);
    border-radius: var(--radius-sm, 8px);
    color: var(--text, #0f172a);
    font: inherit;
    box-sizing: border-box;
    transition: all .15s ease;
}
.sf-rule-input:focus {
    outline: none;
    border-color: var(--brand, #f0b429);
    box-shadow: 0 0 0 2px rgba(37,99,235,.16);
}

.ur-role-card:hover {
    border-color: var(--cc-face, #f4eddb) ;
    transform: none;
}
.ur-role-card.is-active {
    border-color: var(--cc-face, #f4eddb) ;
}

.col-pill-toggle {
    transition: all .15s ease;
}
.col-pill-toggle.is-shown-pill {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border-color: rgba(16, 185, 129, 0.3) ;
}
.col-pill-toggle.is-shown-pill:hover {
    background: rgba(16, 185, 129, 0.2);
}
.col-pill-toggle.is-hidden-pill {
    background: rgba(239, 68, 68, 0.1);
    color: #dc2626;
    border-color: rgba(239, 68, 68, 0.3) ;
    text-decoration: line-through;
}
.col-pill-toggle.is-hidden-pill:hover {
    background: rgba(239, 68, 68, 0.2);
}

.custom-perm-tile {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    padding: .65rem .85rem;
    border-radius: 8px;
    background: var(--surface, #ffffff);
    border: 1.5px solid var(--border, #e2e8f0);
    cursor: pointer;
    user-select: none;
    transition: all .15s ease;
}
.custom-perm-tile:hover {
    border-color: var(--cc-face, #f4eddb);
}
.custom-perm-tile.is-active {
    border-color: var(--cc-face, #f4eddb);
    background: rgba(240, 180, 41, 0.08);
}
.perm-tile-label {
    display: flex;
    align-items: center;
    gap: .5rem;
    font-size: .85rem;
    font-weight: 600;
    color: var(--text, #0f172a);
}
.perm-tile-icon {
    display: flex;
    align-items: center;
}
.perm-tile-icon svg {
    width: 16px;
    height: 16px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Column Restriction Toggle (Interactive Pills)
    document.querySelectorAll('.col-pill-toggle').forEach(function (lbl) {
        var chk = lbl.querySelector('.col-hidden-input');
        if (!chk) return;
        lbl.addEventListener('click', function (e) {
            e.preventDefault();
            chk.checked = !chk.checked;
            if (chk.checked) {
                lbl.classList.remove('is-shown-pill');
                lbl.classList.add('is-hidden-pill');
                lbl.title = 'Kolom ini DISEMBUNYIKAN dari role ini';
                var iconSpan = lbl.querySelector('.col-pill-icon');
                if (iconSpan) iconSpan.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
            } else {
                lbl.classList.remove('is-hidden-pill');
                lbl.classList.add('is-shown-pill');
                lbl.title = 'Kolom ini DITAMPILKAN ke role ini';
                var iconSpan = lbl.querySelector('.col-pill-icon');
                if (iconSpan) iconSpan.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            }
        });
    });

    // 2. Preset Buka Semua
    var btnPresetAll = document.getElementById('btn-preset-all');
    if (btnPresetAll) {
        btnPresetAll.addEventListener('click', function () {
            document.querySelectorAll('.chk-action').forEach(function (chk) {
                chk.checked = true;
            });
            document.querySelectorAll('.col-hidden-input').forEach(function (chk) {
                chk.checked = false;
            });
            document.querySelectorAll('.col-pill-toggle').forEach(function (lbl) {
                lbl.classList.remove('is-hidden-pill');
                lbl.classList.add('is-shown-pill');
                var iconSpan = lbl.querySelector('.col-pill-icon');
                if (iconSpan) iconSpan.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            });
        });
    }

    // 3. Preset Read-Only
    var btnPresetRo = document.getElementById('btn-preset-readonly');
    if (btnPresetRo) {
        btnPresetRo.addEventListener('click', function () {
            document.querySelectorAll('.chk-view').forEach(function (chk) {
                chk.checked = true;
            });
            document.querySelectorAll('.chk-add, .chk-edit, .chk-delete, .chk-post, .chk-pic-post').forEach(function (chk) {
                chk.checked = false;
            });
        });
    }

    // 4. Tab Filter Kategori Menu
    var pills = document.querySelectorAll('.sf-pill[data-group-filter]');
    var rows = document.querySelectorAll('.rule-row');
    pills.forEach(function (p) {
        p.addEventListener('click', function () {
            pills.forEach(function (x) { x.classList.remove('is-active'); });
            p.classList.add('is-active');
            var grp = p.getAttribute('data-group-filter');
            rows.forEach(function (r) {
                if (grp === 'all' || r.getAttribute('data-group') === grp) {
                    r.style.display = '';
                } else {
                    r.style.display = 'none';
                }
            });
        });
    });

    // 5. Live Search Menu Filter
    var searchInput = document.getElementById('search-rules-menu');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var q = this.value.toLowerCase().trim();
            rows.forEach(function (r) {
                var name = r.getAttribute('data-name') || '';
                var key = r.getAttribute('data-key') || '';
                if (q === '' || name.indexOf(q) !== -1 || key.indexOf(q) !== -1) {
                    r.style.display = '';
                } else {
                    r.style.display = 'none';
                }
            });
        });
    }

    // 6. Modal Tambah Menu Khusus
    var modal = document.getElementById('modal-custom-menu');
    var btnOpenModal = document.getElementById('btn-open-custom-modal');
    var btnCloseModal = document.getElementById('btn-close-custom-modal');
    var btnCancelModal = document.getElementById('btn-cancel-custom-modal');

    if (btnOpenModal && modal) {
        btnOpenModal.addEventListener('click', function () {
            modal.style.display = 'flex';
            modal.classList.add('is-open');
            var inp = document.getElementById('custom_name');
            if (inp) inp.focus();
        });
        if (window.location.hash === '#modal-custom' || new URLSearchParams(window.location.search).get('open_modal') === '1') {
            modal.style.display = 'flex';
            modal.classList.add('is-open');
        }
    }
    var closeModalFn = function () {
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('is-open');
        }
    };
    if (btnCloseModal) btnCloseModal.addEventListener('click', closeModalFn);
    if (btnCancelModal) btnCancelModal.addEventListener('click', closeModalFn);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModalFn();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.style.display !== 'none') {
                closeModalFn();
            }
        });
    }

    // Permission Tiles Click Handling in Modal
    document.querySelectorAll('.custom-perm-tile').forEach(function (tile) {
        var chkId = tile.getAttribute('data-chk');
        var chk = document.getElementById(chkId);
        if (!chk) return;
        var sync = function () {
            if (chk.checked) {
                tile.classList.add('is-active');
            } else {
                tile.classList.remove('is-active');
            }
        };
        sync();
        chk.addEventListener('change', sync);
        tile.addEventListener('click', function (e) {
            if (e.target.closest('.sf-switch')) return;
            chk.checked = !chk.checked;
            chk.dispatchEvent(new Event('change'));
        });
    });

    // Auto-generate slug key from name
    var customName = document.getElementById('custom_name');
    var customKey = document.getElementById('custom_key');
    if (customName && customKey) {
        customName.addEventListener('input', function () {
            if (!customKey.dataset.touched) {
                customKey.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            }
        });
        customKey.addEventListener('input', function () {
            this.dataset.touched = 'true';
        });
    }

    // 7. Delete Custom Menu Action
    document.querySelectorAll('.btn-del-custom').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = this.getAttribute('data-key');
            if (!k) return;
            if (confirm('Hapus menu khusus "' + k + '"?')) {
                var delForm = document.getElementById('form-delete-custom');
                var inp = document.getElementById('delete-custom-menu-key');
                if (delForm && inp) {
                    inp.value = k;
                    delForm.submit();
                }
            }
        });
    });
});
</script>
