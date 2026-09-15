<?php
require_once '../config/auth.php';
adminRequirePage('izvestaj');
require_once '../config/logs_db.php';

$filters = array(
	'date_from' => isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d'),
	'date_to' => isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'),
	'endpoint' => isset($_GET['endpoint']) ? trim($_GET['endpoint']) : '',
	'status' => (isset($_GET['status']) && $_GET['status'] === 'error') ? 'error' : '',
	'matrix' => isset($_GET['matrix']) ? trim($_GET['matrix']) : '',
);

$matrixLabels = array(
	'viber|VPN' => 'Viber VPN',
	'viber|PUBLIC' => 'Viber PUBLIC',
	'sms|VPN' => 'SMS VPN',
	'sms|PUBLIC' => 'SMS PUBLIC',
);
if ($filters['matrix'] !== '' && !isset($matrixLabels[$filters['matrix']])) {
	$filters['matrix'] = '';
}

$report = adminLogsReport($filters);
$rows = $report['rows'];
$messages = isset($report['messages']) ? $report['messages'] : array();
$totals = $report['totals'];
$matrix = $report['matrix'];
$error = $report['error'];
$activeEndpoint = $filters['endpoint'];
$activeStatus = $filters['status'];
$activeMatrix = $filters['matrix'];
$showingErrors = ($activeStatus === 'error');

function reportQuery(array $base, array $extra = array()) {
	$q = array_merge($base, $extra);
	foreach ($q as $k => $v) {
		if ($v === '' || $v === null) {
			unset($q[$k]);
		}
	}
	return http_build_query($q);
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Izveštaj</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.err-preview { max-width: 22rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
</style>
</head>
<body>
<?php include '../includes/menu.php'; ?>
<div class="container-fluid mt-3 px-4">
<h2>Izveštaj upita</h2>
<p class="text-muted small">Broj poziva po PHP fajlu i matrici Viber/SMS × PUBLIC/VPN za izabrani interval. Klik na PHP fajl filtrira listu poruka. Klik na broj grešaka izlistava te zapise.</p>

<form method="get" class="row g-2 align-items-end mb-4">
<div class="col-auto">
<label class="form-label mb-0 small">Od</label>
<input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from']) ?>">
</div>
<div class="col-auto">
<label class="form-label mb-0 small">Do</label>
<input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to']) ?>">
</div>
<?php if ($activeEndpoint !== ''): ?>
<input type="hidden" name="endpoint" value="<?= htmlspecialchars($activeEndpoint) ?>">
<?php endif; ?>
<?php if ($activeStatus !== ''): ?>
<input type="hidden" name="status" value="<?= htmlspecialchars($activeStatus) ?>">
<?php endif; ?>
<?php if ($activeMatrix !== ''): ?>
<input type="hidden" name="matrix" value="<?= htmlspecialchars($activeMatrix) ?>">
<?php endif; ?>
<div class="col-auto">
<button type="submit" class="btn btn-sm btn-primary">Prikaži</button>
</div>
</form>

<?php if ($error): ?>
<div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
<div class="col-md-4">
<div class="card"><div class="card-body">
<div class="text-muted small">Ukupno upita</div>
<div class="fs-3"><?= (int)$totals['total'] ?></div>
</div></div>
</div>
<div class="col-md-4">
<div class="card border-success"><div class="card-body">
<div class="text-muted small">OK</div>
<div class="fs-3 text-success"><?= (int)$totals['ok'] ?></div>
</div></div>
</div>
<div class="col-md-4">
<?php
	$errorTotal = (int)$totals['error'];
	$errorAllActive = ($showingErrors && $activeEndpoint === '' && $activeMatrix === '');
	$errorAllHref = '?' . reportQuery($filters, array('status' => 'error', 'endpoint' => '', 'matrix' => '')) . '#poruke';
?>
<div class="card border-danger position-relative<?= $errorAllActive ? ' shadow-sm' : '' ?>">
<div class="card-body">
<div class="text-muted small">Greške</div>
<?php if ($errorTotal > 0): ?>
<a href="<?= htmlspecialchars($errorAllHref) ?>" class="fs-3 text-danger text-decoration-none stretched-link"><?= $errorTotal ?></a>
<?php else: ?>
<div class="fs-3 text-danger">0</div>
<?php endif; ?>
</div></div>
</div>
</div>

<h3 class="h5">Slanje: Viber / SMS × PUBLIC / VPN</h3>
<div class="table-responsive mb-4">
<table class="table table-bordered align-middle">
<thead class="table-dark">
<tr>
<th></th>
<th class="text-center">VPN</th>
<th class="text-center">PUBLIC</th>
<th class="text-center">Ukupno kanal</th>
</tr>
</thead>
<tbody>
<?php
$viberVpn = $matrix['viber|VPN'];
$viberPub = $matrix['viber|PUBLIC'];
$smsVpn = $matrix['sms|VPN'];
$smsPub = $matrix['sms|PUBLIC'];

function reportCell($cell, $errHref = '') {
	$t = (int)$cell['total'];
	$ok = (int)$cell['ok'];
	$err = (int)$cell['error'];
	if ($t === 0) {
		return '<span class="text-muted">0</span>';
	}
	$html = '<strong>' . $t . '</strong>';
	$html .= '<div class="small text-muted">ok ' . $ok;
	if ($err > 0) {
		if ($errHref !== '') {
			$html .= ' · <a href="' . htmlspecialchars($errHref) . '" class="text-danger">err ' . $err . '</a>';
		} else {
			$html .= ' · <span class="text-danger">err ' . $err . '</span>';
		}
	}
	$html .= '</div>';
	return $html;
}

function reportErrorHref(array $filters, $matrixKey) {
	return '?' . reportQuery($filters, array(
		'status' => 'error',
		'matrix' => $matrixKey,
		'endpoint' => '',
	)) . '#poruke';
}
?>
<tr>
<th scope="row">Viber</th>
<td class="text-center"><?= reportCell($viberVpn, reportErrorHref($filters, 'viber|VPN')) ?></td>
<td class="text-center"><?= reportCell($viberPub, reportErrorHref($filters, 'viber|PUBLIC')) ?></td>
<td class="text-center"><?= reportCell(array(
	'total' => $viberVpn['total'] + $viberPub['total'],
	'ok' => $viberVpn['ok'] + $viberPub['ok'],
	'error' => $viberVpn['error'] + $viberPub['error'],
)) ?></td>
</tr>
<tr>
<th scope="row">SMS</th>
<td class="text-center"><?= reportCell($smsVpn, reportErrorHref($filters, 'sms|VPN')) ?></td>
<td class="text-center"><?= reportCell($smsPub, reportErrorHref($filters, 'sms|PUBLIC')) ?></td>
<td class="text-center"><?= reportCell(array(
	'total' => $smsVpn['total'] + $smsPub['total'],
	'ok' => $smsVpn['ok'] + $smsPub['ok'],
	'error' => $smsVpn['error'] + $smsPub['error'],
)) ?></td>
</tr>
<tr class="table-light">
<th scope="row">Ukupno konekcija</th>
<td class="text-center"><?= reportCell(array(
	'total' => $viberVpn['total'] + $smsVpn['total'],
	'ok' => $viberVpn['ok'] + $smsVpn['ok'],
	'error' => $viberVpn['error'] + $smsVpn['error'],
)) ?></td>
<td class="text-center"><?= reportCell(array(
	'total' => $viberPub['total'] + $smsPub['total'],
	'ok' => $viberPub['ok'] + $smsPub['ok'],
	'error' => $viberPub['error'] + $smsPub['error'],
)) ?></td>
<td class="text-center"><?= reportCell(array(
	'total' => $viberVpn['total'] + $viberPub['total'] + $smsVpn['total'] + $smsPub['total'],
	'ok' => $viberVpn['ok'] + $viberPub['ok'] + $smsVpn['ok'] + $smsPub['ok'],
	'error' => $viberVpn['error'] + $viberPub['error'] + $smsVpn['error'] + $smsPub['error'],
)) ?></td>
</tr>
</tbody>
</table>
</div>
<p class="small text-muted mb-4">Matrica broji samo <code>send_*</code> endpoint-e (ne provere statusa).</p>

<h3 class="h5">Po PHP fajlu</h3>
<p class="small text-muted">Klikni na naziv fajla da vidiš MessageId i telefone za taj API. Klik na broj grešaka prikazuje samo te greške.</p>
<div class="table-responsive mb-4">
<table class="table table-sm table-striped table-bordered align-middle">
<thead class="table-dark">
<tr>
<th>PHP</th>
<th>Kanal</th>
<th>Konekcija</th>
<th class="text-end">OK</th>
<th class="text-end">Greške</th>
<th class="text-end">Ukupno</th>
</tr>
</thead>
<tbody>
<?php if (count($rows) === 0): ?>
<tr><td colspan="6" class="text-muted">Nema podataka za interval.</td></tr>
<?php else: ?>
<?php foreach ($rows as $row): ?>
<?php
	$errCount = (int)$row['error_count'];
	$isActive = ($activeEndpoint !== '' && $activeEndpoint === $row['endpoint'] && !$showingErrors);
	$isActiveErr = ($showingErrors && $activeEndpoint === $row['endpoint']);
	$link = '?' . reportQuery($filters, array('endpoint' => $row['endpoint'], 'status' => '', 'matrix' => '')) . '#poruke';
	$errLink = '?' . reportQuery($filters, array('endpoint' => $row['endpoint'], 'status' => 'error', 'matrix' => '')) . '#poruke';
?>
<tr<?= $isActive ? ' class="table-primary"' : ($isActiveErr ? ' class="table-danger"' : '') ?>>
<td>
<?php if (strpos($row['endpoint'], 'send_') === 0): ?>
<a href="<?= htmlspecialchars($link) ?>"><code><?= htmlspecialchars($row['endpoint']) ?></code></a>
<?php else: ?>
<code><?= htmlspecialchars($row['endpoint']) ?></code>
<?php endif; ?>
</td>
<td><?= htmlspecialchars($row['channel']) ?></td>
<td><?= htmlspecialchars($row['connection_type']) ?></td>
<td class="text-end text-success"><?= (int)$row['ok_count'] ?></td>
<td class="text-end<?= $errCount > 0 ? ' text-danger' : '' ?>">
<?php if ($errCount > 0): ?>
<a href="<?= htmlspecialchars($errLink) ?>" class="text-danger fw-semibold"><?= $errCount ?></a>
<?php else: ?>
0
<?php endif; ?>
</td>
<td class="text-end fw-semibold"><?= (int)$row['total_count'] ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

<h3 class="h5" id="poruke"><?= $showingErrors ? 'Greške' : 'Poslate poruke — MessageId i telefon' ?></h3>
<?php
	$clearListHref = '?' . reportQuery($filters, array('endpoint' => '', 'status' => '', 'matrix' => '')) . '#poruke';
	$hasListFilter = ($activeEndpoint !== '' || $showingErrors || $activeMatrix !== '');
	$colspan = $showingErrors ? 11 : 8;
?>
<?php if ($hasListFilter): ?>
<div class="alert <?= $showingErrors ? 'alert-danger' : 'alert-info' ?> py-2 d-flex justify-content-between align-items-center">
<span>
<?php if ($showingErrors): ?>
Greške<?= $activeEndpoint !== '' ? ' za API: <code>' . htmlspecialchars($activeEndpoint) . '</code>' : '' ?><?= $activeMatrix !== '' ? ' — ' . htmlspecialchars($matrixLabels[$activeMatrix]) : '' ?>
 — <?= count($messages) ?> zapisa
<?php else: ?>
Prikaz za API: <code><?= htmlspecialchars($activeEndpoint) ?></code> — <?= count($messages) ?> poruka
<?php endif; ?>
</span>
<a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($clearListHref) ?>">Prikaži sve</a>
</div>
<?php else: ?>
<p class="small text-muted">Sva slanja (<code>send_*</code>) u intervalu, najnovije prvo (do 2000). Klikni PHP fajl ili broj grešaka iznad za filter.</p>
<?php endif; ?>
<div class="table-responsive mb-5">
<table class="table table-sm table-striped table-bordered align-middle">
<thead class="table-dark">
<tr>
<th>Vreme</th>
<th>Kanal</th>
<th>Konekcija</th>
<th>PHP</th>
<th>MessageId</th>
<th>Telefon</th>
<?php if ($showingErrors): ?>
<th>Greška</th>
<th>Tekst</th>
<th>Odgovor</th>
<?php endif; ?>
<th>Status</th>
<th>HTTP</th>
<?php if ($showingErrors): ?>
<th></th>
<?php endif; ?>
</tr>
</thead>
<tbody>
<?php if (count($messages) === 0): ?>
<tr><td colspan="<?= $colspan ?>" class="text-muted"><?= $showingErrors ? 'Nema grešaka' : 'Nema poslatih poruka' ?><?= $activeEndpoint !== '' ? ' za ovaj API' : '' ?><?= $activeMatrix !== '' ? ' za ' . htmlspecialchars($matrixLabels[$activeMatrix]) : '' ?> u intervalu.</td></tr>
<?php else: ?>
<?php foreach ($messages as $msg): ?>
<tr>
<td class="text-nowrap small"><?= htmlspecialchars($msg['created_at']) ?></td>
<td><?= htmlspecialchars($msg['channel']) ?></td>
<td><?= htmlspecialchars($msg['connection_type'] ?? '') ?></td>
<td class="small"><code><?= htmlspecialchars($msg['endpoint']) ?></code></td>
<td><?= htmlspecialchars($msg['message_id'] ?? '') ?></td>
<td class="text-nowrap"><?= htmlspecialchars($msg['msisdn'] ?? '') ?></td>
<?php if ($showingErrors): ?>
<td class="small"><?= htmlspecialchars($msg['error_title'] ?? '') ?></td>
<td class="err-preview small" title="<?= htmlspecialchars($msg['message_preview'] ?? '') ?>"><?= htmlspecialchars($msg['message_preview'] ?? '') ?></td>
<td class="err-preview small" title="<?= htmlspecialchars($msg['response_preview'] ?? '') ?>"><?= htmlspecialchars($msg['response_preview'] ?? '') ?></td>
<?php endif; ?>
<td>
<?php if (($msg['status'] ?? '') === 'error'): ?>
<span class="badge text-bg-danger">error</span>
<?php else: ?>
<span class="badge text-bg-success">ok</span>
<?php endif; ?>
</td>
<td><?= htmlspecialchars((string)($msg['http_code'] ?? '')) ?></td>
<?php if ($showingErrors): ?>
<td class="text-nowrap">
<a class="btn btn-sm btn-outline-primary" href="logovi.php?<?= htmlspecialchars(http_build_query(array(
	'id' => (int)$msg['id'],
	'date_from' => $filters['date_from'],
	'date_to' => $filters['date_to'],
	'status' => 'error',
))) ?>">Detalj</a>
</td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>
