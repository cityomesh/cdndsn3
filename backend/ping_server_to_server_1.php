<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';

if (!$to) {
    echo json_encode(["status" => "error", "message" => "No server specified"]);
    exit;
}

// -----------------------------
// PING TEST
// -----------------------------
$output = [];
exec("ping -c 5 " . escapeshellarg($to), $output, $retval);

$pings = [];
foreach ($output as $line) {
    if (preg_match('/time=([\d\.]+)/', $line, $m)) {
        $pings[] = floatval($m[1]);
    }
}

$ping   = count($pings) ? array_sum($pings) / count($pings) : 0;
$jitter = count($pings) ? max($pings) - min($pings) : 0;

// -----------------------------
// DOWNLOAD TEST (Dynamic)
// -----------------------------
$downloadSizeMB = 100; // adjust MB
$downloadUrl = "http://$to/MainCdnServer/backend/garbage.php?ckSize=$downloadSizeMB";

$ch = curl_init($downloadUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 300); // ample time

$start = microtime(true);
$data  = curl_exec($ch);
$end   = microtime(true);
curl_close($ch);

$downloadSpeed = 0;
if ($data !== false) {
    $time = $end - $start;
    if ($time > 0) {
        $downloadSpeed = round(($downloadSizeMB * 8) / $time, 2); // Mbps
    }
}

// -----------------------------
// UPLOAD TEST (Dynamic like Download)
// -----------------------------
$uploadSizeMB = 50; // adjust MB
$uploadUrl = "http://$to/MainCdnServer/backend/empty.php";

// Generate exact MB payload dynamically
$block = str_repeat("A", 1024 * 1024); // 1MB block
$payload = str_repeat($block, $uploadSizeMB);

$ch = curl_init($uploadUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 300);

$start = microtime(true);
$resp  = curl_exec($ch);
$end   = microtime(true);
curl_close($ch);

$uploadSpeed = 0;
if ($resp !== false) {
    $time = $end - $start;
    if ($time > 0) {
        $uploadSpeed = round(($uploadSizeMB * 8) / $time, 2); // Mbps
    }
}

// -----------------------------
// FINAL JSON OUTPUT
// -----------------------------
echo json_encode([
    "status"        => "ok",
    "from"          => $from ?: $_SERVER['SERVER_ADDR'],
    "to"            => $to,
    "ping_ms"       => round($ping, 2),
    "jitter_ms"     => round($jitter, 2),
    "download_mbps" => $downloadSpeed,
    "upload_mbps"   => $uploadSpeed
]);