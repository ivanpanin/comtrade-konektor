<?php

	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/SendBulkSMSWithPriority";

	$payload = file_get_contents('php://input'); 
	
	file_put_contents("/usr/local/logs/logs/sms-test-slanje-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);

				$resp = array(); 
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLINFO_HEADER_OUT, true);
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
				 
				// Set HTTP Header for POST request 
				curl_setopt($ch, CURLOPT_HTTPHEADER, array(
					'Content-Type: application/json',
					'Content-Length: ' . strlen($payload))
				);
				$result = curl_exec($ch);
				curl_close($ch);
	file_put_contents("/usr/local/logs/logs/sms-test-slanje-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);

				if($result === false || $result == "") {
					error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
					die("CURL ERROR");
				}
				
echo $result;

?>