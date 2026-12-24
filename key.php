<?php
// The key that shows a request comes from this plugin's page: other web sites can make a visitor's browser post to FPP, but
// can't read the page. It is sent in the body, because a custom header or a status code does not survive on every player.
return (function () {
    $file = sys_get_temp_dir() . '/fpp-e2support-page-key';
    $key = trim((string) @file_get_contents($file));
    if (strlen($key) !== 32) {
        $key = bin2hex(random_bytes(16));
        if (@file_put_contents($file, $key, LOCK_EX) === false) {
            return '';
        }
        @chmod($file, 0600);
    }
    return $key;
})();
