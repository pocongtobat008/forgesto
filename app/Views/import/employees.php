<?php
/** @var array $out */
$rows = $out['rows'] ?? [];
$errors = $out['errors'] ?? [];
$ok = (int) ($out['created'] ?? 0) + (int) ($out['updated'] ?? 0);
$bad = (int) ($out['failed'] ?? 0);
?>
<div class="page-head">
    <div>
        <h1>Hasil Import Karyawan</h1>
        <p>Master data karyawan + akun login. Baris dengan ID sama = group tambahan.</p>
    </div>
    <div class="spacer"></div>
    <a class="btn" href="<?= url('import') ?>"><?= icon('back') ?> Kembali</a>
</div>

<div class="grid">
    <div class="card">
        <div><?= (int) ($out['created'] ?? 0) ?></div>
        <div class="faint">Baru</div>
    </div>
    <div class="card">
        <div><?= (int) ($out['updated'] ?? 0) ?></div>
        <div class="faint">Diperbarui</div>
    </div>
    <div class="card">
        <div><?= $bad ?></div>
        <div class="faint">Gagal</div>
    </div>
</div>

<?php if ($bad === 0): ?>
    <div class="alert alert-success">
        <?= icon('check') ?> Semua baris berhasil disimpan. Akun login aktif dengan password dari kolom <code>password</code> (default <code>Stockforge#2026</code> bila kosong).
    </div>
<?php endif; ?>

<?php if (! empty($errors)): ?>
    <div class="card">
        <h3>Kesalahan (<?= count($errors) ?>)</h3>
        <ul>
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars((string) $e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (! empty($rows)): ?>
    <div class="card">
        <table class="table"><caption class="sr-only">Pratinjau data karyawan</caption>
            <thead>
                <tr>
                    <th>#</th>
                    <th>ID Karyawan</th>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Group</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <?php $st = $r['status'] ?? ($r['result'] ?? ''); ?>
                    <tr>
                        <td class="faint"><?= (int) ($r['line'] ?? $i + 2) ?></td>
                        <td><code><?= htmlspecialchars((string) ($r['employee_id'] ?? '')) ?></code></td>
                        <td><?= htmlspecialchars((string) ($r['name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string) ($r['role'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string) ($r['group_code'] ?? '')) ?></td>
                        <td>
                            <?php if ($st === 'created'): ?>
                                <span class="badge">baru</span>
                            <?php elseif ($st === 'updated'): ?>
                                <span class="badge">update</span>
                            <?php elseif ($st === 'failed' || $st === 'skipped'): ?>
                                <span class="badge"><?= htmlspecialchars((string) ($r['message'] ?? 'gagal')) ?></span>
                            <?php else: ?>
                                <span class="faint"><?= htmlspecialchars((string) $st) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
