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
<?php // Own colors: FPP 9 gives its alert boxes white text on a pale background. ?>
<div id="e2State" role="status" style="max-width: 48rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; color: #fff; background: <?= $e2Connected ? '#17663a' : '#8a4b00' ?>">
    <?= $e2Text($e2States[$e2['state']] ?? $e2States['unknown']) ?>
</div>
<pre id="e2Output" aria-live="polite" style="max-width: 48rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 6px; white-space: pre-wrap; color: #fff; background: #1f2430">The buttons on this page are not working: its script did not run. Reload the page, or try another browser.</pre>
<table class="table" style="max-width: 40rem">
    <tr><th scope="row">Name in the console</th><td><?= $e2Text($e2['name']) ?></td></tr>
    <tr><th scope="row">Support server</th><td><?= $e2Text($e2['server']) ?></td></tr>
</table>

<?php if ($e2['state'] === 'running' || $e2['state'] === 'stopped'): ?>
<p>
    <button type="button" class="buttons" id="e2Restart">Restart the agent</button>
    <button type="button" class="buttons" id="e2Log">Show the agent's log</button>
</p>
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

<script>
(function () {
    var output = document.getElementById('e2Output');
    var buttons = document.querySelectorAll('#e2Restart, #e2Log, #e2Connect button');

    function show(text) {
        output.textContent = text;
        output.hidden = !text;
        if (text) output.scrollIntoView({ block: 'nearest' });
    }

    // What the last action said, kept across the reload that refreshes the state above.
    var last = '';
    try { last = sessionStorage.getItem('e2Result') || ''; sessionStorage.removeItem('e2Result'); } catch (e) { }
    show(last);

    function run(action, token, message) {
        buttons.forEach(function (b) { b.disabled = true; });
        show(message);
        fetch('plugin.php?plugin=<?= rawurlencode(basename(__DIR__)) ?>&page=action.php&nopage=1', {
            method: 'POST',
            headers: { 'X-E2-Support': '1' },
            body: new URLSearchParams({ action: action, token: token })
        }).then(function (response) {
            return response.text().then(function (text) {
                // action.php ends with this line; without it, something else answered.
                var end = /\s*result=(ok|failed)\s*$/.exec(text);
                var said = (end ? text.slice(0, end.index) : text.slice(0, 1000)).trim();
                if (end && end[1] === 'ok' && action !== 'log') {
                    try { sessionStorage.setItem('e2Result', said || 'Done.'); } catch (e) { }
                    location.reload();
                    return;
                }
                show((end ? '' : 'FPP gave an unexpected answer (HTTP ' + response.status + ').\n') + (said || (end && end[1] === 'ok' ? 'Nothing to show.' : 'That did not work, and there is no message.')));
                buttons.forEach(function (b) { b.disabled = false; });
            });
        }).catch(function (error) {
            show('FPP did not answer: ' + error.message);
            buttons.forEach(function (b) { b.disabled = false; });
        });
    }

    document.getElementById('e2Connect').addEventListener('submit', function (event) {
        event.preventDefault();
        run('connect', document.getElementById('e2Token').value.trim(), 'Downloading and connecting. This takes a minute or two...');
    });
    var restart = document.getElementById('e2Restart');
    if (restart) restart.addEventListener('click', function () { run('restart', '', 'Restarting...'); });
    var log = document.getElementById('e2Log');
    if (log) log.addEventListener('click', function () { run('log', '', 'Reading the log...'); });
})();
</script>
