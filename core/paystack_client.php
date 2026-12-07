<?php

function paystack_request($path, $payload = null)
{
    $config = require __DIR__ . '/paystack_config.php';

    $secret_key = $config['secret_key'] ?? '';

    if (strpos($secret_key, 'sk_test_') !== 0) {
        throw new RuntimeException(
            'A valid Paystack test secret key is required.'
        );
    }

    $api_url = 'https://api.paystack.co/'
        . ltrim($path, '/');

    $ch = curl_init($api_url);

    if ($ch === false) {
        throw new RuntimeException(
            'Could not initialize cURL.'
        );
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret_key,
            'Content-Type: application/json',
            'Cache-Control: no-cache'
        ],

        CURLOPT_CONNECTTIMEOUT => 10,

        CURLOPT_TIMEOUT => 30,

        CURLOPT_SSL_VERIFYPEER => true,

        CURLOPT_SSL_VERIFYHOST => 2
    ];

    if ($payload !== null) {

        $options[CURLOPT_POST] = true;

        $options[CURLOPT_POSTFIELDS] =
            json_encode($payload, JSON_THROW_ON_ERROR);
    }

    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);

    $curl_error = curl_error($ch);

    $http_code = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException(
            'Paystack connection failed: ' . $curl_error
        );
    }

    $data = json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (
        $http_code < 200 ||
        $http_code >= 300 ||
        !is_array($data) ||
        ($data['status'] ?? false) !== true ||
        !is_array($data['data'] ?? null)
    ) {
        throw new RuntimeException(
            'Paystack request failed: '
            . ($data['message'] ?? 'Unknown error')
        );
    }

    return $data['data'];
}