<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit;
}
if (!isset($conn)) {
    require_once __DIR__ . '/config/koneksi.php';
}

function ai_logs_e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Ringkasan jumlah per status
$summary = [
    'total'    => 0,
    'success'  => 0,
    'failed'   => 0,
    'disabled' => 0,
];
$sumRes = $conn->query('SELECT status, COUNT(*) AS jml FROM ai_logs GROUP BY status');
if ($sumRes) {
    while ($sr = $sumRes->fetch_assoc()) {
        $st  = (string) $sr['status'];
        $jml = (int) $sr['jml'];
        $summary['total'] += $jml;
        if ($st === 'success') {
            $summary['success'] += $jml;
        } elseif ($st === 'disabled') {
            $summary['disabled'] += $jml;
        } else {
            $summary['failed'] += $jml;
        }
    }
}

// Filter GET (opsional)
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterTarget = trim((string) ($_GET['target_type'] ?? ''));

$allowedStatuses = [
    'success',
    'disabled',
    'http_error',
    'curl_error',
    'invalid_json',
    'safety_blocked',
    'config_error',
    'file_error',
    'file_too_large',
    'invalid_image',
];
$allowedTargets = ['article', 'gallery', 'other'];

$where  = [];
$types  = '';
$params = [];

if (in_array($filterStatus, $allowedStatuses, true)) {
    $where[]  = 'status = ?';
    $types   .= 's';
    $params[] = $filterStatus;
}
if (in_array($filterTarget, $allowedTargets, true)) {
    $where[]  = 'target_type = ?';
    $types   .= 's';
    $params[] = $filterTarget;
}

$sql = 'SELECT id, target_type, target_id, fitur, provider, status, http_code, error_message, created_at
        FROM ai_logs';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC LIMIT 100';

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$logsRes = $stmt->get_result();

$statusBadges = [
    'success'  => 'bg-success-subtle text-success-emphasis',
    'disabled' => 'bg-secondary-subtle text-secondary-emphasis',
];
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 bg-body-tertiary rounded-4 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-body-secondary">Total Panggilan</div>
                <div class="fs-3 fw-bold text-primary"><?= $summary['total'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 bg-success-subtle rounded-4 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-success-emphasis">Sukses</div>
                <div class="fs-3 fw-bold text-success-emphasis"><?= $summary['success'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 bg-danger-subtle rounded-4 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-danger-emphasis">Gagal / Fallback</div>
                <div class="fs-3 fw-bold text-danger-emphasis"><?= $summary['failed'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 bg-secondary-subtle rounded-4 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-secondary-emphasis">AI Nonaktif</div>
                <div class="fs-3 fw-bold text-secondary-emphasis"><?= $summary['disabled'] ?></div>
            </div>
        </div>
    </div>
</div>

<form method="get" action="admin.php" class="row g-2 align-items-end mb-3">
    <input type="hidden" name="page" value="ai_logs">
    <div class="col-12 col-sm-5 col-md-3">
        <label class="form-label small fw-semibold mb-1">Filter Status</label>
        <select name="status" class="form-select rounded-3">
            <option value="">Semua Status</option>
            <?php foreach ($allowedStatuses as $st) : ?>
                <option value="<?= ai_logs_e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
                    <?= ai_logs_e($st) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 col-sm-4 col-md-3">
        <label class="form-label small fw-semibold mb-1">Filter Target</label>
        <select name="target_type" class="form-select rounded-3">
            <option value="">Semua Target</option>
            <?php foreach ($allowedTargets as $tg) : ?>
                <option value="<?= ai_logs_e($tg) ?>" <?= $filterTarget === $tg ? 'selected' : '' ?>>
                    <?= ai_logs_e($tg) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary rounded-3">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
        <a href="admin.php?page=ai_logs" class="btn btn-outline-secondary rounded-3">Reset</a>
    </div>
</form>

<div class="card border-0 bg-body-tertiary rounded-4 shadow-sm overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-primary">
                <tr>
                    <th class="ps-4">Waktu</th>
                    <th>Target</th>
                    <th>Fitur</th>
                    <th>Provider</th>
                    <th>Status</th>
                    <th>HTTP</th>
                    <th class="pe-4">Pesan Error / Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$logsRes || $logsRes->num_rows === 0) : ?>
                    <tr>
                        <td colspan="7" class="text-center text-body-secondary py-4">
                            Belum ada catatan log AI yang cocok.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php while ($log = $logsRes->fetch_assoc()) : ?>
                        <?php
                        $stKey = (string) $log['status'];
                        $badge = $statusBadges[$stKey] ?? 'bg-danger-subtle text-danger-emphasis';
                        ?>
                        <tr>
                            <td class="ps-4 text-nowrap"><?= ai_logs_e($log['created_at']) ?></td>
                            <td class="text-nowrap">
                                <?= ai_logs_e($log['target_type']) ?>
                                #<?= $log['target_id'] !== null ? (int) $log['target_id'] : '-' ?>
                            </td>
                            <td><?= ai_logs_e($log['fitur']) ?></td>
                            <td><?= ai_logs_e($log['provider']) ?></td>
                            <td>
                                <span class="badge rounded-pill <?= $badge ?>">
                                    <?= ai_logs_e($stKey) ?>
                                </span>
                            </td>
                            <td><?= $log['http_code'] !== null ? (int) $log['http_code'] : '-' ?></td>
                            <td class="pe-4 text-body-secondary text-break" style="max-width: 360px;">
                                <?= ($log['error_message'] !== null && $log['error_message'] !== '') ? ai_logs_e($log['error_message']) : '-' ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$stmt->close();
?>