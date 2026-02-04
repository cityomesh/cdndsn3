<?php
// ? Allow cross-origin
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// ? Disable compression & buffering
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');
@ini_set('output_handler', '');

// ? Disable cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// ? Force binary stream
header('Content-Type: application/octet-stream');
header('Content-Encoding: identity');

// -----------------------------
// Get ckSize param (in MB)
// Default ? 100MB
// -----------------------------
$sizeMB = isset($_GET['ckSize']) ? intval($_GET['ckSize']) : 100;
if ($sizeMB <= 0) $sizeMB = 100;     // fallback
if ($sizeMB > 2048) $sizeMB = 2048;  // max 2GB limit for safety

// Generate 1MB random block
$block = random_bytes(1024 * 1024);

// Stream exact $sizeMB MB
for ($i = 0; $i < $sizeMB; $i++) {
    echo $block;
    flush();
    if (function_exists("ob_flush")) ob_flush();
}

// ? Done (client measures total time)
exit;