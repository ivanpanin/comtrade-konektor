<?php

	$logFile = "/usr/local/logs/sms-slanje-" . date("Ymd") . ".txt";
	$connectTimeout = 10;
	$requestTimeout = 60;

	require_once("../../includes/all.php");
	require_once __DIR__ . '/request_logger.php';

	if (!defined('USE_VPN_CONNECTION_TO_COMTRADE')) {
		define('USE_VPN_CONNECTION_TO_COMTRADE', false);
	}

	if(USE_VPN_CONNECTION_TO_COMTRADE) {
		$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/SendBulkSMSWithPriority";
		$connectionType = "VPN";
	} else {
		$url = "https://publicbulk.comtrade.com/BulkReceiveWS/BulkSmsRest.svc/json/SendBulkSMSWithPriority";
		$connectionType = "PUBLIC";
	}

	if(function_exists('mb_internal_encoding')) {
		mb_internal_encoding('UTF-8');
	}

	function smsReportError($httpCode, $title, $details = array()) {
		global $logFile, $connectionType, $payload, $result;

		header('Content-Type: text/plain; charset=utf-8');
		http_response_code($httpCode);

		$errorTime = date("Y-m-d H:i:s");
		$logParts = array("[$errorTime] $title");
		foreach($details as $key => $value) {
			$logParts[] = "$key: $value";
		}
		$logLine = implode("\n", $logParts) . "\n";
		file_put_contents($logFile, $logLine, FILE_APPEND);
		error_log($_SERVER["SCRIPT_FILENAME"] . " $title - " . str_replace("\n", " | ", $logLine));

		connectorLogRequest(array(
			'channel' => 'sms',
			'endpoint' => basename(__FILE__),
			'connection_type' => isset($connectionType) ? $connectionType : null,
			'request_body' => isset($payload) ? $payload : (isset($details['request']) ? $details['request'] : ''),
			'response_body' => isset($details['response']) ? $details['response'] : (isset($result) && is_string($result) ? $result : ''),
			'http_code' => $httpCode,
			'status' => 'error',
			'error_title' => $title,
		));

		echo $title . "\n";
		foreach($details as $key => $value) {
			echo "$key: $value\n";
		}
		exit;
	}

	$payload = file_get_contents('php://input');
	$payload = preg_replace('/^\xEF\xBB\xBF/', '', $payload);
	$payload = decodeOracleBody($payload);
	$receiveRequestTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA ZAHTEVA POST: " . $payload . "\n", FILE_APPEND);

	if($payload == "") {
		smsReportError(400, "ERROR: Prazan POST request!", array());
	}

	$jsonDecoded = json_decode($payload);
	if($jsonDecoded === null && json_last_error() !== JSON_ERROR_NONE) {
		smsReportError(400, "ERROR: Nevalidan JSON u POST body", array(
			'jsonError' => json_last_error_msg(),
			'request' => $payload
		));
	}

	$payload = str_replace("#13#", "\\\"", $payload);
	$payload = str_replace("#12#", "+", $payload);
	$payload = str_replace("#14#", "&", $payload);
	$payload = preg_replace('/\\\\,/', ',', $payload);
	$payload = str_replace(array("\\r\\n", "\\n", "\\r"), " ", $payload);
	$payload = str_replace(array("\r", "\n"), "", $payload);

	$sendTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$sendTime] VREME SLANJA konekcija: $connectionType, URL: $url\n", FILE_APPEND);
	file_put_contents($logFile, "[$sendTime] VREME SLANJA: " . $payload . "\n", FILE_APPEND);

	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLINFO_HEADER_OUT, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
	curl_setopt($ch, CURLOPT_TIMEOUT, $requestTimeout);

	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-Type: application/json; charset=utf-8',
		'Content-Length: ' . strlen($payload))
	);
	$result = curl_exec($ch);
	$error = curl_error($ch);
	$errno = curl_errno($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$requestHeader = curl_getinfo($ch, CURLINFO_HEADER_OUT);
	curl_close($ch);

	$receiveTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$receiveTime] VREME PRIJEMA HTTP $httpCode: " . $result . "\n", FILE_APPEND);

	if($result === false) {
		smsReportError(502, "CURL ERROR", array(
			'errno' => $errno,
			'error' => $error,
			'httpCode' => $httpCode,
			'url' => $url,
			'request' => $payload,
			'requestHeader' => $requestHeader
		));
	}

	if($httpCode >= 400) {
		smsReportError($httpCode, "HTTP ERROR $httpCode", array(
			'url' => $url,
			'request' => $payload,
			'requestHeader' => $requestHeader,
			'response' => $result !== "" ? $result : "(prazan odgovor)"
		));
	}

	if($result == "") {
		smsReportError(502, "ERROR: Prazan odgovor od upstream servisa", array(
			'httpCode' => $httpCode,
			'url' => $url,
			'request' => $payload
		));
	}

	connectorLogRequest(array(
		'channel' => 'sms',
		'endpoint' => basename(__FILE__),
		'connection_type' => $connectionType,
		'request_body' => $payload,
		'response_body' => is_string($result) ? $result : '',
		'http_code' => $httpCode,
		'status' => 'ok',
	));

	echo $result;

?>
