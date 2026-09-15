<?php

	$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";

	$connectTimeout = 10;
	$requestTimeout = 60;

	require_once("../includes/all.php");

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

	$messageText = '{"UserCredentials":
    {"Password":"portal_p@55w0rd","UserName":"opportunitybanka"},
"ViberMessages": [
        {
            "MessageId": 123138,
            "MSISDN": "381641478878",
            "Display": "Opportunity banka",
            "Validity": 600,
            "MessageType": 1702,
            "Tag": "Tag",
            "Label": "transaction",
            "Priority": 69,
            "TemplateId": "6536badd-d672-4ae8-9615-10a47709aca9",
            "TemplateLang": "sr",
            "CustomTemplateParams": {
                "hv1": "123123123123123"
            }
        }
    ] 
}';

/*	$messageText = '{"UserCredentials":
    {"Password":"portal_p@55w0rd","UserName":"opportunitybanka"},
"ViberMessages":[{
"Display":"Opportunity banka",
"MSISDN":"+381641478878",
"MessageId":"123135",
"MessageType":"1702",
"Tag":"Tag",
"TemplateId":"e28f1a85-8c70-46a5-8dca-22cc002db2ed", 
"TemplateLang":"sr", 
"CustomTemplateParams":{},
"Validity":"600",
"Priority":69,
"Label": "transaction"
}]}';*/


echo $url ."\n";

	$request = $messageText;
echo $request ."\n";

	$sendTime = date("Y-m-d H:i:s");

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
	echo($result . "\n");

	if($result === false || $result == "") {
		$errorMsg = $error ? $error : "Prazan odgovor (HTTP $httpCode)";
		echo $errorMsg  . "\n";
		error_log($_SERVER["SCRIPT_FILENAME"] . " Error on line " . __LINE__ . ": CURL ERROR - errno=$errno, http=$httpCode, $errorMsg");
		// file_put_contents($logFile, "[$receiveTime] GRESKA: errno=$errno, http=$httpCode, $errorMsg\n", FILE_APPEND);
		die("CURL ERROR: " . $errorMsg);
	}

	if($httpCode >= 400) {
		error_log($_SERVER["SCRIPT_FILENAME"] . " Error on line " . __LINE__ . ": HTTP ERROR - http=$httpCode, response=$result");
		// file_put_contents($logFile, "[$receiveTime] GRESKA: HTTP $httpCode, odgovor: $result\n", FILE_APPEND);
		die("HTTP ERROR: $httpCode");
	}
				

?>
