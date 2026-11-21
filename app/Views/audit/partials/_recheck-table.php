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