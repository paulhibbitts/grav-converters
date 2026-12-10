<?php
// A template for the GitHub app's secrets, used by token.php.
//
// 1. Copy this file as github-publish-secrets.php into the folder ABOVE the tools site's public folder (the
//    folder that holds index.html and github-publish/), so it can't be opened in a browser.
// 2. Replace the placeholder with the client secret from the GitHub app's page (Generate a new client secret).
//
// Never commit the real file – .gitignore leaves it out, in case it's ever copied into this folder.
return [
    'client_id' => 'Ov23lihcQLHiaOYaZ25s',
    'client_secret' => 'PASTE-THE-CLIENT-SECRET-HERE',
];
