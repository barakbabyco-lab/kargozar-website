<?php
declare(strict_types=1);

// Fixed-file download endpoint for the official Hesabdar Jame installer.
$file = __DIR__ . '/stable/HesabdarJame-Setup.exe';
$name = 'HesabdarJame-Setup.exe';

if (!is_file($file) || !is_readable($file)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Installer file is not currently available.";
    exit;
}

$size = filesize($file);
if ($size === false) {
    http_response_code(500);
    exit;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . $size);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
