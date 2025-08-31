<?php
function appcfg(string $key, $default = null) {
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/app.php';
        $cfg = is_file($file) ? include $file : [];
        if (!is_array($cfg)) $cfg = [];
    }
    return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
}
