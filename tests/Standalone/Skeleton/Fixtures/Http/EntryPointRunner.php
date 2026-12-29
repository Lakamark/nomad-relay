<?php

/**
 * Execute the HTTP entry point in an isolated CLI process.
 * Keep the response body on stdout and record the PHP status separately.
 */

declare(strict_types=1);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/status';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';

require $argv[1] . '/public/index.php';

$statusCode = http_response_code();

if ($statusCode === false) {
    throw new RuntimeException('The HTTP response status was not set.');
}

if (file_put_contents($argv[1] . '/http-status.txt', (string) $statusCode) === false) {
    throw new RuntimeException('Unable to capture the HTTP response status.');
}
