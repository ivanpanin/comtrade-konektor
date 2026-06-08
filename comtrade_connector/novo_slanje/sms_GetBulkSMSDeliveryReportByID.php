<?php

	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/GetBulkSMSDeliveryReportByID";
	
	$payload = file_get_contents('php://input'); 
	file_put_contents("/usr/local/logs/sms_GetBulkSMS-". date("Ymd"), date("H:i:s", time()) . ":" . $payload  ."\n", FILE_APPEND);

	// file_put_contents("/usr/local/logs/sms_GetBulkSMSDeliveryReportByID-" . date("Ymd") . ".txt", date('Y-m-d'), date("H:i:s", time()) . ": " . $payload . "\n", FILE_APPEND);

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
				$error = curl_error($ch);

				curl_close($ch);
			file_put_contents("/usr/local/logs/sms_GetBulkSMS-" . date("Ymd"), date("H:i:s", time()) . ": " . $result . "\n", FILE_APPEND);

				if($result === false || $result == "") {
					error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . $error);
					die("CURL ERROR");
				}
				
echo $result;



//	$data = json_decode(file_get_contents('php://input'), true);
//	print_r($data);
//echo $data["code"];

?>