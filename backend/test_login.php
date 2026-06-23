<?php
$payload = json_encode([
    'email' => 'venkat',
    'password' => 'venkat'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
        'content' => $payload,
        'timeout' => 10,
    ]
]);

$response = file_get_contents('http://127.0.0.1:8000/api/login', false, $context);
if ($response === false) {
    echo "REQUEST_FAILED\n";
} else {
    echo $response . "\n";
}
