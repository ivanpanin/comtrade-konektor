<?php

	$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";

	require_once("../../includes/all.php");
	// $request = file_get_contents('php://input'); 
	
		$request = "";
		if(isset($_REQUEST['request'])){ 
		   $request = $_REQUEST['request'];	
//		   $request = xxxenc($_REQUEST['request']);	
		else 
			die("Nije primljen request!"); 


	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", $request . "\n", FILE_APPEND);

	$resp = array(); 
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLINFO_HEADER_OUT, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $request);
	 
	// Set HTTP Header for POST request 
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-Type: application/json',
		'Content-Length: ' . strlen($request))
	);
	$result = curl_exec($ch);
	curl_close($ch);
				
	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", $result . "\n", FILE_APPEND);

	if($result === false || $result == "") {
		error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
		die("CURL ERROR");
	}
				
echo $result;



//	$data = json_decode(file_get_contents('php://input'), true);
//	print_r($data);
//echo $data["code"];

?>