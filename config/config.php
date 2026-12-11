<?php
declare(strict_types=1);
define('APP_NAME', 'GadgetShop');
$documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$publicRoot = str_replace('\\', '/', realpath(dirname(__DIR__) . '/public') ?: '');
$baseUrl = '/';
if ($documentRoot !== '' && $publicRoot !== '' && strcasecmp(substr($publicRoot, 0, strlen($documentRoot)), $documentRoot) === 0) {
    $baseUrl = substr($publicRoot, strlen(rtrim($documentRoot, '/')));
}
define('BASE_URL', rtrim($baseUrl, '/') ?: '/');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gadgetshop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('UPLOAD_PATH', dirname(__DIR__) . '/public/uploads/');
date_default_timezone_set('Asia/Jakarta');
