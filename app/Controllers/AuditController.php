<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Audit;
use App\Models\AuditSubmission;
use App\Models\Discrepancy;
use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\Notification;
use App\Models\PostingBatch;

class AuditController extends Controller
{
    use AuditPeriodActions;
    use BookPeriodActions;

    public function index(): string
    {
        $this->authorize('audit_data');

        $itemModel = new Item();
        $filters = $itemModel->normaliseFilters($_GET);
        $page = max(1, Request::int('page', 1));
        $perPage = list_per_page((int) config('app.per_page', 15));
        $minPercent = (int) config('app.audit.min_percent', 10);

        $queue = $itemModel->auditQueue($filters, $page, $perPage);
        $progress = $itemModel->groupProgress($filters);

        // Tiga tab Audit (permintaan plan.md):
        //  1) rekomendasi sampel minimal X% yang belum diaudit,
        //  2) semua item yang sudah diposting observer,
        //  3) item yang diminta Admin STO untuk dicek ulang (recheck).
        $currentPeriod = \App\Models\BookPeriod::current();
        $isReadOnly = $currentPeriod !== null && (($currentPeriod['status'] ?? 'open') === 'closed' || ! empty($currentPeriod['is_archive_view']));

        $tab = in_array(Request::string('tab', 'sample'), ['sample', 'posted', 'recheck'], true)
            ? Request::string('tab', 'sample')
            : 'sample';

        if ($isReadOnly && $currentPeriod !== null) {
            $periodId = (int) $currentPeriod['id'];
            $db = \App\Core\Database::connection();
            $stmtPost = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                             s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                      FROM period_snapshots s
                                      JOIN `groups` g ON g.id = s.group_id
                                      WHERE s.period_id = ? AND s.count_status IN ('posted', 'submitted', 'audited', 'reconciled')
                                      ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtPost->execute([$periodId]);
            $postRows = $stmtPost->fetchAll(\PDO::FETCH_ASSOC);

            $stmtRec = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                            s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                     FROM period_snapshots s
                                     JOIN `groups` g ON g.id = s.group_id
                                     WHERE s.period_id = ? AND s.count_status IN ('posted', 'submitted')
                                     ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtRec->execute([$periodId]);
            $recRows = $stmtRec->fetchAll(\PDO::FETCH_ASSOC);

            $stmtRech = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                             s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                      FROM period_snapshots s
                                      JOIN `groups` g ON g.id = s.group_id
                                      WHERE s.period_id = ? AND (s.audit_status = 'recount' OR s.count_status = 'recount')
                                      ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtRech->execute([$periodId]);
            $rechRows = $stmtRech->fetchAll(\PDO::FETCH_ASSOC);

            $postedAll = ['items' => $postRows, 'total' => count($postRows), 'page' => 1, 'per_page' => 1000, 'last_page' => 1];
            $recommendation = $recRows;
            $recheck = ['items' => $rechRows, 'total' => count($rechRows), 'page' => 1, 'per_page' => 1000, 'last_page' => 1];
            $queue = ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 15, 'last_page' => 1];
        } else {
            $recommendation = $itemModel->auditRecommendation($minPercent);
            $postedAll = $itemModel->postedAll($filters, $page, $perPage);
            $recheck = $itemModel->recheckItems($filters, $page, $perPage);
        }

        // Recommended sample size per group (at least minPercent%).
        $progress = array_map(static function (array $row) use ($minPercent): array {
            $row['needed'] = (int) $row['total'] > 0
                ? max(1, (int) ceil(((int) $row['total']) * $minPercent / 100))
                : 0;

            return $row;
        }, $progress);

        return $this->view('audit/index', [
            'title'         => __('Audit'),
            'queue'         => $queue,
            'progress'      => $progress,
            'filters'       => $filters,
            'groups'        => (new \App\Models\Group())->forActiveUser(),
            'minPercent'    => $minPercent,
            'history'       => $isReadOnly ? ['items' => [], 'total' => 0] : (new Audit())->listDetailed($filters, 1, 8),
            'period'  => $currentPeriod ?? (new \App\Models\AuditPeriod())->active(),
            'periods' => (new \App\Models\AuditPeriod())->query('SELECT id,audit_month,status FROM audit_periods ORDER BY id DESC LIMIT 12'),
            'tab'           => $tab,
            'recommendation'=> $recommendation,
            'postedAll'     => $postedAll,
            'recheck'       => $recheck,
            'inbox'         => $isReadOnly ? [] : (new AuditSubmission())->inboxForAuditor((int) Auth::id()),
            'isReadOnly'    => $isReadOnly,
            'currentPeriod' => $currentPeriod,
            'trail'         => (new ActivityLog())->processTrail($filters, 40),
            'trailGroupId'  => ! empty($filters['group_id']) ? (int) ((array) $filters['group_id'])[0] : null,
        ]);
    }

    public function report(array $params): string
    {
        $this->authorize('audit_data');
        $this->verifyCsrf();
        $this->guardOpenPeriod('/audit');

        $submissionId = (int) ($params['id'] ?? 0);
        $subs = new AuditSubmission();
        $submission = $subs->first('SELECT * FROM audit_submissions WHERE id = ?', [$submissionId]);
        if ($submission === null) {
            $this->notFound('Kiriman audit tidak ditemukan.');
        }
        $this->ensureGroupAccess((int) $submission['group_id']);

        if (! in_array((string) $submission['status'], [AuditSubmission::STATUS_INBOX, AuditSubmission::STATUS_IN_PROGRESS], true)) {
            return $this->redirectWith('/audit', 'info', 'Batch ini sudah dilaporkan sebelumnya.');
        }

        $batchId = (int) $submission['batch_id'];
        $itemModel = new Item();
        $minPercent = (int) config('app.audit.min_percent', 10);
        // Basis perhitungan konsisten dengan rekomendasi: item terposting yang
        // wajib diaudit + item UNIK yang sudah diaudit (bukan jumlah baris audit).
        $base = $itemModel->auditBaseForGroup((int) $submission['group_id']);
        $needed = $base['total'] > 0
            ? max(1, (int) ceil($base['total'] * $minPercent / 100))
            : 0;
        $auditedCount = $base['audited'];

        if ($auditedCount < $needed) {
            return $this->redirectWith(
                '/audit',
                'warning',
                "Belum memenuhi minimal {$minPercent}% ({$auditedCount}/{$needed} item). Selesaikan sampel dulu sebelum melapor."
            );
        }

        $audited = $itemModel->markBatchAudited($batchId);
        $itemModel->updateBatchStatus($batchId, PostingBatch::STATUS_AUDITED);

        $subs->updateById($submissionId, [
            'status'       => AuditSubmission::STATUS_REPORTED,
            'auditor_id'   => Auth::id(),
            'sample_count' => $auditedCount,
            'reported_at'  => date('Y-m-d H:i:s'),
        ]);

        // Auto-sync ke rekonsiliasi saat auditor melapor ke admin
        (new \App\Models\Reconciliation())->syncFromItems();

        (new Notification())->toRole(
            'adminsto',
            'Audit selesai: perlu konfirmasi',
            'Batch group ' . ($submission['group_id']) . " selesai diaudit ({$audited} item). Menunggu konfirmasi rekonsiliasi.",
            'info',
            '/reconciliation',
            (int) $submission['group_id']
        );
        (new ActivityLog())->record('audit_report', 'batch', $batchId, "Auditor melaporkan batch #{$batchId} ({$audited} item)", (int) $submission['group_id']);

        return $this->redirectWith('/audit', 'success', "Laporan terkirim. {$audited} item masuk rekonsiliasi untuk dikonfirmasi Admin STO.");
    }

    public function check(array $params): string
    {
        $this->authorize('audit_data');

        $item = (new Item())->findDetailed((int) $params['id']);
        if ($item === null) {
            $this->notFound('Data tidak ditemukan.');
        }
        $this->ensureGroupAccess($item['group_id']);

        return $this->view('audit/check', [
            'title'     => __('Pengecekan ') . $item['code'],
            'item'      => $item,
            'minPercent'=> (int) config('app.audit.min_percent', 10),
        ]);
    }

    public function submit(array $params)
    {
        $isAjax = Request::isAjax();
        $this->authorize('audit_data');
        $this->verifyCsrf();
        $this->guardOpenPeriod("/audit");

        $id = (int) $params['id'];
        $itemModel = new Item();
        $item = $itemModel->findDetailed($id);
        if ($item === null) {
            $this->notFound('Data tidak ditemukan.');
        }
        $this->ensureGroupAccess($item['group_id']);

        if (! in_array((string) $item['count_status'], [Item::COUNT_SUBMITTED, Item::COUNT_POSTED], true)) {
            if ($isAjax) return $this->json(['success' => false, 'message' => 'Data belum diposting oleh observer, belum bisa diaudit.'], 422);
            if ($isAjax) return $this->json(['success' => false, 'message' => 'Data belum diposting oleh observer, belum bisa diaudit.'], 422);
            return $this->redirectWith('/audit', 'error', 'Data belum diposting oleh observer, belum bisa diaudit.');
        }

        $auditedQty = Request::int('audited_qty');
        $note = Request::string('note') ?: null;
        $expected = (int) $item['expected_qty'];
        $counted = (int) ($item['counted_qty'] ?? 0);
        $isMatch = $auditedQty === $counted;

        // Tentukan keanggotaan sampel sebelum mencatat audit baru (konsisten
        // dengan rekomendasi: basis item terposting, hitung item unik yang sudah diaudit).
        $base = $itemModel->auditBaseForGroup((int) $item['group_id']);
        $needed = $base['total'] > 0
            ? max(1, (int) ceil($base['total'] * (int) config('app.audit.min_percent', 10) / 100))
            : 0;
        $alreadyAudited = $base['audited'];

        (new Audit())->insert([
            'item_id'     => $id,
            'group_id'    => (int) $item['group_id'],
            'auditor_id'  => Auth::id(),
            'expected_qty'=> $expected,
            'counted_qty' => $counted,
            'audited_qty' => $auditedQty,
            'result'      => $isMatch ? 'match' : 'discrepancy',
            'note'        => $note,
            'is_sample'   => $alreadyAudited < $needed ? 1 : 0,
            'audited_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($isMatch) {
            // Audit match WAJIB menaikkan count_status ke 'audited'. Tanpa ini
            // item tetap 'submitted' dan tidak pernah muncul di daftar
            // rekonsiliasi (Item::reconcilableItems mensyaratkan
            // count_status IN ('audited','reconciled')).
            $itemModel->updateById($id, [
                'audit_status' => Item::AUDIT_AUDITED,
                'count_status' => Item::COUNT_AUDITED,
            ]);
            ItemHistory::logChange(
                $id,
                ItemHistory::ACTION_AUDITED,
                (string) ($item['count_status'] ?? Item::COUNT_SUBMITTED),
                Item::COUNT_AUDITED,
                (int) Auth::id(),
                [
                    'audited_qty'  => $auditedQty,
                    'counted_qty'  => $counted,
                    'result'       => 'match',
                    'audit_status' => Item::AUDIT_AUDITED,
                ],
                $note
            );
            (new Notification())->toRole(
                'adminsto',
                'Audit selesai',
                $item['code'] . ' (' . $item['name'] . ') dinyatakan sesuai.',
                'success',
                '/items/' . $id,
                (int) $item['group_id']
            );
            (new ActivityLog())->record('audit', 'item', $id, 'Audit sesuai ' . $item['code'], (int) $item['group_id']);
            $msg = 'Audit ' . $item['code'] . ' selesai: sesuai.';
            if ($isAjax) return $this->json(['success' => true, 'is_match' => true, 'message' => $msg, 'item_id' => $id, 'audit_status' => Item::AUDIT_AUDITED]);
            return $this->redirectWith('/audit', 'success', $msg);
        }

        // Discrepancy: auto-open the record so the observer can search for it.
        $itemModel->updateById($id, [
            'audit_status' => Item::AUDIT_DISCREPANCY,
            'is_locked'    => 0,
        ]);
        ItemHistory::logChange(
            $id,
            ItemHistory::ACTION_DISCREPANCY,
            (string) ($item['audit_status'] ?? 'pending'),
            Item::AUDIT_DISCREPANCY,
            (int) Auth::id(),
            ['audited_qty' => $auditedQty, 'expected_qty' => $expected, 'counted_qty' => $counted],
            $note ?? 'Selisih ditemukan saat audit'
        );

        $discrepancy = new Discrepancy();
        $difference = $auditedQty - $expected;
        $discrepancy->insert([
            'item_id'      => $id,
            'group_id'     => (int) $item['group_id'],
            'expected_qty' => $expected,
            'counted_qty'  => $counted,
            'audited_qty'  => $auditedQty,
            'difference'   => $difference,
            'status'       => 'open',
            'note'         => $note ?? 'Selisih ditemukan saat audit.',
            'created_by'   => Auth::id(),
        ]);

        (new Notification())->toRole(
            'observer',
            'Selisih perlu dicari',
            $item['code'] . ' terdapat selisih hasil audit. Mohon dicari dan diperbarui.',
            'warning',
            '/discrepancies',
            (int) $item['group_id']
        );
        (new Notification())->toRole(
            'adminsto',
            'Selisih baru',
            $item['code'] . ' (' . $item['name'] . ') memiliki selisih ' . $difference . ' unit.',
            'danger',
            '/discrepancies',
            (int) $item['group_id']
        );
        (new ActivityLog())->record('audit', 'item', $id, 'Audit selisih ' . $item['code'] . ' (' . $difference . ')', (int) $item['group_id']);
        $msg = 'Selisih ditemukan pada ' . $item['code'] . '. Observer telah dinotifikasi untuk mencari.';
        if ($isAjax) return $this->json(['success' => true, 'is_match' => false, 'message' => $msg, 'item_id' => $id, 'audit_status' => Item::AUDIT_DISCREPANCY]);
        return $this->redirectWith('/audit', 'warning', $msg);
    }

    /** Nilai distinct untuk popup filter kolom Riwayat Audit (JSON). */
    public function historyDistinct(array $params = []): never
    {
        $this->authorize('audit_data');
        $col = \App\Models\Audit::normaliseColFilters($_GET['col'] ?? null);
        $key = (string) ($_GET['key'] ?? '');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['values' => (new \App\Models\Audit())->distinctColValues($key, $col)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function history(): string
    {
        $this->authorize('audit_data');

        $filters = [
            'group_id' => Request::has('group_id') && Request::string('group_id') !== '' ? Request::int('group_id') : null,
            'result'   => in_array(Request::string('result'), ['match', 'discrepancy'], true) ? Request::string('result') : null,
            'col'      => \App\Models\Audit::normaliseColFilters($_GET['col'] ?? null),
        ];
        $page = max(1, Request::int('page', 1));

        return $this->view('audit/history', [
            'title'   => __('Riwayat Audit'),
            'audits'  => (new Audit())->listDetailed($filters, $page, list_per_page((int) config('app.per_page', 15))),
            'filters' => $filters,
            'groups'  => (new \App\Models\Group())->forActiveUser(),
        ]);
    }

    /**
     * Return partial HTML for audit tabs (AJAX)
     */
    public function partial(array $params): string
    {
        $this->authorize('audit_data');

        $tab = (string)($params['tab'] ?? $_GET['tab'] ?? 'sample');
        if (! in_array($tab, ['sample', 'posted', 'recheck'], true)) {
            $tab = 'sample';
        }

        $itemModel = new Item();
        $filters = $itemModel->normaliseFilters($_GET);
        $page = max(1, Request::int('page', 1));
        $perPage = list_per_page((int) config('app.per_page', 15));
        $minPercent = (int) config('app.audit.min_percent', 10);

        $currentPeriod = \App\Models\BookPeriod::current();
        $isReadOnly = $currentPeriod !== null && (($currentPeriod['status'] ?? 'open') === 'closed' || ! empty($currentPeriod['is_archive_view']));

        if ($isReadOnly && $currentPeriod !== null) {
            $periodId = (int) $currentPeriod['id'];
            $db = \App\Core\Database::connection();
            $stmtPost = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                             s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                      FROM period_snapshots s
                                      JOIN `groups` g ON g.id = s.group_id
                                      WHERE s.period_id = ? AND s.count_status IN ('posted', 'submitted', 'audited', 'reconciled')
                                      ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtPost->execute([$periodId]);
            $postRows = $stmtPost->fetchAll(\PDO::FETCH_ASSOC);

            $stmtRec = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                            s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                     FROM period_snapshots s
                                     JOIN `groups` g ON g.id = s.group_id
                                     WHERE s.period_id = ? AND s.count_status IN ('posted', 'submitted')
                                     ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtRec->execute([$periodId]);
            $recRows = $stmtRec->fetchAll(\PDO::FETCH_ASSOC);

            $stmtRech = $db->prepare("SELECT s.*, s.item_code AS code, s.item_name AS name, g.name AS group_name,
                                             s.expected_qty, s.counted_qty, s.audited_qty, s.difference, s.count_status, s.audit_status
                                      FROM period_snapshots s
                                      JOIN `groups` g ON g.id = s.group_id
                                      WHERE s.period_id = ? AND (s.audit_status = 'recount' OR s.count_status = 'recount')
                                      ORDER BY g.name ASC, s.item_code ASC LIMIT 1000");
            $stmtRech->execute([$periodId]);
            $rechRows = $stmtRech->fetchAll(\PDO::FETCH_ASSOC);

            $postedAll = ['items' => $postRows, 'total' => count($postRows), 'page' => 1, 'per_page' => 1000, 'last_page' => 1];
            $recommendation = $recRows;
            $recheck = ['items' => $rechRows, 'total' => count($rechRows), 'page' => 1, 'per_page' => 1000, 'last_page' => 1];
            $queue = ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 15, 'last_page' => 1];
        } else {
            $recommendation = $itemModel->auditRecommendation($minPercent);
            $postedAll = $itemModel->postedAll($filters, $page, $perPage);
            $recheck = $itemModel->recheckItems($filters, $page, $perPage);
        }

        $progress = array_map(static function (array $row) use ($minPercent): array {
            $row['needed'] = (int) $row['total'] > 0
                ? max(1, (int) ceil(((int) $row['total']) * $minPercent / 100))
                : 0;
            return $row;
        }, $itemModel->groupProgress($filters));

        $queue = $itemModel->auditQueue($filters, $page, $perPage);

        if ($tab === 'sample') {
            $count = count($recommendation);
            $view = 'audit/partials/_sample-table';
        } elseif ($tab === 'posted') {
            $count = $postedAll['total'];
            $view = 'audit/partials/_posted-table';
        } elseif ($tab === 'recheck') {
            $count = $recheck['total'];
            $view = 'audit/partials/_recheck-table';
        } else {
            return '';
        }

        // Variables required by partial views (matching index.php view scope)
        $__at = $tab;
        $__recCount = count($recommendation);
        $__postCount = (int) $postedAll['total'];
        $__rechCount = (int) $recheck['total'];
        $__qdiff = static function ($expected, $counted): ?int {
            if ($expected === null || $counted === null) return null;
            return (int) $counted - (int) $expected;
        };
        $__qcls = static function (?int $d): string {
            return $d === null ? '' : ($d === 0 ? 'is-zero' : ($d > 0 ? 'is-pos' : 'is-neg'));
        };
        $__qtxt = static function (?int $d): string {
            return $d === null ? '—' : (($d > 0 ? '+' : '') . $d);
        };
        $__xrdItem = static function (array $it, bool $recon = false): string {
            $d = ($it['expected_qty'] ?? null) !== null && ($it['counted_qty'] ?? null) !== null
                ? (int) $it['counted_qty'] - (int) $it['expected_qty'] : null;
            return json_encode(['id' => (int) $it['id'], 'code' => $it['code'] ?? '', 'name' => $it['name'] ?? '', 'group' => $it['group_name'] ?? '', 'expected' => $it['expected_qty'] ?? null, 'counted' => $recon ? ($it['recon_counted'] ?? null) : ($it['counted_qty'] ?? null), 'diff' => $d, 'audit_status' => $it['audit_status'] ?? 'pending'], JSON_UNESCAPED_UNICODE);
        };
        $__xrdGroup = static function (array $row, int $audited, int $needed, int $pct, bool $ok, int $minPercent): string {
            return json_encode(['id' => (int) $row['id'], 'name' => $row['name'] ?? '', 'code' => $row['code'] ?? '', 'total' => (int) $row['total'], 'posted' => (int) $row['posted'], 'audited' => $audited, 'needed' => $needed, 'pct' => $pct, 'ok' => $ok, 'min_percent' => $minPercent], JSON_UNESCAPED_UNICODE);
        };
        $cfCol = $filters['col'] ?? [];
        $xfBtn = static fn (string $k, string $lbl): string => '<button type="button" class="xf-btn' . (! empty($cfCol[$k]) ? ' is-active' : '') . '" data-xf="' . $k . '" aria-label="' . e(__('Filter kolom :l', ['l' => __($lbl)])) . '" aria-haspopup="dialog" title="Filter">' . icon('filter') . '</button>';
        $groups = (new \App\Models\Group())->forActiveUser();

        ob_start();
        require __DIR__ . '/../Views/' . $view . '.php';
        return ob_get_clean();
    }

    /**
     * Return partial HTML for coverage table (AJAX)
     */
    public function coveragePartial(): string
    {
        $this->authorize('audit_data');

        $itemModel = new Item();
        $filters = $itemModel->normaliseFilters($_GET);
        $minPercent = (int) config('app.audit.min_percent', 10);
        $progress = $itemModel->groupProgress($filters);
        $progress = array_map(static function (array $row) use ($minPercent): array {
            $row['needed'] = (int) $row['total'] > 0
                ? max(1, (int) ceil(((int) $row['total']) * $minPercent / 100))
                : 0;
            return $row;
        }, $progress);

        $covQ = trim((string)($_GET['cov_q'] ?? ''));
        $covF = (string)($_GET['cov_f'] ?? 'all');

        $filteredProgress = $progress;
        if ($covQ !== '' || $covF !== 'all') {
            $filteredProgress = array_filter($progress, function($r) use ($covQ, $covF, $minPercent) {
                $matchQ = ($covQ === '' || stripos((string)$r['name'], $covQ) !== false || stripos((string)$r['code'], $covQ) !== false);
                $needed = (int)$r['needed'];
                $audited = (int)$r['audited'];
                $ok = ($needed > 0 && $audited >= $needed);
                $matchF = true;
                if ($covF === 'ok') $matchF = $ok;
                elseif ($covF === 'below') $matchF = !$ok;
                return $matchQ && $matchF;
            });
        }

        $covPage = max(1, (int) ($_GET['cov_page'] ?? 1));
        $covPer = 10;
        $covTotal = count($filteredProgress);
        $covLast = max(1, (int) ceil($covTotal / $covPer));
        $covOffset = ($covPage - 1) * $covPer;
        $covRows = array_slice($filteredProgress, $covOffset, $covPer);

        $__xrdGroup = static function (array $row, int $audited, int $needed, int $pct, bool $ok, int $minPercent): string {
            return json_encode(['id' => (int) $row['id'], 'name' => $row['name'] ?? '', 'code' => $row['code'] ?? '', 'total' => (int) $row['total'], 'posted' => (int) $row['posted'], 'audited' => $audited, 'needed' => $needed, 'pct' => $pct, 'ok' => $ok, 'min_percent' => $minPercent], JSON_UNESCAPED_UNICODE);
        };

        ob_start();
        require __DIR__ . '/../Views/audit/partials/_coverage-table.php';
        return ob_get_clean();
    }
}