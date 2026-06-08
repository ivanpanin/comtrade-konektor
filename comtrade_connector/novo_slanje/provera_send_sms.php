<?php

	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/SendBulkSMSWithPriority";

	$payload = '{"UserCredentials":
    {"Password":"portal_p@55w0rd","UserName":"opportunitybanka"},
"SMSMessages":[{
"PhoneDisplay":"3Banka",
"Priority":59,
"Type":"1",
"Message":"Postovani, Vas verifikacioni kod je 1234\nS postovanjem, Vasa 3 Banka",
"MessageAddressList":[{
    "MessageId":123123,
    "PhoneTo":"+381641478878"
}]}]}';
	
	// file_put_contents("/usr/local/logs/logs/sms-test-slanje-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);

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
				
echo $result;

?>