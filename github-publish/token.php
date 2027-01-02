<?php
// Publish to GitHub – the one web server piece of Docsify Site Starter.
//
// GitHub sends people back here after they choose Authorize in the sign-in popup. This page trades GitHub's
// one-time code for a sign-in token (which needs the app's secret, kept on the web server), hands the token to
// the Site Starter tab that opened the popup, and closes the popup. Nothing is saved here.
//
// local/token.php uses this same page for testing at http://localhost:8790, by setting SITE_STARTER_ADDRESS and
// REDIRECT_ADDRESS before it includes this file.

// Where the token is sent: only Site Starter's own addresses can receive it
if (!defined('SITE_STARTER_ADDRESS')) {
    define('SITE_STARTER_ADDRESS', 'https://docsify-site-starter.net');
    // its address before January 2027, so publishing works before and after the move
    define('EARLIER_ADDRESS', 'https://docsify-site-starter.hibbittsdesign.org');
}
// This page's own address, as listed in the GitHub app's redirect URIs (GitHub checks they match)
if (!defined('REDIRECT_ADDRESS')) {
    define('REDIRECT_ADDRESS', 'https://tools.hibbittsdesign.org/github-publish/token.php');
}

// The sign-in code and token must never be kept by a browser. (The host already sends X-Frame-Options and
// Referrer-Policy; sending them again here gave two different values, which browsers may ignore – so this page's
// address is kept from other sites with the referrer line in the page itself, below.)
header('Cache-Control: no-store');

// Shows a short page that sends $message to the Site Starter tab, if it's still open, then closes the popup.
// The message is written as JSON, with < > & ' " escaped, so nothing in it can break out of the script.
function sendToSiteStarter($message, $note)
{
    $json = json_encode($message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $addresses = [SITE_STARTER_ADDRESS];
    if (defined('EARLIER_ADDRESS')) {
        $addresses[] = EARLIER_ADDRESS;
    }

    // The browser delivers a message only when the tab is at the address named, so the others go nowhere
    $sendLines = '';
    foreach ($addresses as $address) {
        $sendLines .= 'window.opener.postMessage(' . $json . ', ' . json_encode($address) . '); ';
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="referrer" content="no-referrer"><title>Docsify Site Starter</title></head>';
    echo '<body style="font-family: sans-serif; padding: 2rem;"><p>' . htmlspecialchars($note) . '</p>';
    echo '<script>if (window.opener) { ' . $sendLines . 'window.close(); }</script>';
    echo '</body></html>';
    exit;
}

// The state value Site Starter made for this sign-in: passed back as it is, so Site Starter can check the reply
// is for the sign-in it started. Only letters and numbers are accepted (Site Starter makes a 32-character one).
$state = isset($_GET['state']) ? $_GET['state'] : '';
if (!preg_match('/^[A-Za-z0-9]{16,64}$/', $state)) {
    $state = '';
}

// Opened directly, not through GitHub's sign-in
if ($state === '' || (!isset($_GET['code']) && !isset($_GET['error']))) {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="referrer" content="no-referrer"><title>Docsify Site Starter</title></head>';
    echo '<body style="font-family: sans-serif; padding: 2rem;"><p>Nothing to do here – this page is used by ';
    echo '<a href="https://docsify-site-starter.net/">Docsify Site Starter</a> when publishing to GitHub.</p></body></html>';
    exit;
}

// They chose Cancel on GitHub's page (GitHub sends error=access_denied)
if (isset($_GET['error'])) {
    sendToSiteStarter(['source' => 'site-starter-github', 'state' => $state, 'error' => 'cancelled'],
        'Sign-in cancelled. You can close this window.');
}

// The app's ID and secret, from a file one folder ABOVE the tools site's public folder, so it can never be
// opened in a browser or committed with the site (see secrets-example.php)
$secretsFile = __DIR__ . '/../../github-publish-secrets.php';
if (!is_file($secretsFile)) {
    sendToSiteStarter(['source' => 'site-starter-github', 'state' => $state, 'error' => 'not-set-up'],
        'Publishing isn\'t set up yet. You can close this window.');
}
$secrets = require $secretsFile;

// Trade GitHub's one-time code for a token. GitHub answers in JSON when asked to.
$request = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Accept: application/json\r\nContent-Type: application/x-www-form-urlencoded\r\nUser-Agent: Docsify-Site-Starter\r\n",
        'content' => http_build_query([
            'client_id' => $secrets['client_id'],
            'client_secret' => $secrets['client_secret'],
            'code' => $_GET['code'],
            'redirect_uri' => REDIRECT_ADDRESS,
        ]),
        'timeout' => 15,
        'ignore_errors' => true,   // read GitHub's answer even when it's an error
    ],
]);
$answer = @file_get_contents('https://github.com/login/oauth/access_token', false, $request);
$reply = $answer === false ? null : json_decode($answer, true);

// GitHub couldn't be reached, or the code was refused (such as one used twice, or older than 10 minutes)
if (!is_array($reply) || empty($reply['access_token'])) {
    sendToSiteStarter(['source' => 'site-starter-github', 'state' => $state, 'error' => 'no-token'],
        'GitHub didn\'t complete the sign-in. Close this window and try again.');
}

sendToSiteStarter(['source' => 'site-starter-github', 'state' => $state, 'token' => $reply['access_token']],
    'Signed in. You can close this window.');
