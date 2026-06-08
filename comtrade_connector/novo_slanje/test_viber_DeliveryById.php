<?php

	$url ="http://10.201.130.151:8086/Viber/ReceivingService.svc/json/DeliveryById";
	
	$payload = '{"UserCredentials":
    {"Password":"portal_p@55w0rd","UserName":"opportunitybanka"},
  "IDList":[91833664150,91833664202]
  }
';
	
// 	file_put_contents("/usr/local/logs/viber_DeliveryById-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);
echo $url . "\n";
echo $payload . "\n";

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
//	file_put_contents("/usr/local/logs/viber_DeliveryById-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);
echo $result . "\n";

				if($result === false || $result == "") {
					error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . $error);
					die("CURL ERROR");
				}
				
echo $result;



//	$data = json_decode(file_get_contents('php://input'), true);
//	print_r($data);
//echo $data["code"];

?>