<?php
/**
 * DEMO ONLY — seed sample rows so Admin → Logovi has data before API wiring.
 * Run once: php api/_seed_sample_logs.php
 * Remove or ignore in production.
 */
require_once __DIR__ . '/request_logger.php';

connectorLogRequest(array(
	'channel' => 'viber',
	'endpoint' => 'send_viber_vpn.php',
	'connection_type' => 'VPN',
	'msisdn' => '+381641478878',
	'message_id' => '96531139038',
	'message_text' => "Poštovani,\n\nObaveštavamo Vas da je 3 Banka a.d. Novi Sad...",
	'request_body' => '{"UserCredentials":{"Password":"secret","UserName":"opportunitybanka"},"ViberMessages":[{"MSISDN":"+381641478878","MessageId":"96531139038","MessageText":"Poštovani"}]}',
	'response_body' => '{"Success":true}',
	'http_code' => 200,
	'status' => 'ok',
	'duration_ms' => 120,
));

connectorLogRequest(array(
	'channel' => 'sms',
	'endpoint' => 'send_sms_public.php',
	'connection_type' => 'PUBLIC',
	'msisdn' => '+381641111111',
	'message_id' => '10001',
	'message_text' => 'Vas verifikacioni kod je 1234',
	'request_body' => '{"Messages":[{"MSISDN":"+381641111111","Message":"Vas verifikacioni kod je 1234"}]}',
	'response_body' => '',
	'http_code' => 502,
	'status' => 'error',
	'error_title' => 'CURL ERROR',
	'duration_ms' => 5000,
));

echo "OK: seeded 2 sample rows into " . connectorLogDbPath() . "\n";
