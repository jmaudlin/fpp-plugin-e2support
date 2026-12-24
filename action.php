<?php
// Runs scripts/e2support.sh for status.php and returns its output. Reached through api.php.
// The last line is always result=ok or result=failed. The page goes by that, not by the HTTP status.
header('Content-Type: text/plain; charset=UTF-8');

$form = $_POST;
if (!$form) {
    parse_str((string) file_get_contents('php://input'), $form);
}
$text = fn($name) => is_string($form[$name] ?? null) ? trim($form[$name]) : '';

$key = require __DIR__ . '/key.php';
if ($key === '' || !hash_equals($key, $text('key'))) {
    // Says what arrived, so a player that changes requests on the way can be told from an old page.
    exit('FPP did not pass on this page\'s key. Reload the page and try again. ('
        . ($_SERVER['REQUEST_METHOD'] ?? '?') . ', ' . count($form) . ' fields, key '
        . ($key === '' ? 'could not be stored' : ($text('key') === '' ? 'missing' : 'different')) . ")\nresult=failed\n");
}

$action = $text('action');
if (!in_array($action, ['connect', 'restart', 'log'], true)) {
    exit("Unknown action\nresult=failed\n");
}

// Finish even if the page is closed: a half-done install is worse than an unseen one.
ignore_user_abort(true);
set_time_limit(0);

$process = proc_open(
    ['sudo', '-n', '/bin/bash', __DIR__ . '/scripts/e2support.sh', $action],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
    $pipes
);
if (!is_resource($process)) {
    exit("Could not start the script\nresult=failed\n");
}
fwrite($pipes[0], str_replace(["\r", "\n"], ' ', $text('token')) . "\n");
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$ok = proc_close($process) === 0;
echo rtrim($output) . "\nresult=" . ($ok ? 'ok' : 'failed') . "\n";
exit;
