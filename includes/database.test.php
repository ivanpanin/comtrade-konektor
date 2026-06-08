<?php
//
// DataBase Class
//

define("S_DATABASE_HOST", "localhost");
define("S_DATABASE_USERNAME", "root");
define("S_DATABASE_PASSWORD", "xxx123");
define("S_DATABASE_NAME", "obavestenja");
define("S_DATABASE_CHARSET", "utf8mb4");

class wsql {

	private $connection;
	private $result;
	private $row;
	private $parent;

	public function __construct() {
		$this -> connection = false;
		$this -> result = false;
		$this -> row = false;
		$this -> parent = NULL;
	}

	public function __destruct() {
		$this -> Disconnect();
	}

	public function Open($readonly = true, $parent = NULL) {
		if($parent == NULL) 
			return $this -> Connect(S_DATABASE_HOST, S_DATABASE_USERNAME, S_DATABASE_PASSWORD, S_DATABASE_NAME);

		if(!$parent -> IsConnected())
			return false;
		$this -> connection = $parent -> connection;
		$this -> parent = $parent;

		return true;
	}

	public function Connect($host, $username, $password, $database) {
		if($this -> connection)
			return true;

		$this -> connection = @mysqli_connect($host, $username, $password, $database);

		if(!$this -> connection)
			return false;

		mysqli_set_charset($this -> connection, S_DATABASE_CHARSET);

		return $this -> AutoCommit(true);
	}

	public function Disconnect() {
		$this -> Free();

		if($this -> parent != NULL) {
			$this -> parent = NULL;
			$this -> connection = false;
			return;
		}

		if($this -> connection) {
			@mysqli_close($this -> connection);
			$this -> connection = false;
		}
	}

	public function IsConnected() {
		if($this -> parent != NULL)
			return $this -> parent -> IsConnected();

		return ($this -> connection ? true : false);
	}

	public function GetError() {
		return mysqli_error($this -> connection);
	}

	public function Free() {
		if($this -> result) {
			@mysqli_free_result($this -> result);
			$this -> result = false;
		}
	}

	private function BindValue($type, $value) {

		switch($type) {
			case "N": // NULL
				return "NULL";
				break;

			case "X": // TEXT
			case "B": // BINARY
			case "S": // STRING
			case "D": // DATE
			case "T": // TIME
			case "A": // DATETIME
				return "'" . mysqli_real_escape_string($this -> connection, $value) . "'";
				break;

			case "M": // MONEY
			case "C": // DECIMAL
			case "F": // FLOAT
			case "L": // DOUBLE
			case "I": // INTEGER
				return preg_replace("/[^0-9e\.\+\-]/", "", $value);
				break;

			case "P": // PLAIN (AS-IS)
				return str_replace(" ", "", $value);
				break;

			default:
				break;
		}

		return "";
	}

	public function Execute() {

		if(!($this -> IsConnected()))
			$this -> Open();
		
		$argc = func_num_args();
		if($argc < 1)
			return false;
		$argv = func_get_args();
		$input = $argv[0];

		$this -> Free();

		if(!@mysqli_ping($this -> connection))
			return false;

		$query = "";
		$argument = 1;
		$apos = false;
		for($i = 0; $i < strlen($input); $i++) {
			if($input[$i] == "'")
				$apos = $apos ? false : true;

			if($apos == false && $input[$i] == "?") {
				$i++;
				if($argument >= $argc && $input[$i] != "N")
					return false;
				$query .= $this -> BindValue($input[$i], $argv[$argument]);
				if($input[$i] != "N")
					$argument++;
			} else
				$query .= $input[$i];
		}
		$bt = debug_backtrace();
// file_put_contents("d:/wamp64/logs/query-" . date("Ymd") . ".txt", date('Y-m-d h:i:s \G\M\T', time()) . " : " . "Calling file: ". $bt[0]['file'] . ' line '. $bt[0]['line'] . ":\n" . $query . "\n---\n", FILE_APPEND);
echo $query . " * \n";
		$this -> result = @mysqli_query($this -> connection, $query);
		echo "g: " . mysqli_error($this -> connection) . "\n";
		return $this -> result;
	}

	public function Fetch() {
		if($this -> result === false)
			return false;
		$this -> row =  @mysqli_fetch_row($this -> result);
		if($this -> row == NULL)
			return false;
		return $this -> row;
	}

	public function ReturnAssoc() {
		if($this -> result === false)
			return false;
		$ret = array();
		while($this -> row = @mysqli_fetch_assoc($this -> result))
			array_push($ret, $this -> row);
		return $ret;
	}

	public function AutoCommit($onoff) {
		$this -> Free();
		return mysqli_autocommit($this -> connection, $onoff);
	}

	public function BeginTransaction() {
		return $this -> AutoCommit(false);
	}

	public function Commit() {
		if(!mysqli_commit($this -> connection))
			return false;
		return $this -> AutoCommit(true);
	}

	public function RollBack() {
		if(!mysqli_rollback($this -> connection))
			return false;
		return $this -> AutoCommit(true);
	}

	public function GetId() {
		if(!$this -> Execute("SELECT @@IDENTITY"))
			return 0;
		if(!$this -> Fetch())
			return 0;
		return $this -> GetInteger(0);
		//return mysqli_insert_id($this -> connection);
	}

	public function GetField($column) {
		return $this -> row[$column];
	}

	public function GetInteger($column) {
		return $this -> row[$column];
	}
	
	public function DateTime($T = false) {
		if($T === false)
			$T = time();
		return strftime("%Y-%m-%d %H:%M:%S", $T);
	}
}

?>