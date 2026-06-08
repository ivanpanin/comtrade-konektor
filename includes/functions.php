<?php

	function xxxenc($str) {
		
		// return htmlspecialchars($str, ENT_XML1);
		$str_temp = htmlspecialchars($str, ENT_XML1);
		$str_temp = str_replace(array("'", "\"", "&quot;"), "", $str_temp);
		$str_temp = str_replace("%3F", "?", $str_temp);
		$str_temp = str_replace("#13#", "\"", $str_temp);
		$str_temp = str_replace("#12#", "+", $str_temp);
		//$str_temp = str_replace(["%22", "%2B"], ["\"", "+"], $str_temp);
		//$str_temp = stripslashes($str_temp);
		// $str_temp = str_replace(array("\\"), "/", $str_temp);
		return $str_temp;
	}

	function dbug($str, $to_file = 0) {
		
		if($to_file == 0)
			echo $str . "\n";
		else
			file_put_contents("d:/wamp64/logs/results-" . date("Ymd") . ".txt", $str . "\n", FILE_APPEND);
		
	}	

	function log_error($str) {
		
		file_put_contents("d:/wamp64/logs/errors-" . date("Ymd") . ".txt", $str . "\n", FILE_APPEND);
		
	}	
	
	function UR_exists($url){

		$headers=get_headers($url);
		

		return stripos($headers[0],"200 OK")?true:false;
		
	}
	
?>