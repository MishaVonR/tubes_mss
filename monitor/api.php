<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
}

function dockerGet(string $path): array
{
    $socketPath = getenv('DOCKER_SOCKET') ?: '/var/run/docker.sock';
    $handle = curl_init('http://localhost' . $path);
    if ($handle === false) {
        throw new RuntimeException('Unable to initialize Docker API request.');
    }

    curl_setopt_array($handle, [
        CURLOPT_UNIX_SOCKET_PATH => $socketPath,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
    ]);

    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    if ($body === false) {
        throw new RuntimeException('Docker socket request failed: ' . $error);
    }
    if ($status >= 400) {
        throw new RuntimeException('Docker Engine API returned HTTP ' . $status);
    }

    $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($payload)) {
        throw new RuntimeException('Docker Engine API returned an invalid response.');
    }

    return $payload;
}

function containerMetrics(array $container): array
{
    if (($container['State'] ?? '') !== 'running') {
        return [null, null];
    }

    $id = $container['Id'] ?? '';
    if (!is_string($id) || $id === '') {
        throw new RuntimeException('Docker returned a container without an ID.');
    }

    $stats = dockerGet('/containers/' . rawurlencode($id) . '/stats?stream=false');
    $cpuStats = $stats['cpu_stats'] ?? [];
    $previousCpuStats = $stats['precpu_stats'] ?? [];
    $cpuUsage = $cpuStats['cpu_usage'] ?? [];
    $previousCpuUsage = $previousCpuStats['cpu_usage'] ?? [];

    $cpuDelta = ($cpuUsage['total_usage'] ?? 0) - ($previousCpuUsage['total_usage'] ?? 0);
    $systemDelta = ($cpuStats['system_cpu_usage'] ?? 0) - ($previousCpuStats['system_cpu_usage'] ?? 0);
    $cpuCount = $cpuStats['online_cpus'] ?? count($cpuUsage['percpu_usage'] ?? []);
    $cpuPercent = $systemDelta > 0 && $cpuDelta >= 0
        ? round($cpuDelta / $systemDelta * $cpuCount * 100, 1)
        : 0;

    $memoryStats = $stats['memory_stats'] ?? [];
    $memoryUsage = $memoryStats['usage'] ?? null;
    $memoryLimit = $memoryStats['limit'] ?? null;
    $memory = is_numeric($memoryUsage) && is_numeric($memoryLimit)
        ? ['usage' => $memoryUsage, 'limit' => $memoryLimit]
        : null;

    return [$cpuPercent, $memory];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'Only GET requests are supported.']);
}

try {
    $containers = dockerGet('/containers/json?all=1');
    $result = [];

    foreach ($containers as $container) {
        if (!is_array($container)) {
            throw new RuntimeException('Docker Engine API returned an invalid container entry.');
        }

        try {
            [$cpuPercent, $memory] = containerMetrics($container);
            $metricsError = null;
        } catch (RuntimeException | JsonException $error) {
            $cpuPercent = null;
            $memory = null;
            $metricsError = $error->getMessage();
        }

        $id = $container['Id'] ?? '';
        $names = $container['Names'] ?? [];
        $result[] = [
            'id' => is_string($id) ? substr($id, 0, 12) : '',
            'name' => isset($names[0]) && is_string($names[0])
                ? ltrim($names[0], '/')
                : (is_string($id) ? substr($id, 0, 12) : ''),
            'image' => is_string($container['Image'] ?? null) ? $container['Image'] : '',
            'state' => is_string($container['State'] ?? null) ? $container['State'] : 'unknown',
            'status' => is_string($container['Status'] ?? null) ? $container['Status'] : '',
            'cpu_percent' => $cpuPercent,
            'memory' => $memory,
            'metrics_error' => $metricsError,
        ];
    }

    respond(200, ['containers' => $result]);
} catch (RuntimeException | JsonException $error) {
    respond(503, ['error' => 'Unable to read Docker container data: ' . $error->getMessage()]);
}
