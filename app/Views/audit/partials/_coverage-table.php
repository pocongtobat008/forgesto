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