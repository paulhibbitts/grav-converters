<?php
// For testing Publish to GitHub with Site Starter at http://localhost:8790: the same sign-in page, but the token
// goes to the local copy. Listed as the GitHub app's second redirect URI.
define('SITE_STARTER_ADDRESS', 'http://localhost:8790');
define('REDIRECT_ADDRESS', 'https://tools.hibbittsdesign.org/github-publish/local/token.php');
require __DIR__ . '/../token.php';
