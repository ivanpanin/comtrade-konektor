<?php
/**
 * Read-only SQLite connection for admin log search.
 * Same DB file as api/request_logger.php
 */

function adminLogsDbPath() {
	return dirname(dirname(__DIR__)) . '/data/comtrade_connector.sqlite';
}

function adminLogsPdo() {
	static $pdo = null;
	if ($pdo instanceof PDO) {
		return $pdo;
	}

	$path = adminLogsDbPath();
	if (!file_exists($path)) {
		return null;
	}

	$pdo = new PDO('sqlite:' . $path, null, null, array(
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	));
	return $pdo;
}

/**
 * @return array{rows: array, total: int, error: string|null}
 */
function adminLogsSearch(array $filters) {
	$pdo = adminLogsPdo();
	if ($pdo === null) {
		return array(
			'rows' => array(),
			'total' => 0,
			'error' => 'SQLite baza jos ne postoji (' . adminLogsDbPath() . '). Pojaviće se posle prvog uspesnog logovanja iz API-ja.',
		);
	}

	$where = array('1=1');
	$params = array();

	$dateFrom = isset($filters['date_from']) ? trim($filters['date_from']) : '';
	$dateTo = isset($filters['date_to']) ? trim($filters['date_to']) : '';
	$msisdn = isset($filters['msisdn']) ? trim($filters['msisdn']) : '';
	$text = isset($filters['text']) ? trim($filters['text']) : '';
	$channel = isset($filters['channel']) ? trim($filters['channel']) : '';
	$status = isset($filters['status']) ? trim($filters['status']) : '';

	if ($dateFrom !== '') {
		$where[] = 'created_at >= :date_from';
		$params[':date_from'] = $dateFrom . ' 00:00:00';
	}
	if ($dateTo !== '') {
		$where[] = 'created_at <= :date_to';
		$params[':date_to'] = $dateTo . ' 23:59:59';
	}
	if ($msisdn !== '') {
		$where[] = 'msisdn LIKE :msisdn';
		$params[':msisdn'] = '%' . $msisdn . '%';
	}
	if ($text !== '') {
		$where[] = '(message_text LIKE :text OR request_body LIKE :text OR response_body LIKE :text OR message_id LIKE :text)';
		$params[':text'] = '%' . $text . '%';
	}
	if ($channel !== '' && $channel !== 'all') {
		$where[] = 'channel = :channel';
		$params[':channel'] = $channel;
	}
	if ($status !== '' && $status !== 'all') {
		$where[] = 'status = :status';
		$params[':status'] = $status;
	}

	$whereSql = implode(' AND ', $where);
	$limit = isset($filters['limit']) ? max(1, min(500, (int)$filters['limit'])) : 100;
	$offset = isset($filters['offset']) ? max(0, (int)$filters['offset']) : 0;

	try {
		$countStmt = $pdo->prepare("SELECT COUNT(*) FROM request_logs WHERE $whereSql");
		$countStmt->execute($params);
		$total = (int)$countStmt->fetchColumn();

		$sql = "SELECT id, created_at, channel, endpoint, connection_type, msisdn, message_id,
				message_text, request_body, http_code, status, error_title, duration_ms,
				substr(request_body, 1, 200) AS request_preview,
				substr(response_body, 1, 200) AS response_preview
			FROM request_logs
			WHERE $whereSql
			ORDER BY id DESC
			LIMIT $limit OFFSET $offset";
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		return array('rows' => $rows, 'total' => $total, 'error' => null);
	} catch (Exception $e) {
		return array('rows' => array(), 'total' => 0, 'error' => $e->getMessage());
	}
}

function adminLogsGetById($id) {
	$pdo = adminLogsPdo();
	if ($pdo === null) {
		return null;
	}
	$stmt = $pdo->prepare('SELECT * FROM request_logs WHERE id = :id');
	$stmt->execute(array(':id' => (int)$id));
	$row = $stmt->fetch();
	return $row ? $row : null;
}

/**
 * Broj upita po PHP endpointu u intervalu (ok / error / ukupno).
 *
 * @return array{rows: array, totals: array, matrix: array, error: string|null}
 */
function adminLogsReport(array $filters) {
	$pdo = adminLogsPdo();
	$emptyReport = array(
		'rows' => array(),
		'messages' => array(),
		'totals' => array('total' => 0, 'ok' => 0, 'error' => 0),
		'matrix' => array(),
		'error' => null,
	);

	if ($pdo === null) {
		$emptyReport['error'] = 'SQLite baza jos ne postoji (' . adminLogsDbPath() . ').';
		return $emptyReport;
	}

	$dateFrom = isset($filters['date_from']) ? trim($filters['date_from']) : '';
	$dateTo = isset($filters['date_to']) ? trim($filters['date_to']) : '';
	$endpointFilter = isset($filters['endpoint']) ? trim($filters['endpoint']) : '';
	$statusFilter = isset($filters['status']) ? trim($filters['status']) : '';
	if ($statusFilter !== 'error') {
		$statusFilter = '';
	}
	$matrixFilter = isset($filters['matrix']) ? trim($filters['matrix']) : '';
	$params = array();
	$where = array('1=1');

	if ($dateFrom !== '') {
		$where[] = 'created_at >= :date_from';
		$params[':date_from'] = $dateFrom . ' 00:00:00';
	}
	if ($dateTo !== '') {
		$where[] = 'created_at <= :date_to';
		$params[':date_to'] = $dateTo . ' 23:59:59';
	}

	$whereSql = implode(' AND ', $where);

	try {
		$sql = "SELECT
				endpoint,
				channel,
				COALESCE(NULLIF(TRIM(connection_type), ''), '?') AS connection_type,
				SUM(CASE WHEN status = 'ok' THEN 1 ELSE 0 END) AS ok_count,
				SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS error_count,
				COUNT(*) AS total_count
			FROM request_logs
			WHERE $whereSql
			GROUP BY endpoint, channel, COALESCE(NULLIF(TRIM(connection_type), ''), '?')
			ORDER BY total_count DESC, endpoint ASC";
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		$totals = array('total' => 0, 'ok' => 0, 'error' => 0);
		foreach ($rows as $row) {
			$totals['total'] += (int)$row['total_count'];
			$totals['ok'] += (int)$row['ok_count'];
			$totals['error'] += (int)$row['error_count'];
		}

		// Matrica: kanal × konekcija (PUBLIC/VPN) — fokus na send_*
		$matrixKeys = array(
			'viber|VPN' => array('label' => 'Viber VPN', 'endpoints' => array('send_viber_vpn.php'), 'total' => 0, 'ok' => 0, 'error' => 0),
			'viber|PUBLIC' => array('label' => 'Viber PUBLIC', 'endpoints' => array('send_viber_public.php', 'send_viber.php'), 'total' => 0, 'ok' => 0, 'error' => 0),
			'sms|VPN' => array('label' => 'SMS VPN', 'endpoints' => array('send_sms_vpn.php'), 'total' => 0, 'ok' => 0, 'error' => 0),
			'sms|PUBLIC' => array('label' => 'SMS PUBLIC', 'endpoints' => array('send_sms_public.php', 'send_sms.php'), 'total' => 0, 'ok' => 0, 'error' => 0),
		);

		foreach ($rows as $row) {
			$ch = strtolower((string)$row['channel']);
			$conn = strtoupper((string)$row['connection_type']);
			$ep = (string)$row['endpoint'];
			$key = $ch . '|' . $conn;

			// Ako connection_type nije setovan, pokušaj iz imena fajla
			if (!isset($matrixKeys[$key])) {
				if (stripos($ep, '_vpn') !== false) {
					$conn = 'VPN';
				} elseif (stripos($ep, '_public') !== false || $ep === 'send_viber.php' || $ep === 'send_sms.php') {
					$conn = 'PUBLIC';
				}
				$key = $ch . '|' . $conn;
			}

			if (!isset($matrixKeys[$key])) {
				continue;
			}
			// samo send_* (ne status provere)
			if (stripos($ep, 'send_') !== 0) {
				continue;
			}

			$matrixKeys[$key]['total'] += (int)$row['total_count'];
			$matrixKeys[$key]['ok'] += (int)$row['ok_count'];
			$matrixKeys[$key]['error'] += (int)$row['error_count'];
		}

		// Lista poruka: send_* po defaultu; klik na broj grešaka → status=error (svi endpointi)
		$msgWhere = $whereSql;
		$msgParams = $params;
		if ($statusFilter === 'error') {
			$msgWhere .= " AND status = 'error'";
		} else {
			$msgWhere .= " AND endpoint LIKE 'send_%'";
		}
		if ($endpointFilter !== '') {
			$msgWhere .= ' AND endpoint = :endpoint';
			$msgParams[':endpoint'] = $endpointFilter;
		}
		$matrixEndpoints = array(
			'viber|VPN' => array('send_viber_vpn.php'),
			'viber|PUBLIC' => array('send_viber_public.php', 'send_viber.php'),
			'sms|VPN' => array('send_sms_vpn.php'),
			'sms|PUBLIC' => array('send_sms_public.php', 'send_sms.php'),
		);
		if ($matrixFilter !== '' && isset($matrixEndpoints[$matrixFilter])) {
			$in = array();
			foreach ($matrixEndpoints[$matrixFilter] as $i => $ep) {
				$key = ':matrix_ep' . $i;
				$in[] = $key;
				$msgParams[$key] = $ep;
			}
			$msgWhere .= ' AND endpoint IN (' . implode(', ', $in) . ')';
		}
		$msgSql = "SELECT id, created_at, channel, endpoint, connection_type,
				msisdn, message_id, status, http_code, error_title,
				substr(message_text, 1, 200) AS message_preview,
				substr(response_body, 1, 400) AS response_preview
			FROM request_logs
			WHERE $msgWhere
			ORDER BY id DESC
			LIMIT 2000";
		$msgStmt = $pdo->prepare($msgSql);
		$msgStmt->execute($msgParams);
		$messages = $msgStmt->fetchAll();

		return array(
			'rows' => $rows,
			'messages' => $messages,
			'totals' => $totals,
			'matrix' => $matrixKeys,
			'endpoint' => $endpointFilter,
			'error' => null,
		);
	} catch (Exception $e) {
		$emptyReport['error'] = $e->getMessage();
		return $emptyReport;
	}
}
