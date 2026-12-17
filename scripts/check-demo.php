<?php

declare(strict_types=1);

$root = dirname(__DIR__);

/**
 * @param list<string> $command
 * @return array{int, string, string}
 */
function runCommand(array $command, string $workingDirectory, ?string $stdoutFile = null, ?string $stderrFile = null): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => $stdoutFile === null ? ['pipe', 'w'] : ['file', $stdoutFile, 'a'],
        2 => $stderrFile === null ? ['pipe', 'w'] : ['file', $stderrFile, 'a'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $workingDirectory);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start a demo process.');
    }

    fclose($pipes[0]);
    $stdout = isset($pipes[1]) && is_resource($pipes[1]) ? stream_get_contents($pipes[1]) : '';
    if (isset($pipes[1]) && is_resource($pipes[1])) {
        fclose($pipes[1]);
    }
    $stderr = isset($pipes[2]) && is_resource($pipes[2]) ? stream_get_contents($pipes[2]) : '';
    if (isset($pipes[2]) && is_resource($pipes[2])) {
        fclose($pipes[2]);
    }

    return [proc_close($process), is_string($stdout) ? $stdout : '', is_string($stderr) ? $stderr : ''];
}

/**
 * @return array{status: int, headers: list<string>, body: string}|null
 */
function requestUrl(string $url): ?array
{
    $options = stream_context_create([
        'http' => [
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 3,
        ],
    ]);
    $body = @file_get_contents($url, false, $options);
    $headers = $http_response_header;
    if (!isset($headers[0]) || preg_match('/^HTTP\/\S+\s+(\d{3})/', $headers[0], $match) !== 1) {
        return null;
    }

    return ['status' => (int) $match[1], 'headers' => $headers, 'body' => is_string($body) ? $body : ''];
}

function assertDemo(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * @param array{status: int, headers: list<string>, body: string}|null $response
 * @return array{status: int, headers: list<string>, body: string}
 */
function requireResponse(?array $response, string $message): array
{
    if ($response === null) {
        throw new RuntimeException($message);
    }

    return $response;
}

/** @param array{status: int, headers: list<string>, body: string} $response */
function responseHeader(array $response, string $name): ?string
{
    foreach ($response['headers'] as $line) {
        $separator = strpos($line, ':');
        if ($separator !== false && strcasecmp(trim(substr($line, 0, $separator)), $name) === 0) {
            return trim(substr($line, $separator + 1));
        }
    }

    return null;
}

[$quickStatus, $quickOutput, $quickError] = runCommand(
    [PHP_BINARY, $root . '/examples/quick-start.php'],
    $root,
);
assertDemo($quickStatus === 0, 'Quick Start failed: ' . $quickError);
assertDemo(str_contains($quickOutput, 'GouveaTech MVC is ready'), 'Quick Start output was incomplete.');

$socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
if (!is_resource($socket)) {
    throw new RuntimeException('Unable to reserve a local port: ' . $errorMessage, is_int($errorCode) ? $errorCode : 0);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
if (!is_string($address) || preg_match('/:(\d+)$/', $address, $portMatch) !== 1) {
    throw new RuntimeException('Unable to determine a local test port.');
}
$port = (int) $portMatch[1];
$baseUrl = 'http://127.0.0.1:' . $port;
$publicDirectory = $root . '/examples/web/public';
$stdoutLog = tempnam(sys_get_temp_dir(), 'gt-mvc-sapi-out-');
$stderrLog = tempnam(sys_get_temp_dir(), 'gt-mvc-sapi-err-');
if ($stdoutLog === false || $stderrLog === false) {
    throw new RuntimeException('Unable to create temporary server logs.');
}
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $publicDirectory],
    [
        0 => ['pipe', 'r'],
        1 => ['file', $stdoutLog, 'a'],
        2 => ['file', $stderrLog, 'a'],
    ],
    $pipes,
    $root,
);
if (!is_resource($server)) {
    @unlink($stdoutLog);
    @unlink($stderrLog);
    throw new RuntimeException('Unable to start the PHP built-in server.');
}
fclose($pipes[0]);

try {
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        if (requestUrl($baseUrl . '/api/health') !== null) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        throw new RuntimeException('The PHP built-in server did not become ready: ' . file_get_contents($stderrLog));
    }

    $home = requireResponse(requestUrl($baseUrl . '/'), 'GET / did not return a response.');
    assertDemo($home['status'] === 200, 'GET / must return 200.');
    assertDemo(str_starts_with(responseHeader($home, 'Content-Type') ?? '', 'text/html'), 'GET / must return an HTML content type.');
    assertDemo(str_contains($home['body'], '<h1>A calmer way to build</h1>'), 'The home page HTML is missing.');
    assertDemo(str_contains($home['body'], 'Desk Lamp'), 'The home view did not render its product card.');

    $about = requireResponse(requestUrl($baseUrl . '/about'), 'GET /about did not return a response.');
    assertDemo($about['status'] === 200 && str_contains($about['body'], 'About the studio'), 'GET /about failed.');

    $products = requireResponse(requestUrl($baseUrl . '/products'), 'GET /products did not return a response.');
    assertDemo($products['status'] === 200 && str_contains($products['body'], 'Field Notebook'), 'GET /products failed.');

    $product = requireResponse(requestUrl($baseUrl . '/products/101'), 'GET /products/101 did not return a response.');
    assertDemo($product['status'] === 200 && str_contains($product['body'], 'Desk Lamp'), 'GET /products/101 failed.');

    $contact = requireResponse(requestUrl($baseUrl . '/contact?name=%3Cscript%3E%22%20onfocus%3D%22x'), 'GET /contact did not return a response.');
    assertDemo($contact['status'] === 200, 'GET /contact failed.');
    assertDemo(str_contains($contact['body'], '&lt;script&gt;&quot; onfocus=&quot;x'), 'Contact input data was not escaped.');
    assertDemo(!str_contains($contact['body'], '<script>'), 'Untrusted contact input became executable HTML.');

    $health = requireResponse(requestUrl($baseUrl . '/api/health'), 'GET /api/health did not return a response.');
    $healthData = json_decode($health['body'], true);
    assertDemo($health['status'] === 200, 'GET /api/health failed.');
    assertDemo(str_starts_with(responseHeader($health, 'Content-Type') ?? '', 'application/json'), 'The health route must return a JSON content type.');
    assertDemo(is_array($healthData) && ($healthData['status'] ?? null) === 'ok', 'Health endpoint JSON is invalid.');

    $notFound = requireResponse(requestUrl($baseUrl . '/missing-page'), 'The unknown route did not return a response.');
    assertDemo($notFound['status'] === 404, 'Unknown routes must return 404.');
    assertDemo(str_starts_with(responseHeader($notFound, 'Content-Type') ?? '', 'text/html'), 'The 404 route must return an HTML content type.');
    assertDemo(str_contains($notFound['body'], '/missing-page'), 'The 404 template did not render its escaped path.');

    $failure = requireResponse(requestUrl($baseUrl . '/demo/error'), 'The synthetic exception did not return a response.');
    assertDemo($failure['status'] === 500, 'The synthetic exception must return 500.');
    assertDemo(str_starts_with(responseHeader($failure, 'Content-Type') ?? '', 'text/plain'), 'The public 500 response must use a plain-text content type.');
    assertDemo(str_contains($failure['body'], 'Internal Server Error'), 'The HTTP layer did not return its safe error response.');
    assertDemo(!str_contains($failure['body'], 'Synthetic demo exception'), 'The public error response exposed exception details.');

    $asset = requireResponse(requestUrl($baseUrl . '/assets/app.css'), 'The static stylesheet did not return a response.');
    assertDemo($asset['status'] === 200 && str_contains($asset['body'], '.site-header'), 'The static stylesheet did not load.');
    assertDemo(str_starts_with(responseHeader($asset, 'Content-Type') ?? '', 'text/css'), 'The static stylesheet must return a CSS content type.');
} finally {
    proc_terminate($server);
    proc_close($server);
    @unlink($stdoutLog);
    @unlink($stderrLog);
}

fwrite(STDOUT, "PASS: executable Quick Start and real SAPI routes, controllers, layout, components, escaping, JSON, 404, and safe 500.\n");
