<?php
/**
 * SQLite request logger for connector API endpoints.
 * Include once, then call connectorLogRequest() at the end of each send/status call.
 *
 * DB path: {project}/data/comtrade_connector.sqlite (auto-created).
 * Na serveru PHP user (nobody) mora imati write na taj folder.
 * Does not replace file logs — use alongside existing file_put_contents.
 */

function connectorLogDbPath() {
	return dirname(__DIR__) . '/data/comtrade_connector.sqlite';
}

function connectorLogPdo() {
	static $pdo = null;
	if ($pdo instanceof PDO) {
		return $pdo;
	}

	$dbPath = connectorLogDbPath();
	$dir = dirname($dbPath);
	if (!is_dir($dir)) {
		@mkdir($dir, 0755, true);
	}

	$pdo = new PDO('sqlite:' . $dbPath, null, null, array(
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	));
	$pdo->exec('PRAGMA journal_mode=WAL');
	$pdo->exec('PRAGMA synchronous=NORMAL');

	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS request_logs (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			created_at TEXT NOT NULL,
			channel TEXT NOT NULL,
			endpoint TEXT NOT NULL,
			connection_type TEXT,
			msisdn TEXT,
			message_id TEXT,
			message_text TEXT,
			request_body TEXT,
			response_body TEXT,
			http_code INTEGER,
			status TEXT NOT NULL,
			error_title TEXT,
			duration_ms INTEGER
		)'
	);
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_request_logs_created ON request_logs(created_at)');
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_request_logs_msisdn ON request_logs(msisdn)');
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_request_logs_channel ON request_logs(channel)');
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_request_logs_status ON request_logs(status)');

	return $pdo;
}

/**
 * Extract searchable fields from JSON body (Viber / SMS shapes).
 */
function connectorLogExtractFields($jsonBody) {
	$out = array(
		'msisdn' => null,
		'message_id' => null,
		'message_text' => null,
	);
	if ($jsonBody === null || $jsonBody === '') {
		return $out;
	}

	$data = is_string($jsonBody) ? json_decode($jsonBody, true) : $jsonBody;
	if (!is_array($data)) {
		return $out;
	}

	// Viber: ViberMessages[0]
	if (!empty($data['ViberMessages'][0]) && is_array($data['ViberMessages'][0])) {
		$m = $data['ViberMessages'][0];
		$out['msisdn'] = isset($m['MSISDN']) ? (string)$m['MSISDN'] : null;
		$out['message_id'] = isset($m['MessageId']) ? (string)$m['MessageId'] : null;
		$out['message_text'] = isset($m['MessageText']) ? (string)$m['MessageText'] : null;
		return $out;
	}

	// SMS: SMSMessages[0] + MessageAddressList[0]
	if (!empty($data['SMSMessages'][0]) && is_array($data['SMSMessages'][0])) {
		$m = $data['SMSMessages'][0];
		$out['message_text'] = isset($m['Message']) ? (string)$m['Message'] : (isset($m['MessageText']) ? (string)$m['MessageText'] : null);
		if (!empty($m['MessageAddressList'][0]) && is_array($m['MessageAddressList'][0])) {
			$a = $m['MessageAddressList'][0];
			$out['msisdn'] = isset($a['PhoneTo']) ? (string)$a['PhoneTo'] : null;
			$out['message_id'] = isset($a['MessageId']) ? (string)$a['MessageId'] : null;
		}
		if ($out['msisdn'] === null && isset($m['MSISDN'])) {
			$out['msisdn'] = (string)$m['MSISDN'];
		}
		return $out;
	}

	// SMS: Messages[0] or top-level
	if (!empty($data['Messages'][0]) && is_array($data['Messages'][0])) {
		$m = $data['Messages'][0];
		$out['msisdn'] = isset($m['MSISDN']) ? (string)$m['MSISDN'] : (isset($m['Destination']) ? (string)$m['Destination'] : null);
		$out['message_id'] = isset($m['MessageId']) ? (string)$m['MessageId'] : null;
		$out['message_text'] = isset($m['Message']) ? (string)$m['Message'] : (isset($m['MessageText']) ? (string)$m['MessageText'] : null);
		return $out;
	}

	if (isset($data['MSISDN'])) {
		$out['msisdn'] = (string)$data['MSISDN'];
	}
	if (isset($data['MessageId'])) {
		$out['message_id'] = (string)$data['MessageId'];
	}
	if (isset($data['MessageText'])) {
		$out['message_text'] = (string)$data['MessageText'];
	} elseif (isset($data['Message'])) {
		$out['message_text'] = (string)$data['Message'];
	}

	return $out;
}

/**
 * Persist one request/response log row. Never throws to callers — logging must not break send.
 *
 * @param array $fields keys: channel, endpoint, connection_type, msisdn, message_id,
 *   message_text, request_body, response_body, http_code, status, error_title, duration_ms, created_at
 */
function connectorLogRequest(array $fields) {
	try {
		$extracted = connectorLogExtractFields(isset($fields['request_body']) ? $fields['request_body'] : '');
		$msisdn = isset($fields['msisdn']) ? $fields['msisdn'] : $extracted['msisdn'];
		$messageId = isset($fields['message_id']) ? $fields['message_id'] : $extracted['message_id'];
		$messageText = isset($fields['message_text']) ? $fields['message_text'] : $extracted['message_text'];

		// Strip credentials from stored request body (best-effort)
		$requestBody = isset($fields['request_body']) ? (string)$fields['request_body'] : null;
		if ($requestBody !== null) {
			$requestBody = preg_replace(
				'/"Password"\s*:\s*"[^"]*"/i',
				'"Password":"***"',
				$requestBody
			);
		}

		$pdo = connectorLogPdo();
		$stmt = $pdo->prepare(
			'INSERT INTO request_logs (
				created_at, channel, endpoint, connection_type,
				msisdn, message_id, message_text,
				request_body, response_body, http_code, status, error_title, duration_ms
			) VALUES (
				:created_at, :channel, :endpoint, :connection_type,
				:msisdn, :message_id, :message_text,
				:request_body, :response_body, :http_code, :status, :error_title, :duration_ms
			)'
		);
		$stmt->execute(array(
			':created_at' => isset($fields['created_at']) ? $fields['created_at'] : date('Y-m-d H:i:s'),
			':channel' => isset($fields['channel']) ? $fields['channel'] : 'unknown',
			':endpoint' => isset($fields['endpoint']) ? $fields['endpoint'] : basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : ''),
			':connection_type' => isset($fields['connection_type']) ? $fields['connection_type'] : null,
			':msisdn' => $msisdn,
			':message_id' => $messageId,
			':message_text' => $messageText,
			':request_body' => $requestBody,
			':response_body' => isset($fields['response_body']) ? (string)$fields['response_body'] : null,
			':http_code' => isset($fields['http_code']) ? (int)$fields['http_code'] : null,
			':status' => isset($fields['status']) ? $fields['status'] : 'ok',
			':error_title' => isset($fields['error_title']) ? $fields['error_title'] : null,
			':duration_ms' => isset($fields['duration_ms']) ? (int)$fields['duration_ms'] : null,
		));
	} catch (Exception $e) {
		error_log('connectorLogRequest failed: ' . $e->getMessage());
	}
}
