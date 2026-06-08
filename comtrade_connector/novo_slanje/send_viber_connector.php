<?php

	$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";

	require_once("../../includes/all.php");

	$request = file_get_contents('php://input'); 
	$MessageText = "";
	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . "REQUEST text: " . $_REQUEST['MessageText'] . "\n", FILE_APPEND);
/*$headers = get_headers($url);
file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "headers : " . print_r($headers , 1) . "\n", FILE_APPEND);

$encoding = mb_detect_encoding($_REQUEST['MessageText'], mb_detect_order(), true);

if ($encoding !== false) {
    file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "enc: " . "The detected encoding is: " . $encoding . "\n", FILE_APPEND);
} else {
    file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "enc: " . "Unable to detect encoding." . "\n", FILE_APPEND);
}*/

	// file_put_contents("/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . "request enc: " .  xxxenc($_REQUEST['MessageText'])  . "\n", FILE_APPEND);
	
	if(isset($_REQUEST['MessageText'])){ 
		$MessageText = str_replace("~", "\n", xxxenc($_REQUEST['MessageText']));
		//file_put_contents("/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt", "MessageText  pre: " . $MessageText . "\n", FILE_APPEND);
		$MessageText = urldecode($MessageText);
		$MessageText  = str_replace("#12#", "+", $MessageText);
		$MessageText  = str_replace("#14#", "&", $MessageText);
		//file_put_contents("/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt", "MessageText  posle: " . $MessageText . "\n", FILE_APPEND);
	}
	
	if($MessageText == "") {
		file_put_contents("/usr/local/logs/viber-test-slanje-greska", $request . "\n", FILE_APPEND);
		die("ERROR: Prazna poruka!");
	}

	$request = str_replace("{MESSAGETEXT}", $MessageText, $request);
	file_put_contents("/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . $request . "\n", FILE_APPEND);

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
				
	file_put_contents("/usr/local/logs/viber-slanje-" . date("Ymd") . ".txt", date("H:i:s", time()) . ": " . $result . "\n", FILE_APPEND);

	if($result === false || $result == "") {
		error_log($_SERVER["SCRIPT_FILENAME"]  . " Error on line " . __LINE__ . ": " . "CURL ERROR");
		die("CURL ERROR");
	}
				
echo $result;

?>