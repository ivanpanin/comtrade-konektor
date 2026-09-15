<?php

	$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";
	$logFile = "/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt";
	$connectTimeout = 10;
	$requestTimeout = 60;

	require_once("../../includes/all.php");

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

	$request = file_get_contents('php://input');
	$request = preg_replace('/^\xEF\xBB\xBF/', '', $request);
	$request = decodeOracleBody($request);
	$getMessageText = isset($_REQUEST['MessageText']) ? $_REQUEST['MessageText'] : '';
	$receiveRequestTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA ZAHTEVA GET MessageText: " . $getMessageText . "\n", FILE_APPEND);
	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA ZAHTEVA POST: " . $request . "\n", FILE_APPEND);

	if($request == "") {
		$errorTime = date("Y-m-d H:i:s");
		file_put_contents("/usr/local/logs/viber-test-slanje-greska", "[$errorTime] VREME PRIJEMA ZAHTEVA: GRESKA - prazan POST body\n", FILE_APPEND);
		die("ERROR: Prazan POST request!");
	}

	$postMessageText = extractMessageTextFromViberJson($request);
	$messageText = "";

	if($getMessageText !== "") {
		$messageText = str_replace("~", "\n", xxxdec($getMessageText));
	} elseif($postMessageText !== null && $postMessageText !== "" && $postMessageText !== '{MESSAGETEXT}') {
		$messageText = str_replace("~", "\n", xxxdec($postMessageText));
	}

	if($messageText === "") {
		$errorTime = date("Y-m-d H:i:s");
		file_put_contents("/usr/local/logs/viber-test-slanje-greska", "[$errorTime] VREME PRIJEMA ZAHTEVA: GRESKA - prazna poruka (GET MessageText ili POST MessageText): " . $request . "\n", FILE_APPEND);
		die("ERROR: Prazna poruka! Posaljite MessageText u GET parametru ili u POST JSON body.");
	}

	file_put_contents($logFile, "[$receiveRequestTime] VREME PRIJEMA MessageText hex: " . bin2hex($messageText) . "\n", FILE_APPEND);
	$request = rebuildViberRequestJson($request, $messageText);

	$sendTime = date("Y-m-d H:i:s");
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
	curl_close($ch);

	$receiveTime = date("Y-m-d H:i:s");
	file_put_contents($logFile, "[$receiveTime] VREME PRIJEMA: " . $result . "\n", FILE_APPEND);

	if($result === false || $result == "") {
		$errorMsg = $error ? $error : "Prazan odgovor (HTTP $httpCode)";
		error_log($_SERVER["SCRIPT_FILENAME"] . " Error on line " . __LINE__ . ": CURL ERROR - errno=$errno, http=$httpCode, $errorMsg");
		file_put_contents($logFile, "[$receiveTime] GRESKA: errno=$errno, http=$httpCode, $errorMsg\n", FILE_APPEND);
		die("CURL ERROR: " . $errorMsg);
	}

	if($httpCode >= 400) {
		error_log($_SERVER["SCRIPT_FILENAME"] . " Error on line " . __LINE__ . ": HTTP ERROR - http=$httpCode, response=$result");
		file_put_contents($logFile, "[$receiveTime] GRESKA: HTTP $httpCode, odgovor: $result\n", FILE_APPEND);
		die("HTTP ERROR: $httpCode");
	}
				
echo $result;

?>
