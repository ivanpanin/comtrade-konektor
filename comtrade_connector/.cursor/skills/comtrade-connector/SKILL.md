---
name: comtrade-connector
description: >-
  Comtrade Viber/SMS API send/status logging, MessageText newlines (~ and \n),
  VPN/PUBLIC endpoint wiring, and SQLite request_logger. Use when editing
  api/send_*, api/provera_statusa_*, request_logger.php, or when the user
  mentions connector logging, Oracle/Postman body, or test sending from API.
---

# Comtrade Connector (API)

## Kada koristiti

- Logovanje u `api/send_*.php` ili `api/provera_statusa_*.php`
- Novi red u Viber/SMS tekstu (`~`, `\n`)
- Oracle CP1250 body vs Postman UTF-8 JSON

Za admin UI (logovi, useri, template sync, status badge) vidi skill `comtrade-admin`.

## SQLite log — wiring

1. `require_once __DIR__ . '/request_logger.php';`
2. Zadrži `file_put_contents` file logove u `/usr/local/logs/`.
3. Posle curl-a (uspeh) i u error helper-u pre `exit`:

```php
connectorLogRequest(array(
	'channel' => 'viber', // ili 'sms'
	'endpoint' => basename(__FILE__),
	'connection_type' => $connectionType, // VPN | PUBLIC
	'message_text' => isset($messageText) ? $messageText : null,
	'request_body' => $request, // ili $payload za SMS
	'response_body' => is_string($result) ? $result : '',
	'http_code' => $httpCode,
	'status' => 'ok', // ili 'error'
	'error_title' => null,
	'duration_ms' => null,
));
```

4. MSISDN / MessageId se izvlače u loggeru; override samo ako treba.
5. Logger ne sme da baci exception ka pozivaocu.
6. Maskiraj `Password` u sačuvanom request body-ju.

DB: `data/comtrade_connector.sqlite` (PHP user mora imati write na `data/`).

## Novi red u MessageText

```php
$messageText = str_replace("~", "\n", xxxdec($raw));
$messageText = str_replace(array("\\r\\n", "\\n", "\\r"), "\n", $messageText);
```

Zatim `rebuildViberRequestJson($request, $messageText)` (Viber).

- Oracle/GET često šalje `~`.
- Postman JSON ima literal `\n` jer se MessageText vadi iz sirovog stringa.

## Endpointi

| Kanal | Konekcija | Send | Status |
|-------|-----------|------|--------|
| viber | vpn | `send_viber_vpn.php` | `provera_statusa_viber_vpn.php` |
| viber | public | `send_viber_public.php` | `provera_statusa_viber_public.php` |
| sms | vpn | `send_sms_vpn.php` | `provera_statusa_sms_vpn.php` |
| sms | public | `send_sms_public.php` | `provera_statusa_sms_public.php` |

`send_viber.php` / `send_sms.php` su legacy PUBLIC.

## Payload

**Viber:** `UserCredentials` + `ViberMessages[]` (`Display`, `MSISDN`, `MessageId`, `MessageText`, `MessageType`, `Tag`, `Validity`, `Priority`, `Label`). Tip `1702` koristi `TemplateId` + `CustomTemplateParams` umesto `MessageText`.

**SMS:** `UserCredentials` + `SMSMessages[]` (`PhoneDisplay`, `Priority`, `Type`, `Message`, `MessageAddressList[]` sa `MessageId`, `PhoneTo`).

Kredencijali: `comtradeUserCredentials()` u `admin/config/comtrade.php`.

## Ne raditi

- Ne zamenjuj file logove SQLite-om.
- Ne tretiraj seed brojeve (`+381640000000`) kao produkciju — `api/_seed_sample_logs.php` je demo.
- Ne menjaj `novo_slanje/` bez eksplicitnog zahteva.
- Ne primenjuj API izmene „na serveru“ ako korisnik traži samo predlog.
