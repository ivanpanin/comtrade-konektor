<?php
	// http://10.10.39.50:10001/viber_insert_msg_bulk?viber_bulk_id=6&MSISDN=+381641478878&MessageText=Saznajte više o nekim uslovima za kreditiranje
	/*Ulaz: 
		1. core ID (ID obavestenja iz us1_rc1obavlista) 
			2. Naziv 
			3. ButtonCaption
			4. ButtonUrl
			5. ImageUrl 
			6. label: promotion/transaction 
			7. send_sms 
		8. MSISDN
		9. MessageText
		10. sms_text
		11. status = RECEIVED (0) / PREPARED (1)

	Ukoliko ne postoji Viber Bulk, pravi se zatim se insertuje poruka 
	
	*/
	require_once("../includes/all.php");
	
	// Database 
		$db = new wsql();
		if(!$db -> Open(""))
			die("can't connect to database\n");	

	// Received data 
		// Bulk 
		$naziv = "";
		if(isset($_REQUEST['naziv'])){ 
		   $naziv = xxxenc($_REQUEST['naziv']);
		}
		$core_id = "";
		if(isset($_REQUEST['core_id'])){ 
		   $core_id = xxxenc($_REQUEST['core_id']);
		}

		$ButtonCaption = "";
		if(isset($_REQUEST['ButtonCaption'])){ 
		   $ButtonCaption = xxxenc($_REQUEST['ButtonCaption']);
		}
		
		$ButtonUrl = "";
		if(isset($_REQUEST['ButtonUrl'])){ 
		   $ButtonUrl = xxxenc($_REQUEST['ButtonUrl']);
		}
		
		$ImageUrl = "";
		if(isset($_REQUEST['ImageUrl'])){ 
		   $ImageUrl = xxxenc($_REQUEST['ImageUrl']);
		}
		
		$label = "";
		if(isset($_REQUEST['label'])){ 
		   $label = xxxenc($_REQUEST['label']);
		}

		$send_sms = "";
		if(isset($_REQUEST['send_sms'])){ 
		   $send_sms = xxxenc($_REQUEST['send_sms']);
		}

		// Message 
		$MSISDN = "";
		if(isset($_REQUEST['MSISDN'])){ 
		   $MSISDN = xxxenc($_REQUEST['MSISDN']);
		}		
		$MessageText = "";
		if(isset($_REQUEST['MessageText'])){ 
		   $MessageText = str_replace("~", "\n", xxxenc($_REQUEST['MessageText']));
		}
// file_put_contents("/usr/local/logs/viber-test-slanje-" . date("Ymd") . ".txt", "PORUKA: " . $MessageText . "\n", FILE_APPEND);

		$SMSText = "";
		if(isset($_REQUEST['SMSText'])){ 
			$SMSText = xxxenc($_REQUEST['SMSText']);
			//if(xxxenc($_REQUEST['SMSText']) == "{VIBER}")
			//	$SMSText = str_replace("\n", " ", $MessageText);
			//else
			//	$SMSText = xxxenc($_REQUEST['SMSText']);
		}
		
		$viber_msg_status_id = 0;
		if(isset($_REQUEST['status'])){ 
		   $viber_msg_status_id = xxxenc($_REQUEST['status']);
		}
		$ext_msg_id = "";
		if(isset($_REQUEST['ext_msg_id'])){ 
		   $ext_msg_id = xxxenc($_REQUEST['ext_msg_id']);
		   $ext_msg_id = intval($ext_msg_id) . ".1";
		}
		
		
		$partija = "";
		if(isset($_REQUEST['partija'])){ 
		   $partija = xxxenc($_REQUEST['partija']);
		}

		$viber_bulk_id = 0;
		if($db -> Execute("SELECT id FROM viber_bulk where core_id = ?I", 
				$core_id)) {
			if(($row = $db -> Fetch()) != false) {
				$viber_bulk_id = $row[0];
			}	
		}
// echo $viber_bulk_id	 . "\n";
		if($viber_bulk_id == 0) {
			// Dodaj Viber Bulk 
			$db -> BeginTransaction();
			if($ButtonCaption != "" && $ButtonUrl != "" && $ImageUrl != "") {
				if(!$db -> Execute("INSERT INTO viber_bulk(naziv, core_id, ButtonCaption, ButtonUrl, ImageUrl, MessageType_id, send_sms) " . 
				"VALUES (?S, ?C, ?S, ?S, ?S, 108, ?I) ON DUPLICATE KEY UPDATE naziv = ?S, ButtonCaption = ?S, ButtonUrl = ?S, ImageUrl = ?S, MessageType_id = 108 ", 
					$naziv, $core_id, $ButtonCaption, $ButtonUrl, $ImageUrl, $send_sms, $naziv, $ButtonCaption, $ButtonUrl, $ImageUrl)) {
					$db -> RollBack();
					die("ERROR: " . $db -> GetError() . "****");
				}
			}
			elseif($ButtonCaption == "" && $ButtonUrl == "" && $ImageUrl != "") {
				if(!$db -> Execute("INSERT INTO viber_bulk(naziv, core_id, ButtonCaption, ButtonUrl, ImageUrl, MessageType_id, send_sms) " . 
				"VALUES (?S, ?C, ?S, ?S, ?S, 108, ?I) ON DUPLICATE KEY UPDATE naziv = ?S, ButtonCaption = ?S, ButtonUrl = ?S, ImageUrl = ?S, MessageType_id = 107 ", 
					$naziv, $core_id, $ButtonCaption, $ButtonUrl, $ImageUrl, $send_sms, $naziv, $ButtonCaption, $ButtonUrl, $ImageUrl)) {
					$db -> RollBack();
					die("ERROR: " . $db -> GetError() . "****");
				}
			}
			else {
				if(!$db -> Execute("INSERT INTO viber_bulk(naziv, core_id, MessageType_id, send_sms) " . 
				"VALUES (?S, ?C, 106, ?I) ON DUPLICATE KEY UPDATE naziv = ?S, MessageType_id = 106, send_sms = ?I ", 
					$naziv, $core_id, $send_sms, $naziv, $send_sms)) {
					$db -> RollBack();
					die("ERROR: " . $db -> GetError() . "****");
				}
			}
			$db -> Commit();
			$viber_bulk_id = $db -> GetId();
		}	
// echo $viber_bulk_id	 . "\n";
		$db -> BeginTransaction();
		if(!$db -> Execute("INSERT INTO viber_msg(viber_bulk_id, MSISDN, ext_msg_id, partija, MessageText, sms_text, viber_msg_status_id) " . 
			"VALUES (?I, ?S, ?S, ?S, ?S, ?S, ?I) ", 
				$viber_bulk_id, '+'.str_replace('+', '', $MSISDN), $ext_msg_id, $partija, $MessageText, $SMSText, $viber_msg_status_id)) {
			$db -> RollBack();
			die("ERROR: " . $db -> GetError() . "****");
		}
		$db -> Commit();
	// Return response 
		echo $db -> GetId();
?>