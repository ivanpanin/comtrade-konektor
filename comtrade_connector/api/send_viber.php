<?php

	$logFile = "/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt";
	$connectTimeout = 10;
	$requestTimeout = 60;

	require_once("../../includes/all.php");
	require_once __DIR__ . '/request_logger.php';

	if (!defined('USE_VPN_CONNECTION_TO_COMTRADE')) {
		define('USE_VPN_CONNECTION_TO_COMTRADE', false);
	}

	if(USE_VPN_CONNECTION_TO_COMTRADE) {
		$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";
		$connectionType = "VPN";
	} else {
		$url = "https://publicbulk.comtrade.com/ViberCT/ReceivingService.svc/json/Send";
		$connectionType = "PUBLIC";
	}

	if(function_exists('mb_internal_encoding')) {
		mb_internal_encoding('UTF-8');
	}

	function extractMessageTextFromViberJson($request) {
		$msgTypePos = strpos($request, '"MessageType"');
		if($msgTypePos === false) return null;
		$fieldPos = strpos($request, '"MessageText"');
		if($fieldPos === false) return null;
		$valueStart = strpos($request, '"', strpos($request, ':', $fieldPos)) + 1;
		$beforeMsgType = substr($request, 0, $msgTypePos);
		$commaPos = strrpos($beforeMsgType, ',');
		if($commaPos === false) return null;
		$valueEnd = strrpos(substr($beforeMsgType, 0, $commaPos), '"');
		if($valueEnd === false || $valueEnd < $valueStart) return null;
		return substr($request, $valueStart, $valueEnd - $valueStart);
	}

	function rebuildViberRequestJson($request, $messageText) {
		$msgTypePos = strpos($request, '"MessageType"');
		if($msgTypePos === false) return $request;
		$fieldPos = strpos($request, '"MessageText"');
		if($fieldPos === false) return $request;
		$colonPos = strpos($request, ':', $fieldPos);
		$beforeMsgType = substr($request, 0, $msgTypePos);
		$commaPos = strrpos($beforeMsgType, ',');
		if($commaPos === false) return $request;
		$valueEnd = strrpos(substr($beforeMsgType, 0, $commaPos), '"');
		if($valueEnd === false) return $request;

		return substr($request, 0, $colonPos + 1) . json_encode($messageText, JSON_UNESCAPED_UNICODE) . substr($request, $valueEnd + 1);
	}

	function viberReportError($httpCode, $title, $details = array()) {
		global $logFile, $connectionType, $request, $messageText, $result;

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
			'channel' => 'viber',
			'endpoint' => basename(__FILE__),
			'connection_type' => isset($connectionType) ? $connectionType : null,
			'message_text' => isset($messageText) ? $messageText : null,
			'request_body' => isset($request) ? $request : '',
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

	$request = file_get_contents('php://input');
	$request = preg_replace('/^\xEF\xBB\xBF/', '', $request);
	$request = decodeOracleBody($request);
	$request = str_replace("#12#", "+", $request);
	$getMessageText = isset($_REQUEST['MessageText']) ? $_REQUEST['MessageText'] : '';
	$receiveRequestTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA ZAHTEVA GET MessageText: " . $getMessageText . "\n", FILE_APPEND);
	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA ZAHTEVA POST: " . $request . "\n", FILE_APPEND);

	if($request == "") {
		viberReportError(400, "ERROR: Prazan POST request!", array());
	}

	$jsonDecoded = json_decode($request);
	if($jsonDecoded === null && json_last_error() !== JSON_ERROR_NONE) {
		viberReportError(400, "ERROR: Nevalidan JSON u POST body", array(
			'jsonError' => json_last_error_msg(),
			'request' => $request
		));
	}

	$postMessageText = extractMessageTextFromViberJson($request);
	$messageText = "";

	if($getMessageText !== "") {
		$messageText = xxxdec($getMessageText);
	} elseif($postMessageText !== null && $postMessageText !== "" && $postMessageText !== '{MESSAGETEXT}') {
		$messageText = xxxdec($postMessageText);
	}

	if($messageText !== "") {
		$messageText = rawurldecode($messageText);
		$messageText = str_replace("~", "\n", $messageText);
		$messageText = str_replace(array("\\r\\n", "\\n", "\\r"), "\n", $messageText);
		file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA MessageText hex: " . bin2hex($messageText) . "\n", FILE_APPEND);
		$request = rebuildViberRequestJson($request, $messageText);
	}

	$sendTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$sendTime] VREME SLANJA konekcija: $connectionType, URL: $url\n", FILE_APPEND);
	file_put_contents($logFile, "[$sendTime] VREME SLANJA MessageText hex: " . bin2hex($messageText) . "\n", FILE_APPEND);
	file_put_contents($logFile, "[$sendTime] VREME SLANJA MessageText: " . $messageText . "\n", FILE_APPEND);
	file_put_contents($logFile, "[$sendTime] VREME SLANJA: " . $request . "\n", FILE_APPEND);

	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLINFO_HEADER_OUT, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $request);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
	curl_setopt($ch, CURLOPT_TIMEOUT, $requestTimeout);
	 
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-Type: application/json; charset=utf-8',
		'Content-Length: ' . strlen($request))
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
		viberReportError(502, "CURL ERROR", array(
			'errno' => $errno,
			'error' => $error,
			'httpCode' => $httpCode,
			'url' => $url,
			'request' => $request,
			'requestHeader' => $requestHeader
		));
	}

	if($httpCode >= 400) {
		viberReportError($httpCode, "HTTP ERROR $httpCode", array(
			'url' => $url,
			'request' => $request,
			'requestHeader' => $requestHeader,
			'response' => $result !== "" ? $result : "(prazan odgovor)"
		));
	}

	if($result == "") {
		viberReportError(502, "ERROR: Prazan odgovor od upstream servisa", array(
			'httpCode' => $httpCode,
			'url' => $url,
			'request' => $request
		));
	}

	connectorLogRequest(array(
		'channel' => 'viber',
		'endpoint' => basename(__FILE__),
		'connection_type' => $connectionType,
		'message_text' => isset($messageText) ? $messageText : null,
		'request_body' => $request,
		'response_body' => is_string($result) ? $result : '',
		'http_code' => $httpCode,
		'status' => 'ok',
	));
				
echo $result;

?>
