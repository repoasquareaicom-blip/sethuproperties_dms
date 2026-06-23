<?php
$users = [
    ['username' => 'superadmin', 'password' => 'sa'],
    ['username' => 'venkat', 'password' => 'venkat'],
    ['username' => 'sakthi', 'password' => 'sakthi'],
    ['username' => 'ramesh', 'password' => 'ramesh'],
];

foreach ($users as $user) {
    $payload = json_encode([
        'email' => $user['username'],
        'password' => $user['password'],
    ]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $payload,
            'timeout' => 10,
        ],
    ]);

    $response = @file_get_contents('http://127.0.0.1:8000/api/login', false, $context);
    if ($response === false) {
        echo $user['username'] . ': LOGIN_FAILED' . PHP_EOL;
    } else {
        echo $user['username'] . ': ' . $response . PHP_EOL;
    }
}
