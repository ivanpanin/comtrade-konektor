<?php
require_once '../config/auth.php';
adminRequirePage('logovi');
require_once '../config/logs_db.php';
require_once '../config/comtrade.php';
require_once '../config/db.php';

function logoviExtractViberMessage($requestBody) {
	$data = is_string($requestBody) ? json_decode($requestBody, true) : $requestBody;
	if (!is_array($data) || empty($data['ViberMessages'][0]) || !is_array($data['ViberMessages'][0])) {
		return null;
	}
	return $data['ViberMessages'][0];
}

function logoviTemplateParamsEmpty($params) {
	if ($params === null || $params === '' || $params === array()) {
		return true;
	}
	if (!is_array($params)) {
		return true;
	}
	foreach ($params as $value) {
		if ($value !== null && $value !== '') {
			return false;
		}
	}
	return true;
}

function logoviFormatTemplateParams($params) {
	$lines = array();
	foreach ($params as $key => $value) {
		if (is_array($value)) {
			$value = json_encode($value, JSON_UNESCAPED_UNICODE);
		}
		$lines[] = $key . ': ' . $value;
	}
	return implode("\n", $lines);
}

function logoviResolveDisplayText(array $row, array $templatesByViberId) {
	$msg = logoviExtractViberMessage(isset($row['request_body']) ? $row['request_body'] : '');
	if ($msg !== null && (string)($msg['MessageType'] ?? '') === '1702') {
		$params = array_key_exists('CustomTemplateParams', $msg) ? $msg['CustomTemplateParams'] : null;
		if (!logoviTemplateParamsEmpty($params)) {
			return logoviFormatTemplateParams($params);
		}
		$templateId = isset($msg['TemplateId']) ? trim((string)$msg['TemplateId']) : '';
		if ($templateId !== '' && isset($templatesByViberId[$templateId])) {
			return $templatesByViberId[$templateId];
		}
		return $templateId !== '' ? $templateId : '';
	}
	return isset($row['message_text']) ? (string)$row['message_text'] : '';
}

function logoviQuery(array $filters, array $extra = array()) {
	$q = array(
		'date_from' => isset($filters['date_from']) ? $filters['date_from'] : '',
		'date_to' => isset($filters['date_to']) ? $filters['date_to'] : '',
		'msisdn' => isset($filters['msisdn']) ? $filters['msisdn'] : '',
		'text' => isset($filters['text']) ? $filters['text'] : '',
		'channel' => isset($filters['channel']) ? $filters['channel'] : 'all',
		'status' => isset($filters['status']) ? $filters['status'] : 'all',
		'page' => isset($filters['page']) ? (int)$filters['page'] : 1,
	);
	$q = array_merge($q, $extra);
	if (isset($q['id']) && (int)$q['id'] <= 0) {
		unset($q['id']);
	}
	if (!isset($q['page']) || (int)$q['page'] < 1) {
		$q['page'] = 1;
	}
	return http_build_query($q);
}

function logoviPageList($current, $totalPages) {
	if ($totalPages <= 9) {
		return range(1, max(1, $totalPages));
	}
	$pages = array(1);
	$start = max(2, $current - 2);
	$end = min($totalPages - 1, $current + 2);
	if ($start > 2) {
		$pages[] = '...';
	}
	for ($i = $start; $i <= $end; $i++) {
		$pages[] = $i;
	}
	if ($end < $totalPages - 1) {
		$pages[] = '...';
	}
	$pages[] = $totalPages;
	return $pages;
}

function logoviResolveStatusApi($channel, $connection, $endpoint) {
	$ch = strtolower(trim((string)$channel));
	$conn = strtoupper(trim((string)$connection));
	$ep = (string)$endpoint;
	if ($conn === '' || $conn === '?') {
		if (stripos($ep, '_vpn') !== false) {
			$conn = 'VPN';
		} elseif (stripos($ep, '_public') !== false || $ep === 'send_viber.php' || $ep === 'send_sms.php') {
			$conn = 'PUBLIC';
		} else {
			$conn = 'PUBLIC';
		}
	}

	$map = array(
		'viber|VPN' => 'provera_statusa_viber_vpn.php',
		'viber|PUBLIC' => 'provera_statusa_viber_public.php',
		'sms|VPN' => 'provera_statusa_sms_vpn.php',
		'sms|PUBLIC' => 'provera_statusa_sms_public.php',
	);
	$key = $ch . '|' . $conn;
	return array(
		'file' => isset($map[$key]) ? $map[$key] : null,
		'connection' => $conn,
		'channel' => $ch,
	);
}

function logoviApiUrl($phpFile) {
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '127.0.0.1';
	return $scheme . '://' . $host . '/api/' . $phpFile;
}

function logoviDeliveryStatusMaps() {
	return array(
		'sms' => array(
			5 => 'pending',
			10 => 'delivered',
			11 => 'undelivered',
			12 => 'expired',
		),
		'viber' => array(
			1 => 'received',
			2 => 'pending',
			3 => 'delivered',
			4 => 'seen',
			5 => 'undelivered',
			6 => 'expired',
		),
	);
}

function logoviViberSubStatusMaps() {
	return array(
		0 => 'SRVC_SUCCESS',
		1 => 'SRVC_INTERNAL_FAILURE',
		2 => 'SRVC_BAD_SERVICE_ID',
		3 => 'SRVC_BAD_DATA',
		4 => 'SRVC_BLOCKED_MESSAGE_TYPE',
		5 => 'SRVC_BAD_MESSAGE_TYPE',
		6 => 'SRVC_BAD_PARAMETERS',
		7 => 'SRVC_TIMEOUT',
		8 => 'SRVC_USER_BLOCKED',
		9 => 'SRVC_NOT_VIBER_USER',
		10 => 'SRVC_NO_SUITABLE_DEVICE',
		11 => 'SRVC_UNAUTHORIZED_IP',
		12 => 'SRVC_ALREADY_SENT',
		13 => 'SRVC_NOT_PERMITTED',
		14 => 'SRVC_BILLING_FAILURE',
		17 => 'SRVC_NO_MORE_MESSAGES',
		18 => 'SRVC_BAD_LABEL',
		20 => 'SRVC_INVALID_TTL',
		21 => 'SRVC_WAIT_FOR_USER_RESPONSE',
		27 => 'SRVC_INVALID_PHONE_NUMBER',
		28 => 'SRVC_FILE_NOT_PERMITTED',
		29 => 'SRVC_BAD_FILE_NAME_LENGTH',
		30 => 'SRVC_BAD_THUMBNAIL',
		31 => 'SRVC_BAD_FILE_SIZE',
		32 => 'SRVC_BAD_DURATION',
		38 => 'TEMPLATE_NOT_FOUND',
		39 => 'TEMPLATE_VALIDATION_ERROR',
		40 => 'SRVC_SURVEY_VALIDATION_ERROR',
		41 => 'SRVC_CAROUSEL_VALIDATION_ERROR',
	);
}

function logoviDeliveryStatusLabel($channel, $code, $subCode = null) {
	$maps = logoviDeliveryStatusMaps();
	$ch = strtolower(trim((string)$channel));
	$code = (int)$code;
	$label = isset($maps[$ch][$code]) ? ($code . ' – ' . $maps[$ch][$code]) : (string)$code;
	if ($ch === 'viber' && $code === 5 && $subCode !== null && $subCode !== '') {
		$sub = (int)$subCode;
		$subMaps = logoviViberSubStatusMaps();
		$label .= ' – ' . $sub;
		if (isset($subMaps[$sub])) {
			$label .= ' ' . $subMaps[$sub];
		}
	}
	return $label;
}

function logoviDeliveryStatusBadgeClass($label) {
	$label = strtolower((string)$label);
	// Viber: 1 received / 2 pending žuto; 5 undelivered / 6 expired crveno
	if (strpos($label, 'undelivered') !== false || strpos($label, 'expired') !== false) {
		return 'text-bg-danger';
	}
	if (strpos($label, 'pending') !== false || strpos($label, 'received') !== false) {
		return 'text-bg-warning';
	}
	if (strpos($label, 'delivered') !== false || strpos($label, 'seen') !== false) {
		return 'text-bg-success';
	}
	return 'text-bg-light';
}

function logoviItemStatusCode($item) {
	if (!is_array($item)) {
		return null;
	}
	if (array_key_exists('Status', $item) && !is_array($item['Status'])) {
		return $item['Status'];
	}
	if (array_key_exists('MessageStatus', $item)) {
		$ms = $item['MessageStatus'];
		if (is_array($ms) && array_key_exists('Status', $ms) && !is_array($ms['Status'])) {
			return $ms['Status'];
		}
		if (!is_array($ms) && $ms !== null && $ms !== '') {
			return $ms;
		}
	}
	return null;
}

function logoviItemSubStatusCode($item) {
	if (!is_array($item)) {
		return null;
	}
	if (array_key_exists('SubStatus', $item) && !is_array($item['SubStatus'])) {
		return $item['SubStatus'];
	}
	if (isset($item['MessageStatus']) && is_array($item['MessageStatus'])
		&& array_key_exists('SubStatus', $item['MessageStatus'])
		&& !is_array($item['MessageStatus']['SubStatus'])) {
		return $item['MessageStatus']['SubStatus'];
	}
	return null;
}

function logoviExtractDeliveryItems($decoded) {
	if (!is_array($decoded)) {
		return array();
	}

	$candidates = array();
	foreach ($decoded as $value) {
		if (is_array($value) && isset($value[0]) && is_array($value[0])) {
			$candidates[] = $value;
		}
	}
	if (isset($decoded[0]) && is_array($decoded[0])) {
		$candidates[] = $decoded;
	}

	$items = array();
	foreach ($candidates as $list) {
		foreach ($list as $item) {
			if (!is_array($item)) {
				continue;
			}
			if (!array_key_exists('Status', $item) && !array_key_exists('MessageStatus', $item)) {
				continue;
			}
			$items[] = $item;
		}
		if (count($items) > 0) {
			break;
		}
	}
	return $items;
}

function logoviBuildStatusPayload($messageId) {
	$id = trim((string)$messageId);
	$idValue = ctype_digit($id) ? (int)$id : $id;
	return array(
		'UserCredentials' => comtradeUserCredentials(),
		'IDList' => array($idValue),
	);
}

function logoviCheckStatus(array $row) {
	$messageId = isset($row['message_id']) ? trim((string)$row['message_id']) : '';
	if ($messageId === '') {
		return array('error' => 'Log nema MessageId za proveru.', 'payload' => '', 'url' => '', 'http_code' => null, 'response' => '');
	}

	$resolved = logoviResolveStatusApi($row['channel'] ?? '', $row['connection_type'] ?? '', $row['endpoint'] ?? '');
	if ($resolved['file'] === null) {
		return array('error' => 'Nepoznat kanal/konekcija za proveru statusa.', 'payload' => '', 'url' => '', 'http_code' => null, 'response' => '');
	}

	$payloadArr = logoviBuildStatusPayload($messageId);
	$payload = json_encode($payloadArr, JSON_UNESCAPED_UNICODE);
	$url = logoviApiUrl($resolved['file']);

	$ch = curl_init($url);
	curl_setopt_array($ch, array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => $payload,
		CURLOPT_HTTPHEADER => array(
			'Content-Type: application/json; charset=utf-8',
			'Content-Length: ' . strlen($payload),
		),
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_TIMEOUT => 60,
	));
	$response = curl_exec($ch);
	$curlErr = curl_error($ch);
	$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($response === false || $curlErr !== '') {
		return array(
			'error' => 'CURL greška: ' . $curlErr,
			'payload' => $payload,
			'url' => $url,
			'http_code' => $httpCode,
			'response' => '',
		);
	}

	$pretty = $response;
	$decoded = json_decode($response, true);
	if (is_array($decoded)) {
		$pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	}

	$statuses = array();
	foreach (logoviExtractDeliveryItems($decoded) as $item) {
		$code = logoviItemStatusCode($item);
		if ($code === null || $code === '') {
			continue;
		}
		$subCode = logoviItemSubStatusCode($item);
		$statuses[] = array(
			'code' => (int)$code,
			'sub_code' => $subCode,
			'label' => logoviDeliveryStatusLabel($resolved['channel'], $code, $subCode),
			'phone' => $item['PhoneTo'] ?? $item['MSISDN'] ?? '',
			'message_id' => $item['MessageId'] ?? $messageId,
		);
	}

	$displayPayload = $payloadArr;
	$displayPayload['UserCredentials']['Password'] = '***';

	return array(
		'error' => null,
		'payload' => json_encode($displayPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
		'url' => $url,
		'http_code' => $httpCode,
		'response' => $pretty,
		'channel' => $resolved['channel'],
		'connection' => $resolved['connection'],
		'message_id' => $messageId,
		'statuses' => $statuses,
	);
}

$detailId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$detail = $detailId > 0 ? adminLogsGetById($detailId) : null;

$provera = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) ? $_POST['action'] : '') === 'provera') {
	$proveraLog = adminLogsGetById((int)($_POST['id'] ?? 0));
	if ($proveraLog === null) {
		$provera = array('error' => 'Log zapis nije pronađen.', 'payload' => '', 'url' => '', 'http_code' => null, 'response' => '');
	} else {
		$provera = logoviCheckStatus($proveraLog);
	}
}

$pageSize = 100;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
	$page = 1;
}

$filters = array(
	'date_from' => isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d'),
	'date_to' => isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'),
	'msisdn' => isset($_GET['msisdn']) ? $_GET['msisdn'] : '',
	'text' => isset($_GET['text']) ? $_GET['text'] : '',
	'channel' => isset($_GET['channel']) ? $_GET['channel'] : 'all',
	'status' => isset($_GET['status']) ? $_GET['status'] : 'all',
	'page' => $page,
);

$result = adminLogsSearch(array_merge($filters, array(
	'limit' => $pageSize,
	'offset' => ($page - 1) * $pageSize,
)));
$rows = $result['rows'];
$total = $result['total'];
$error = $result['error'];
$totalPages = $total > 0 ? (int)ceil($total / $pageSize) : 1;
if ($page > $totalPages) {
	$page = $totalPages;
	$filters['page'] = $page;
	$result = adminLogsSearch(array_merge($filters, array(
		'limit' => $pageSize,
		'offset' => ($page - 1) * $pageSize,
	)));
	$rows = $result['rows'];
	$total = $result['total'];
	$error = $result['error'];
}
$fromRow = $total > 0 ? (($page - 1) * $pageSize + 1) : 0;
$toRow = min($total, $page * $pageSize);
$templatesByViberId = adminTemplateBodiesByViberId();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Logovi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.msg-preview { max-width: 28rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.detail-pre { white-space: pre-wrap; word-break: break-word; font-size: 0.85rem; max-height: 20rem; overflow: auto; }
</style>
</head>
<body>
<?php include '../includes/menu.php'; ?>
<div class="container-fluid mt-3 px-4">
<h2>Logovi slanja</h2>
<p class="text-muted small mb-3">SQLite: <code><?= htmlspecialchars(adminLogsDbPath()) ?></code> — pretraga po danu, MSISDN i delu teksta.</p>

<form method="get" class="row g-2 align-items-end mb-3">
<div class="col-auto">
<label class="form-label mb-0 small">Od</label>
<input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from']) ?>">
</div>
<div class="col-auto">
<label class="form-label mb-0 small">Do</label>
<input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to']) ?>">
</div>
<div class="col-auto">
<label class="form-label mb-0 small">Mobilni</label>
<input type="text" name="msisdn" class="form-control form-control-sm" placeholder="+38164..." value="<?= htmlspecialchars($filters['msisdn']) ?>">
</div>
<div class="col-md-3">
<label class="form-label mb-0 small">Deo teksta</label>
<input type="text" name="text" class="form-control form-control-sm" placeholder="ažuriranje, MessageId..." value="<?= htmlspecialchars($filters['text']) ?>">
</div>
<div class="col-auto">
<label class="form-label mb-0 small">Kanal</label>
<select name="channel" class="form-select form-select-sm">
<option value="all"<?= $filters['channel'] === 'all' ? ' selected' : '' ?>>Svi</option>
<option value="viber"<?= $filters['channel'] === 'viber' ? ' selected' : '' ?>>Viber</option>
<option value="sms"<?= $filters['channel'] === 'sms' ? ' selected' : '' ?>>SMS</option>
</select>
</div>
<div class="col-auto">
<label class="form-label mb-0 small">Status</label>
<select name="status" class="form-select form-select-sm">
<option value="all"<?= $filters['status'] === 'all' ? ' selected' : '' ?>>Svi</option>
<option value="ok"<?= $filters['status'] === 'ok' ? ' selected' : '' ?>>ok</option>
<option value="error"<?= $filters['status'] === 'error' ? ' selected' : '' ?>>error</option>
</select>
</div>
<div class="col-auto">
<button type="submit" class="btn btn-sm btn-primary">Pretraži</button>
<a href="logovi.php" class="btn btn-sm btn-outline-secondary">Reset</a>
</div>
</form>

<?php if ($error): ?>
<div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<p class="small text-muted">Pronađeno: <strong><?= (int)$total ?></strong><?php if ($total > 0): ?> — prikazano <strong><?= (int)$fromRow ?></strong>–<strong><?= (int)$toRow ?></strong> (po 100)<?php endif; ?></p>

<div class="table-responsive">
<table class="table table-sm table-striped table-bordered align-middle">
<thead class="table-dark">
<tr>
<th>ID</th>
<th>Vreme</th>
<th>Kanal</th>
<th>Endpoint</th>
<th>MSISDN</th>
<th>MessageId</th>
<th>Tekst</th>
<th>HTTP</th>
<th>Status</th>
<th></th>
</tr>
</thead>
<tbody>
<?php if (count($rows) === 0): ?>
<tr><td colspan="10" class="text-muted">Nema rezultata za zadate filtere.</td></tr>
<?php else: ?>
<?php foreach ($rows as $row): ?>
<?php $displayText = logoviResolveDisplayText($row, $templatesByViberId); ?>
<tr>
<td><?= (int)$row['id'] ?></td>
<td class="text-nowrap small"><?= htmlspecialchars($row['created_at']) ?></td>
<td><?= htmlspecialchars($row['channel']) ?></td>
<td class="small"><code><?= htmlspecialchars($row['endpoint']) ?></code></td>
<td class="text-nowrap"><?= htmlspecialchars($row['msisdn'] ?? '') ?></td>
<td class="small"><?= htmlspecialchars($row['message_id'] ?? '') ?></td>
<td class="msg-preview small" title="<?= htmlspecialchars($displayText) ?>"><?= htmlspecialchars($displayText) ?></td>
<td><?= htmlspecialchars((string)($row['http_code'] ?? '')) ?></td>
<td>
<?php if (($row['status'] ?? '') === 'error'): ?>
<span class="badge text-bg-danger">error</span>
<?php else: ?>
<span class="badge text-bg-success">ok</span>
<?php endif; ?>
</td>
<td class="text-nowrap">
<a class="btn btn-sm btn-outline-primary" href="?<?= htmlspecialchars(logoviQuery($filters, array('id' => $row['id']))) ?>#detalj">Detalj</a>
<form method="post" action="?<?= htmlspecialchars(logoviQuery($filters)) ?>#provera" class="d-inline">
<input type="hidden" name="action" value="provera">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<button type="submit" class="btn btn-sm btn-outline-secondary"<?= trim((string)($row['message_id'] ?? '')) === '' ? ' disabled' : '' ?>>Provera</button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mb-3" aria-label="Stranice logova">
<ul class="pagination pagination-sm mb-0">
<li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
<?php if ($page <= 1): ?>
<span class="page-link">Prethodna</span>
<?php else: ?>
<a class="page-link" href="?<?= htmlspecialchars(logoviQuery($filters, array('page' => $page - 1))) ?>">Prethodna</a>
<?php endif; ?>
</li>
<?php foreach (logoviPageList($page, $totalPages) as $p): ?>
<?php if ($p === '...'): ?>
<li class="page-item disabled"><span class="page-link">…</span></li>
<?php else: ?>
<li class="page-item<?= $p === $page ? ' active' : '' ?>">
<a class="page-link" href="?<?= htmlspecialchars(logoviQuery($filters, array('page' => $p))) ?>"><?= (int)$p ?></a>
</li>
<?php endif; ?>
<?php endforeach; ?>
<li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
<?php if ($page >= $totalPages): ?>
<span class="page-link">Sledeća</span>
<?php else: ?>
<a class="page-link" href="?<?= htmlspecialchars(logoviQuery($filters, array('page' => $page + 1))) ?>">Sledeća</a>
<?php endif; ?>
</li>
</ul>
</nav>
<?php endif; ?>

<?php if ($provera): ?>
<div class="card mt-3 mb-4" id="provera">
<div class="card-header d-flex justify-content-between">
<span>Provera statusa<?= isset($provera['message_id']) ? ' — MessageId ' . htmlspecialchars($provera['message_id']) : '' ?></span>
</div>
<div class="card-body">
<?php if (!empty($provera['error'])): ?>
<div class="alert alert-danger py-2 mb-2"><?= htmlspecialchars($provera['error']) ?></div>
<?php endif; ?>
<?php if (!empty($provera['url'])): ?>
<p class="small mb-1"><strong>Endpoint:</strong> <code><?= htmlspecialchars($provera['url']) ?></code></p>
<p class="small mb-2"><strong>HTTP:</strong> <?= htmlspecialchars((string)$provera['http_code']) ?><?php if (!empty($provera['channel'])): ?> — <?= htmlspecialchars($provera['channel']) ?> / <?= htmlspecialchars($provera['connection']) ?><?php endif; ?></p>
<?php endif; ?>
<?php if (!empty($provera['statuses'])): ?>
<div class="mb-3">
<?php foreach ($provera['statuses'] as $st): ?>
<div class="mb-1">
<span class="badge <?= logoviDeliveryStatusBadgeClass($st['label']) ?>"><?= htmlspecialchars($st['label']) ?></span>
<?php if ($st['phone'] !== ''): ?>
<span class="small text-muted ms-1"><?= htmlspecialchars((string)$st['phone']) ?></span>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($provera['response'] !== ''): ?>
<label class="form-label small fw-bold">Response</label>
<pre class="detail-pre bg-light border p-2 rounded"><?= htmlspecialchars($provera['response']) ?></pre>
<?php endif; ?>
<?php if ($provera['payload'] !== ''): ?>
<label class="form-label small fw-bold">Request</label>
<pre class="detail-pre bg-light border p-2 rounded"><?= htmlspecialchars($provera['payload']) ?></pre>
<?php endif; ?>
</div>
</div>
<?php endif; ?>

<?php if ($detail): ?>
<div class="card mt-3 mb-5" id="detalj">
<div class="card-header d-flex justify-content-between">
<span>Detalj #<?= (int)$detail['id'] ?> — <?= htmlspecialchars($detail['created_at']) ?></span>
<a href="?<?= htmlspecialchars(logoviQuery($filters)) ?>" class="btn btn-sm btn-outline-secondary">Zatvori</a>
</div>
<div class="card-body">
<div class="row mb-2">
<div class="col-md-3"><strong>Kanal:</strong> <?= htmlspecialchars($detail['channel']) ?></div>
<div class="col-md-3"><strong>Konekcija:</strong> <?= htmlspecialchars($detail['connection_type'] ?? '') ?></div>
<div class="col-md-3"><strong>MSISDN:</strong> <?= htmlspecialchars($detail['msisdn'] ?? '') ?></div>
<div class="col-md-3"><strong>HTTP:</strong> <?= htmlspecialchars((string)($detail['http_code'] ?? '')) ?> / <?= htmlspecialchars($detail['status']) ?></div>
</div>
<?php if (!empty($detail['error_title'])): ?>
<div class="alert alert-danger py-2"><?= htmlspecialchars($detail['error_title']) ?></div>
<?php endif; ?>
<label class="form-label small fw-bold">MessageText</label>
<pre class="detail-pre bg-light border p-2 rounded"><?= htmlspecialchars(logoviResolveDisplayText($detail, $templatesByViberId)) ?></pre>
<label class="form-label small fw-bold">Request</label>
<pre class="detail-pre bg-light border p-2 rounded"><?= htmlspecialchars($detail['request_body'] ?? '') ?></pre>
<label class="form-label small fw-bold">Response</label>
<pre class="detail-pre bg-light border p-2 rounded"><?= htmlspecialchars($detail['response_body'] ?? '') ?></pre>
</div>
</div>
<?php endif; ?>
</div>
</body>
</html>
