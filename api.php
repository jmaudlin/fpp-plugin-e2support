<?php
// FPP loads this file on every request to its API, so it only names the endpoint: POST api/plugin/fpp-e2support/action.
if (!function_exists('getEndpointsfppe2support')) {
    function getEndpointsfppe2support()
    {
        return [['method' => 'POST', 'endpoint' => 'action', 'callback' => 'fppe2supportAction']];
    }

    function fppe2supportAction()
    {
        require __DIR__ . '/action.php';
    }
}
