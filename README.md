# E2 Support plugin for Falcon Player (FPP)

Installs the E2 Support remote support agent on a Falcon Player, so your support team can see its health and logs, open a
terminal, move files and restart it. The agent runs as root and keeps an outbound connection to https://kaisupport.azurewebsites.net.

## Installing

1. In FPP, open **Content Setup > Plugin Manager** and paste this link into the search box:

   https://raw.githubusercontent.com/jmaudlin/fpp-plugin-e2support/main/pluginInfo.json

2. Install **E2 Support**.
3. Open **Status/Control > E2 Support**, paste the enrollment token from your support team and press **Connect**.

The plugin does nothing until it has a token. Uninstalling it removes the agent and its settings.

Needs FPP 9 or 10 on a Raspberry Pi 2, Zero 2 W or newer, or another ARMv7, ARM64 or x64 device.
