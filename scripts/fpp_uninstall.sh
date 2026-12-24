#!/bin/bash
# FPP runs this before deleting the plugin. On a Reinstall (FPP 10.4 and later say so) the agent stays.
[ "${FPP_PLUGIN_REINSTALL:-0}" = 1 ] && exit 0
exec /bin/bash "$(cd "$(dirname "$0")" && pwd)/e2support.sh" uninstall
