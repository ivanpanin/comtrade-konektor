<?php

define('COMTRADE_API_BASE', 'http://publicbulk.comtrade.com/ViberCT/ReceivingService.svc/json');
define('COMTRADE_USER', 'opportunitybanka');
define('COMTRADE_PASS', 'portal_p@55w0rd');

function comtradeUserCredentials(): array
{
    return [
        'Password' => COMTRADE_PASS,
        'UserName' => COMTRADE_USER,
    ];
}

function comtradeApiCall(string $endpoint, array $body = []): array
{
    if (!isset($body['UserCredentials'])) {
        $body['UserCredentials'] = comtradeUserCredentials();
    }

    $ch = curl_init(COMTRADE_API_BASE . '/' . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
    ]);

    $result = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError !== '') {
        return ['Success' => false, 'ErrorMessage' => $curlError];
    }

    $decoded = json_decode($result, true);
    if (!is_array($decoded)) {
        return [
            'Success' => false,
            'ErrorMessage' => 'Nevalidan JSON odgovor od API-ja.',
            'Raw' => $result,
        ];
    }

    return $decoded;
}

function comtradeGetTemplates(): array
{
    $response = comtradeApiCall('GetTemplates');
    if (empty($response['Success'])) {
        return ['error' => $response['ErrorMessage'] ?? 'Greska pri ucitavanju template-a.', 'templates' => []];
    }

    return ['error' => null, 'templates' => $response['Templates'] ?? []];
}

function comtradeDeleteTemplate(int $id): array
{
    return comtradeApiCall('DeleteTemplate', ['Id' => $id]);
}

function comtradeCreateTemplate(array $payload): array
{
    return comtradeApiCall('CreateTemplate', $payload);
}

function comtradeFormatDate(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    if (preg_match('/\/Date\((\d+)/', $value, $matches)) {
        return date('d.m.Y H:i', (int)($matches[1] / 1000));
    }

    return $value;
}
