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

	function fixOracleUtf8Mojibake($str) {
		if(!preg_match('/Å.|Ã.|Ä.|Ĺ.|Ă./u', $str)) {
			return $str;
		}
		if(preg_match('/[šđčćžŠĐČĆŽ]/u', $str) && !preg_match('/Å./u', $str)) {
			return $str;
		}

		$fixed = @iconv('UTF-8', 'Windows-1252//IGNORE', $str);
		if($fixed === false) {
			return $str;
		}
		$clean = @iconv('UTF-8', 'UTF-8//IGNORE', $fixed);
		if($clean !== false && $clean !== '' && $clean !== $str) {
			return $clean;
		}

		return $str;
	}

	function xxxdec($str) {
		$str_temp = str_replace("#13#", "\"", $str);
		$str_temp = str_replace("#12#", "+", $str_temp);
		$str_temp = str_replace("#14#", "&", $str_temp);
		$str_temp = str_replace("%3F", "?", $str_temp);
		$str_temp = html_entity_decode($str_temp, ENT_XML1 | ENT_QUOTES, 'UTF-8');

		if(preg_match('//u', $str_temp) !== 1) {
			$converted = @iconv('CP1250', 'UTF-8//IGNORE', $str_temp);
			if($converted !== false && preg_match('//u', $converted) === 1) {
				$str_temp = $converted;
			}
		}

		return fixOracleUtf8Mojibake($str_temp);
	}

	function decodeOracleBody($str) {
		if(preg_match('//u', $str) !== 1) {
			$converted = @iconv('CP1250', 'UTF-8//IGNORE', $str);
			if($converted !== false && preg_match('//u', $converted) === 1) {
				return fixOracleUtf8Mojibake($converted);
			}
			return $str;
		}

		return fixOracleUtf8Mojibake($str);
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