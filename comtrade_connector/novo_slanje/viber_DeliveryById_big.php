<?php

	$url ="http://10.201.130.151:8086/Viber/ReceivingService.svc/json/DeliveryById";
	
	$payload = file_get_contents('php://input'); 
	
	file_put_contents("/usr/local/logs/viber_DeliveryById_big-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);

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
	file_put_contents("/usr/local/logs/viber_DeliveryById_big-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);

				if($result === false || $result == "") {
					error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
					die("CURL ERROR");
				}

$result = strtr($result, [
    '"ClickInfo":{"ClickCount":0,"Url":null},' => '',  // <-- dodaj zarez na kraju
    '"Delivered": null,' => '',
    '"MessageId"' => '"m"',
    '"MessageStatus"' => '"ms"',
    '"Status"' => '"s"',
    '"SubStatus"' => '"ss"'
]);

$data = json_decode($result, true);

if ($data === null) {
    error_log("JSON decode failed: " . json_last_error_msg());
    die("JSON ERROR");
}

$data['ViberMessageResponses'] = array_map(function($item) {
    unset($item['Delivered'], $item['MSISDN']);
    return $item;
}, $data['ViberMessageResponses']);

$result = json_encode($data);

	file_put_contents("/usr/local/logs/viber_DeliveryById_big-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);		
echo $result;



//	$data = json_decode(file_get_contents('php://input'), true);
//	print_r($data);
//echo $data["code"];

?>