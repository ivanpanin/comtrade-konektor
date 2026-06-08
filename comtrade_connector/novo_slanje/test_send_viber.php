<?php

	$url = "http://10.201.130.151:8086/Viber/ReceivingService.svc/json/Send";

	require_once("../../includes/all.php");

	$request = file_get_contents('php://input'); 
	$MessageText = "";
	if(isset($_REQUEST['MessageText'])){ 
	   $MessageText = str_replace("~", "\n", xxxenc($_REQUEST['MessageText']));
	}
	$request = str_replace("{MESSAGETEXT}", $MessageText, $request);
	
// die("tekst: " . $request);
/*
$headers =  getallheaders();
foreach($headers as $key=>$val){
	echo $key . ': ' . $val . '<P>';
}
echo("ENC : ". mb_detect_encoding($request, 'UTF-8, ISO-8859-1', true) . '<P>');
*/ 
// $str = substr($request, strpos($request, '"MessageText":"') + 15, strpos($request, '",', strpos($request, '"MessageText":"') + 15) - strpos($request, '"MessageText":"') - 15);

/*
print("\n");
for ($i = 0; $i < mb_strlen($str, "utf-8"); $i++)
{
    $char = mb_substr($str, $i, 1, "utf-8");

    print($char);
    print("\n");

    for ($j = 0; $j < strlen($char); $j++)
    {
        print(ord($char[$j]));
    }

    print("\n\n");
}
die($str );
$request = str_replace($str, "šĐwČčč", $request);
*/

file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA cista: " . $request . "\n", FILE_APPEND);
// die($request . " ****** "); 	
	
function w1250_to_utf8($text) {
    $map = array(
        chr(0x8A) => chr(0xA9),
        chr(0x8C) => chr(0xA6),
        chr(0x8D) => chr(0xAB),
        chr(0x8E) => chr(0xAE),
        chr(0x8F) => chr(0xAC),
        chr(0x9C) => chr(0xB6),
        chr(0x9D) => chr(0xBB),
        chr(0xA1) => chr(0xB7),
        chr(0xA5) => chr(0xA1),
        chr(0xBC) => chr(0xA5),
        chr(0x9F) => chr(0xBC),
        chr(0xB9) => chr(0xB1),
        chr(0x9A) => chr(0xB9),
        chr(0xBE) => chr(0xB5),
        chr(0x9E) => chr(0xBE),
        chr(0x80) => '&euro;',
        chr(0x82) => '&sbquo;',
        chr(0x84) => '&bdquo;',
        chr(0x85) => '&hellip;',
        chr(0x86) => '&dagger;',
        chr(0x87) => '&Dagger;',
        chr(0x89) => '&permil;',
        chr(0x8B) => '&lsaquo;',
        chr(0x91) => '&lsquo;',
        chr(0x92) => '&rsquo;',
        chr(0x93) => '&ldquo;',
        chr(0x94) => '&rdquo;',
        chr(0x95) => '&bull;',
        chr(0x96) => '&ndash;',
        chr(0x97) => '&mdash;',
        chr(0x99) => '&trade;',
        chr(0x9B) => '&rsquo;',
        chr(0xA6) => '&brvbar;',
        chr(0xA9) => '&copy;',
        chr(0xAB) => '&laquo;',
        chr(0xAE) => '&reg;',
        chr(0xB1) => '&plusmn;',
        chr(0xB5) => '&micro;',
        chr(0xB6) => '&para;',
        chr(0xB7) => '&middot;',
        chr(0xBB) => '&raquo;',
    );
    // return html_entity_decode(mb_convert_encoding(strtr($text, $map), 'UTF-8', 'ISO-8859-2'), ENT_QUOTES, 'UTF-8');
	return html_entity_decode(mb_convert_encoding(strtr($text, $map), 'UTF-8', 'ISO-8859-2'), ENT_QUOTES, 'UTF-8');
}

// echo $request . " ****** " . xxxenc($request)  . " ****** "; 	
// var_dump(mb_detect_encoding($request, 'UTF-8'));
// die();
//$current_encoding = mb_detect_encoding($request, 'auto');
//echo " \\\\\ " . $current_encoding . " \\\\\ "; 	
//  $text = iconv($current_encoding, 'UTF-8', $text);
//	$request = str_replace($p_MessageText, $p_MessageText, $request); 

//$iso88591_1 = utf8_decode($request);
//$iso88591_2 = iconv('UTF-8', 'ISO-8859-1', $request);
// $iso88591_3 = mb_convert_encoding($request, 'ISO-8859-1', 'UTF-8');

//echo($request . " ****** "); 
	
//echo($iso88591_1 . " ****** "); 	
//echo($iso88591_3 . " ****** "); 	
//file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA cista: " . $request . "\n", FILE_APPEND);

// die("s : " . strpos($request , "Ĺˇ"));



// die(utf8_encode($request) . " ****** "); 	
// echo utf8_encode($request) . " ****** "; 	


	

//	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA 1: " . str_replace("~", "\n", xxxenc($request)) . "\n", FILE_APPEND);
//	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA 2: " . w1250_to_utf8($request) . "\n", FILE_APPEND);
//	file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA 3: " . str_replace("~", "\n", $request) . "\n", FILE_APPEND);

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