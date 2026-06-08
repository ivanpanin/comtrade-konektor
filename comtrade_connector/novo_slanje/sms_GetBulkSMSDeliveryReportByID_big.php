<?php

	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/GetBulkSMSDeliveryReportByID";
	
	$payload = file_get_contents('php://input'); 
	
	file_put_contents("/usr/local/logs/sms_GetBulkSMSDeliveryReportByID_big-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);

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

	if($result === false || $result == "") {
		error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
		die("CURL ERROR");
	}

	$result= strtr($result, [
	    '"Delivered": null,' => '',
	    '"MessageId"' => '"m"',
	    '"PhoneTo"' => '"p"',
	    '"Status"' => '"s"'
	]);
	$data = json_decode($result, true);
	$data['GetBulkSMSDeliveryReportByIDResult'] = array_map(function($item) {
	    unset($item['Delivered']);
	    unset($item['p']);
	    return $item;
	}, $data['GetBulkSMSDeliveryReportByIDResult']);
	$result = json_encode($data);

	file_put_contents("/usr/local/logs/sms_GetBulkSMSDeliveryReportByID_big-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);
			
	echo $result;



//	$data = json_decode(file_get_contents('php://input'), true);
//	print_r($data);
//echo $data["code"];

?>