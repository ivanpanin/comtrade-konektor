<?php
	
	require_once("../../includes/all.php");
	
	$url = "http://10.201.130.151:8086/ComtradeBulkReceive/BulkSmsRest.svc/json/SendBulkSMSWithPriority";
	// http://10.10.39.51:10001/novo_slanje/send_sms_get.php?MSISDN=%SMSNUMBER&core_id=-100&MessageText=%SMSTEXT
	// http://10.10.39.51:10001/novo_slanje/send_sms_get.php?MSISDN=381641478878&core_id=-100&MessageText=TEST_PORUKA
	
	$core_id = "";
	if(isset($_REQUEST['core_id'])){ 
	   $core_id = xxxenc($_REQUEST['core_id']);
	   $core_id = intval($core_id) . ".1";
	}
	$MSISDN = "";
	if(isset($_REQUEST['MSISDN'])){ 
	   $MSISDN = xxxenc($_REQUEST['MSISDN']);
	}		
	$MessageText = "";
	if(isset($_REQUEST['MessageText'])){ 
	   $MessageText = xxxenc($_REQUEST['MessageText']);
	}

	$sms_msg_type_id = 2;	// promo 
	if(isset($_REQUEST['msg_type'])){
		if(xxxenc($_REQUEST['msg_type']) == "transakciona")
			$sms_msg_type_id = 1;
	}

	$priority = 1;	// promo 
	if(isset($_REQUEST['priority'])){ 
	   $priority = xxxenc($_REQUEST['priority']);
	}

$MessageId = date("YmdHis");
$sms_message = '{
	"PhoneDisplay":"3Banka",
	"Priority":' . $priority . ',
	"Type":"' . $sms_msg_type_id  . '",
	"Message":"' . $MessageText . '",
	"MessageAddressList":[{
	  "MessageId":' . $MessageId . ',
	  "PhoneTo":"' . $MSISDN . '"
	}]}';


	$payload = '{"UserCredentials":{"Password":"portal_p@55w0rd","UserName":"opportunitybanka"},"SMSMessages":[' . $sms_message . ']}';
	
	file_put_contents("/usr/local/logs/sms-interna-slanje-" . date("Ymd") . ".txt", $payload . "\n", FILE_APPEND);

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
	file_put_contents("/usr/local/logs/sms-interna-slanje-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);

	if($result === false || $result == "") {
		error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
		die("CURL ERROR");
	}
				
	echo $result;
?>