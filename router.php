<?php
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

if (preg_match('/\.(json|log)$/i', $path)) {
    http_response_code(403);
    echo 'Access denied';
    return true;
}

if (preg_match('/^\/data\//i', $path)) {
    http_response_code(403);
    echo 'Access denied';
    return true;
}

return false;
