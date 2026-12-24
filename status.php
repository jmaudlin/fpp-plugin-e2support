<?php
$e2 = ['server' => '', 'name' => '', 'state' => 'unknown', 'enrolled' => '0'];
exec('sudo -n /bin/bash ' . escapeshellarg(__DIR__ . '/scripts/e2support.sh') . ' status 2>/dev/null', $e2Lines);
foreach ($e2Lines as $e2Line) {
    [$e2Key, $e2Value] = array_pad(explode('=', $e2Line, 2), 2, '');
    $e2[$e2Key] = $e2Value;
}
$e2Text = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$e2Connected = $e2['state'] === 'running' && $e2['enrolled'] === '1';
$e2States = [
    'running' => $e2Connected
        ? 'The agent is running and this player is registered.'
        : 'The agent is running but this player is not registered yet. It needs a token.',
    'stopped' => 'The agent is installed but not running.',
    'missing' => 'The agent is not installed yet. It needs a token.',
    'unknown' => 'The state of the agent could not be read.',
];
?>
<div class="alert <?= $e2Connected ? 'alert-success' : 'alert-warning' ?>" role="status">
    <?= $e2Text($e2States[$e2['state']] ?? $e2States['unknown']) ?>
</div>
<table class="table" style="max-width: 40rem">
    <tr><th scope="row">Name in the console</th><td><?= $e2Text($e2['name']) ?></td></tr>
    <tr><th scope="row">Support server</th><td><?= $e2Text($e2['server']) ?></td></tr>
</table>

<?php if ($e2['state'] === 'running' || $e2['state'] === 'stopped'): ?>
<p><button type="button" class="buttons" id="e2Restart">Restart the agent</button></p>
<?php endif; ?>

<details <?= $e2Connected ? '' : 'open' ?>>
    <summary><?= $e2Connected ? 'Connect again with a new token' : 'Connect this player' ?></summary>
    <p>In the E2 Support console, open Clients, choose the client, then Installers and Create token. Copy the token and paste it here.</p>
    <form id="e2Connect">
        <label for="e2Token">Enrollment token</label>
        <input type="text" id="e2Token" required autocomplete="off" autocapitalize="off" spellcheck="false" size="48">
        <button type="submit" class="buttons btn-success">Connect</button>
    </form>
</details>
<pre id="e2Output" hidden aria-live="polite" style="margin-top: 1rem; white-space: pre-wrap"></pre>

<script>
(function () {
    var output = document.getElementById('e2Output');
    var buttons = document.querySelectorAll('#e2Restart, #e2Connect button');

    function run(action, token, message) {
        buttons.forEach(function (b) { b.disabled = true; });
        output.hidden = false;
        output.textContent = message;
        fetch('plugin.php?plugin=<?= rawurlencode(basename(__DIR__)) ?>&page=action.php&nopage=1', {
            method: 'POST',
            headers: { 'X-E2-Support': '1' },
            body: new URLSearchParams({ action: action, token: token })
        }).then(function (response) {
            return response.text().then(function (text) {
                if (response.ok) { location.reload(); return; }
                output.textContent = text || 'That did not work (HTTP ' + response.status + ').';
                buttons.forEach(function (b) { b.disabled = false; });
            });
        }).catch(function (error) {
            output.textContent = 'FPP did not answer: ' + error.message;
            buttons.forEach(function (b) { b.disabled = false; });
        });
    }

    document.getElementById('e2Connect').addEventListener('submit', function (event) {
        event.preventDefault();
        run('connect', document.getElementById('e2Token').value.trim(), 'Downloading and connecting. This takes a minute or two...');
    });
    var restart = document.getElementById('e2Restart');
    if (restart) restart.addEventListener('click', function () { run('restart', '', 'Restarting...'); });
})();
</script>
