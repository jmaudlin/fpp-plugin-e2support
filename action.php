<?php
// Called by status.php (as plugin.php?...&page=action.php&nopage=1): runs scripts/e2support.sh and returns its output.
header('Content-Type: text/plain; charset=UTF-8');

// The custom header keeps other web sites from posting here through a visitor's browser.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_E2_SUPPORT'] ?? '') !== '1') {
    http_response_code(405);
    exit("Not allowed\n");
}

$action = $_POST['action'] ?? '';
if (!in_array($action, ['connect', 'restart', 'log'], true)) {
    http_response_code(400);
    exit("Unknown action\n");
}

// Finish even if the page is closed: a half-done install is worse than an unseen one.
ignore_user_abort(true);
set_time_limit(0);

$token = trim(is_string($_POST['token'] ?? null) ? $_POST['token'] : '');
$process = proc_open(
    ['sudo', '-n', '/bin/bash', __DIR__ . '/scripts/e2support.sh', $action],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
    $pipes
);
if (!is_resource($process)) {
    http_response_code(500);
    exit("Could not start the script\nresult=failed\n");
}
fwrite($pipes[0], $token . "\n");
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$ok = proc_close($process) === 0;
if (!$ok) {
    http_response_code(500);
}
// The page goes by this last line, not by the status: other output may have come first and fixed the status.
echo rtrim($output) . "\nresult=" . ($ok ? 'ok' : 'failed') . "\n";
exit;
