#!/bin/bash
# FPP runs this after installing or reinstalling the plugin. The agent needs a token first (the plugin's page asks for
# it, and the installer from the E2 Support console brings its own), so all there is to do here is bring back an agent
# this player already had.
exec /bin/bash "$(cd "$(dirname "$0")" && pwd)/e2support.sh" sync
