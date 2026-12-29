<?php

/**
 * Send one request to the real PHP HTTP server on a loopback-only ephemeral
 * port. Emit the raw response and keep PHP errors separate from access logs.
 * SkeletonProcessRunner starts this script in a fresh, isolated workspace.
 */

declare(strict_types=1);

$method = $argv[1] ?? 'GET';

if (!in_array($method, ['GET', 'HEAD'], true)) {
    throw new InvalidArgumentException('Expected GET or HEAD.');
}

$server = proc_open(
    [
        PHP_BINARY,
        '-d', 'auto_prepend_file=',
        '-d', 'display_errors=1',
        '-d', 'log_errors=1',
        '-d', 'error_log="' . getcwd() . '/php-errors.log"',
        '-S', '127.0.0.1:0',
        '-t', 'public',
    ],
    [
        0 => ['pipe', 'r'],
        1 => ['file', 'server.log', 'a'],
        2 => ['file', 'server.log', 'a'],
    ],
    $pipes,
);

if (!is_resource($server)) {
    throw new RuntimeException('Unable to start the PHP development server.');
}

fclose($pipes[0]);

try {
    // Read the address assigned by the OS without reserving a port in advance.
    $deadline = microtime(true) + 5;
    $socket = false;

    do {
        $log = (string) file_get_contents('server.log');

        if (!proc_get_status($server)['running']) {
            throw new RuntimeException('PHP server stopped during startup. ' . $log);
        }

        if (preg_match('~http://127\.0\.0\.1:([1-9][0-9]*)~', $log, $matches)) {
            $socket = @stream_socket_client('tcp://127.0.0.1:' . $matches[1], $errno, $error, 1);

            if (is_resource($socket)) {
                break;
            }
        }

        usleep(20000);
    } while (microtime(true) < $deadline);

    if (!is_resource($socket)) {
        throw new RuntimeException('PHP server did not become ready. ' . $log);
    }

    try {
        stream_set_timeout($socket, 5);
        $request = "$method /api/status HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n";

        if (fwrite($socket, $request) !== strlen($request)) {
            throw new RuntimeException('Incomplete HTTP request.');
        }

        $response = stream_get_contents($socket);

        if ($response === false || stream_get_meta_data($socket)['timed_out']) {
            throw new RuntimeException('Unable to read the complete HTTP response.');
        }

        echo $response;
    } finally {
        fclose($socket);
    }
} finally {
    proc_terminate($server);
    proc_close($server);
}
