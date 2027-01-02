<?php
// Publish to GitHub – revokes Site Starter's sign-in token as soon as publishing ends.
//
// GitHub's tokens for OAuth Apps last until they're revoked, and revoking one needs the app's secret, so it's done
// here. Site Starter sends the token straight after publishing (or after a cancel), so the token is only good for
// the few seconds publishing takes. A later publish still works: GitHub skips its Authorize screen for someone
// who has already approved the app. Nothing is saved here.

header('Cache-Control: no-store');

// Only Site Starter (and its local copy for testing) can use this page
$allowedOrigins = [
    'https://docsify-site-starter.net',
    'https://docsify-site-starter.hibbittsdesign.org',   // its address before January 2027
    'http://localhost:8790'
];
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (!in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);
    exit;
}
header('Access-Control-Allow-Origin: ' . $origin);
header('Vary: Origin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// The token is the whole body, sent as plain text (so the browser needs no extra permission check first).
// GitHub's tokens are letters, numbers and _ only, such as gho_ followed by 36 characters.
$token = trim(file_get_contents('php://input'));
if (!preg_match('/^[A-Za-z0-9_]{20,255}$/', $token)) {
    http_response_code(400);
    exit;
}

// The app's ID and secret, from the same file as token.php uses (one folder above the tools site's public folder)
$secretsFile = __DIR__ . '/../../github-publish-secrets.php';
if (!is_file($secretsFile)) {
    http_response_code(503);
    exit;
}
$secrets = require $secretsFile;

// GitHub's "delete an app token": the app signs in with its ID and secret, and names the token to revoke
$request = stream_context_create([
    'http' => [
        'method' => 'DELETE',
        'header' => 'Authorization: Basic ' . base64_encode($secrets['client_id'] . ':' . $secrets['client_secret']) . "\r\n" .
            "Accept: application/vnd.github+json\r\nContent-Type: application/json\r\nUser-Agent: Docsify-Site-Starter\r\n",
        'content' => json_encode(['access_token' => $token]),
        'timeout' => 15,
        'ignore_errors' => true,
    ],
]);
@file_get_contents('https://api.github.com/applications/' . rawurlencode($secrets['client_id']) . '/token', false, $request);

// GitHub answers 204 when the token is revoked (the first line of its reply holds the status)
$status = isset($http_response_header[0]) ? $http_response_header[0] : '';
http_response_code(strpos($status, ' 204') !== false ? 204 : 502);
