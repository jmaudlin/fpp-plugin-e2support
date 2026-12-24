<?php
$e2 = ['server' => '', 'name' => '', 'state' => 'unknown', 'enrolled' => '0', 'last' => '', 'at' => '', 'said' => ''];
exec('sudo -n /bin/bash ' . escapeshellarg(__DIR__ . '/scripts/e2support.sh') . ' status 2>/dev/null', $e2Lines);
foreach ($e2Lines as $e2Line) {
    [$e2Key, $e2Value] = array_pad(explode('=', $e2Line, 2), 2, '');
    $e2[$e2Key] = $e2Value;
}
$e2Key = require __DIR__ . '/key.php';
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
<div id="e2State" role="status" data-last="<?= $e2Text($e2['last']) ?>" data-at="<?= $e2Text($e2['at']) ?>" data-said="<?= $e2Text($e2['said']) ?>" style="max-width: 48rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; color: #fff; background: <?= $e2Connected ? '#17663a' : '#8a4b00' ?>">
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

    // FPP can lose the reply although the work goes on. Reading this page again tells how it ended.
    function followUp(tries) {
        show('FPP lost the reply. Checking how it went...');
        fetch(location.href, { cache: 'no-store' }).then(function (r) { return r.text(); }).then(function (html) {
            var state = new DOMParser().parseFromString(html, 'text/html').getElementById('e2State');
            var last = state ? state.dataset.last : '';
            // An older result means the request never reached the script.
            if (last && state.dataset.at !== document.getElementById('e2State').dataset.at) {
                try { sessionStorage.setItem('e2Result', state.dataset.said || (last === 'ok' ? 'Done.' : 'That did not work.')); } catch (e) { }
                location.reload();
            } else { again(); }
        }).catch(again);
        function again() {
            if (tries > 0) { setTimeout(function () { followUp(tries - 1); }, 3000); return; }
            show('No result after three minutes. Reload the page to see the state.');
            buttons.forEach(function (b) { b.disabled = false; });
        }
    }

    function run(action, token, message) {
        buttons.forEach(function (b) { b.disabled = true; });
        show(message);
        fetch('api/plugin/<?= rawurlencode(basename(__DIR__)) ?>/action', {
            method: 'POST',
            body: new URLSearchParams({ key: '<?= $e2Text($e2Key) ?>', action: action, token: token })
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
                if (!end && action === 'connect') { followUp(60); return; }
                show((end ? '' : 'FPP gave an unexpected answer (HTTP ' + response.status + ').\n') + (said || (end && end[1] === 'ok' ? 'Nothing to show.' : 'That did not work, and there is no message.')));
                buttons.forEach(function (b) { b.disabled = false; });
            });
        }).catch(function (error) {
            if (action === 'connect') { followUp(60); return; }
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
