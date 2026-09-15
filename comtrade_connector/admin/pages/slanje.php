<?php
require_once '../config/auth.php';
adminRequirePage('slanje');
require_once '../config/comtrade.php';

$flash = null;
$responseBody = '';
$httpCode = null;
$usedEndpoint = '';
$usedPayload = '';

$channel = isset($_POST['channel']) ? $_POST['channel'] : (isset($_GET['channel']) ? $_GET['channel'] : 'viber');
$connection = isset($_POST['connection']) ? $_POST['connection'] : (isset($_GET['connection']) ? $_GET['connection'] : 'vpn');
$msisdn = isset($_POST['msisdn']) ? trim($_POST['msisdn']) : '+38164';
$messageText = isset($_POST['message_text']) ? $_POST['message_text'] : "Poštovani,\n\nOvo je test poruka iz admin panela.\n\nS poštovanjem,\n3 Banka";
$payloadOverride = isset($_POST['payload']) ? trim($_POST['payload']) : '';

function slanjeNormalizeMsisdn($msisdn) {
	$msisdn = trim($msisdn);
	$msisdn = preg_replace('/\s+/', '', $msisdn);
	if ($msisdn !== '' && $msisdn[0] !== '+') {
		$msisdn = '+' . ltrim($msisdn, '0');
	}
	return $msisdn;
}

function slanjeBuildViberPayload($msisdn, $messageText) {
	$creds = comtradeUserCredentials();
	return array(
		'UserCredentials' => array(
			'Password' => $creds['Password'],
			'UserName' => $creds['UserName'],
		),
		'ViberMessages' => array(
			array(
				'Display' => 'Opportunity banka',
				'MSISDN' => $msisdn,
				'MessageId' => (string)(time() . mt_rand(10, 99)),
				'MessageText' => $messageText,
				'MessageType' => '106',
				'Tag' => 'Tag',
				'Validity' => '86400',
				'Priority' => 79,
				'Label' => 'promotion',
			),
		),
	);
}

function slanjeBuildSmsPayload($msisdn, $messageText) {
	$creds = comtradeUserCredentials();
	return array(
		'UserCredentials' => array(
			'Password' => $creds['Password'],
			'UserName' => $creds['UserName'],
		),
		'SMSMessages' => array(
			array(
				'PhoneDisplay' => '3Banka',
				'Priority' => 59,
				'Type' => '1',
				'Message' => $messageText,
				'MessageAddressList' => array(
					array(
						'MessageId' => (int)(time() % 1000000000),
						'PhoneTo' => $msisdn,
					),
				),
			),
		),
	);
}

function slanjeResolveApiPath($channel, $connection) {
	$map = array(
		'viber|vpn' => 'send_viber_vpn.php',
		'viber|public' => 'send_viber_public.php',
		'sms|vpn' => 'send_sms_vpn.php',
		'sms|public' => 'send_sms_public.php',
	);
	$key = strtolower($channel) . '|' . strtolower($connection);
	return isset($map[$key]) ? $map[$key] : null;
}

function slanjeApiUrl($phpFile) {
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '127.0.0.1';
	return $scheme . '://' . $host . '/api/' . $phpFile;
}

$exampleViber = json_encode(
	slanjeBuildViberPayload('+381641478878', "Poštovani,\n\nObaveštavamo Vas da je ovo test Viber poruka.\n\nS poštovanjem"),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);
$exampleSms = json_encode(
	slanjeBuildSmsPayload('+381641478878', "Poštovani, Vas verifikacioni kod je 1234\nS postovanjem, Vasa 3 Banka"),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$msisdn = slanjeNormalizeMsisdn($msisdn);
	$apiFile = slanjeResolveApiPath($channel, $connection);

	if ($apiFile === null) {
		$flash = array('type' => 'danger', 'message' => 'Nepoznata kombinacija kanala/konekcije.');
	} elseif ($msisdn === '' || $msisdn === '+') {
		$flash = array('type' => 'danger', 'message' => 'Unesite broj telefona.');
	} else {
		if ($payloadOverride !== '') {
			$payload = $payloadOverride;
			// sync phone into override if JSON is valid
			$decoded = json_decode($payload, true);
			if (is_array($decoded)) {
				if (!empty($decoded['ViberMessages'][0])) {
					$decoded['ViberMessages'][0]['MSISDN'] = $msisdn;
					if ($messageText !== '') {
						$decoded['ViberMessages'][0]['MessageText'] = $messageText;
					}
				}
				if (!empty($decoded['SMSMessages'][0]['MessageAddressList'][0])) {
					$decoded['SMSMessages'][0]['MessageAddressList'][0]['PhoneTo'] = $msisdn;
					if ($messageText !== '') {
						$decoded['SMSMessages'][0]['Message'] = $messageText;
					}
				}
				$payload = json_encode($decoded, JSON_UNESCAPED_UNICODE);
			}
		} else {
			$body = ($channel === 'sms')
				? slanjeBuildSmsPayload($msisdn, $messageText)
				: slanjeBuildViberPayload($msisdn, $messageText);
			$payload = json_encode($body, JSON_UNESCAPED_UNICODE);
		}

		$usedEndpoint = slanjeApiUrl($apiFile);
		$usedPayload = $payload;

		$ch = curl_init($usedEndpoint);
		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json; charset=utf-8',
				'Content-Length: ' . strlen($payload),
			),
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 60,
		));
		$responseBody = curl_exec($ch);
		$curlErr = curl_error($ch);
		$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($responseBody === false || $curlErr !== '') {
			$flash = array('type' => 'danger', 'message' => 'CURL greška: ' . $curlErr);
			$responseBody = '';
		} elseif ($httpCode >= 400) {
			$flash = array('type' => 'danger', 'message' => "HTTP $httpCode od API-ja.");
		} else {
			$flash = array('type' => 'success', 'message' => "Poslato preko $apiFile (HTTP $httpCode).");
		}
	}
}

$previewPayload = $payloadOverride;
if ($previewPayload === '') {
	$norm = slanjeNormalizeMsisdn($msisdn);
	$previewArr = ($channel === 'sms')
		? slanjeBuildSmsPayload($norm !== '' ? $norm : '+38164...', $messageText)
		: slanjeBuildViberPayload($norm !== '' ? $norm : '+38164...', $messageText);
	$previewPayload = json_encode($previewArr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Slanje</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include '../includes/menu.php'; ?>
<div class="container mt-3">
<h2>Test slanje</h2>
<p class="text-muted small">Biraš kanal (Viber/SMS) i konekciju (PUBLIC/VPN), uneseš telefon i tekst — JSON se sklapa automatski. Po želji možeš ručno izmeniti JSON.</p>

<?php if ($flash): ?>
<div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<form method="post" class="mb-4">
<div class="row g-3 mb-3">
<div class="col-md-3">
<label class="form-label">Kanal</label>
<select name="channel" id="channel" class="form-select" onchange="loadExample()">
<option value="viber"<?= $channel === 'viber' ? ' selected' : '' ?>>Viber</option>
<option value="sms"<?= $channel === 'sms' ? ' selected' : '' ?>>SMS</option>
</select>
</div>
<div class="col-md-3">
<label class="form-label">Konekcija</label>
<select name="connection" class="form-select">
<option value="vpn"<?= $connection === 'vpn' ? ' selected' : '' ?>>VPN</option>
<option value="public"<?= $connection === 'public' ? ' selected' : '' ?>>PUBLIC</option>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Broj telefona (MSISDN)</label>
<input type="text" name="msisdn" id="msisdn" class="form-control" placeholder="+381641234567" value="<?= htmlspecialchars($msisdn) ?>" required>
</div>
</div>

<div class="mb-3">
<label class="form-label">Tekst poruke</label>
<textarea name="message_text" id="message_text" class="form-control" rows="5"><?= htmlspecialchars($messageText) ?></textarea>
</div>

<div class="mb-2 d-flex gap-2 flex-wrap">
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadExample()">Učitaj primer JSON</button>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="rebuildPreview()">Osveži JSON iz forme</button>
</div>

<div class="mb-3">
<label class="form-label">JSON payload <span class="text-muted small">(opciono — ako je popunjen, šalje se ovaj JSON; telefon/tekst se i dalje ubacuju u njega)</span></label>
<textarea name="payload" id="payload" class="form-control font-monospace" rows="14" spellcheck="false"><?= htmlspecialchars($previewPayload) ?></textarea>
</div>

<button type="submit" class="btn btn-primary" onclick="return confirm('Poslati poruku na ' + document.getElementById('msisdn').value + '?');">Pošalji</button>
</form>

<?php if ($usedEndpoint !== ''): ?>
<div class="card mb-4">
<div class="card-header">Odgovor API-ja</div>
<div class="card-body">
<p class="small mb-1"><strong>Endpoint:</strong> <code><?= htmlspecialchars($usedEndpoint) ?></code></p>
<p class="small mb-2"><strong>HTTP:</strong> <?= (int)$httpCode ?></p>
<label class="form-label small fw-bold">Response</label>
<pre class="bg-light border p-2 rounded small" style="white-space:pre-wrap;word-break:break-word;"><?= htmlspecialchars($responseBody) ?></pre>
<details class="mt-2">
<summary class="small">Poslati request</summary>
<pre class="bg-light border p-2 rounded small mt-2" style="white-space:pre-wrap;word-break:break-word;"><?= htmlspecialchars($usedPayload) ?></pre>
</details>
</div>
</div>
<?php endif; ?>

<div class="row mb-5">
<div class="col-md-6">
<h3 class="h6">Primer Viber JSON</h3>
<pre class="bg-light border p-2 rounded small" style="max-height:16rem;overflow:auto;"><?= htmlspecialchars($exampleViber) ?></pre>
</div>
<div class="col-md-6">
<h3 class="h6">Primer SMS JSON</h3>
<pre class="bg-light border p-2 rounded small" style="max-height:16rem;overflow:auto;"><?= htmlspecialchars($exampleSms) ?></pre>
</div>
</div>
</div>

<script>
var exampleViber = <?= json_encode($exampleViber, JSON_UNESCAPED_UNICODE) ?>;
var exampleSms = <?= json_encode($exampleSms, JSON_UNESCAPED_UNICODE) ?>;

function loadExample() {
	var ch = document.getElementById('channel').value;
	document.getElementById('payload').value = (ch === 'sms') ? exampleSms : exampleViber;
	try {
		var data = JSON.parse(document.getElementById('payload').value);
		var phone = document.getElementById('msisdn').value.trim();
		var text = document.getElementById('message_text').value;
		if (ch === 'viber' && data.ViberMessages && data.ViberMessages[0]) {
			if (phone) data.ViberMessages[0].MSISDN = phone;
			if (text) data.ViberMessages[0].MessageText = text;
		}
		if (ch === 'sms' && data.SMSMessages && data.SMSMessages[0]) {
			if (text) data.SMSMessages[0].Message = text;
			if (phone && data.SMSMessages[0].MessageAddressList && data.SMSMessages[0].MessageAddressList[0]) {
				data.SMSMessages[0].MessageAddressList[0].PhoneTo = phone;
			}
		}
		document.getElementById('payload').value = JSON.stringify(data, null, 2);
	} catch (e) {}
}

function rebuildPreview() {
	loadExample();
}
</script>
</body>
</html>
