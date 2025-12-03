<?php
// rate_limit.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

function get_client_ip(): string {
    // Simple version – you can enhance if behind proxy/load balancer
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function enforce_rate_limit(string $endpoint) {
    $pdo = get_pdo();
    $ip = get_client_ip();

    $now = time();
    $windowSize = RATE_LIMIT_WINDOW_SEC;
    $maxRequests = RATE_LIMIT_REQUESTS;

    // Integer floor window start
    $windowStart = intdiv($now, $windowSize) * $windowSize;

    // Check if record exists
    $sql = "SELECT id, count FROM api_rate_limits 
            WHERE ip = :ip AND endpoint = :endpoint AND window_start = :window_start
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':ip' => $ip,
        ':endpoint' => $endpoint,
        ':window_start' => $windowStart
    ]);
    $row = $stmt->fetch();

    if ($row) {
        if ($row['count'] >= $maxRequests) {
            http_response_code(429);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => 'Rate limit exceeded. Please try again later.'
            ]);
            exit;
        } else {
            // Increment
            $update = $pdo->prepare("UPDATE api_rate_limits SET count = count + 1 WHERE id = :id");
            $update->execute([':id' => $row['id']]);
        }
    } else {
        // Insert new window
        $insert = $pdo->prepare(
            "INSERT INTO api_rate_limits (ip, endpoint, window_start, count) 
             VALUES (:ip, :endpoint, :window_start, 1)"
        );
        $insert->execute([
            ':ip' => $ip,
            ':endpoint' => $endpoint,
            ':window_start' => $windowStart
        ]);
    }
}
