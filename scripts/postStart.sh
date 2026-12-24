#!/bin/bash
# FPP runs this each time fppd has started. Checking the agent happens in its own low-priority unit, so it neither holds
# up the show nor stops with fppd.
HERE=$(cd "$(dirname "$0")" && pwd)
SUDO=""
[ "$(id -u)" -eq 0 ] || SUDO="sudo -n"
$SUDO systemd-run --quiet --collect --unit e2support-fpp-sync --nice=15 /bin/bash "$HERE/e2support.sh" sync || true
