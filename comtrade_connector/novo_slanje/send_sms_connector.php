<?php

	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/SendBulkSMSWithPriority";

	$payload = file_get_contents('php://input'); 
	$payload  = str_replace("#13#", "\\\"", $payload);
	$payload  = str_replace("#12#", "+", $payload);
	$payload  = str_replace("#14#", "&", $payload);

	file_put_contents("/usr/local/logs/sms-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . preg_replace('/\\\\,/', ',', $payload) . "\n", FILE_APPEND);

	$resp = array(); 
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLINFO_HEADER_OUT, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, preg_replace('/\\\\,/', ',', $payload));
				 
	// Set HTTP Header for POST request 
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-Type: application/json',
		'Content-Length: ' . strlen(preg_replace('/\\\\,/', ',', $payload)))
	);
	$result = curl_exec($ch);
	$error = curl_error($ch);
	
	curl_close($ch);
	file_put_contents("/usr/local/logs/sms-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . $result . "\n", FILE_APPEND);

	if($result === false || $result == "") {
		error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . $error);
		file_put_contents("/usr/local/logs/sms-slanje-" . date("Ymd") . ".txt", "ERROR: " . date("H:i:s", time()) . ": " . $error. "\n", FILE_APPEND);

		die("CURL ERROR");
	}
				
	echo $result;
?>