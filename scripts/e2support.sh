#!/bin/bash
# Installs and looks after the E2 Support agent on a Falcon Player (FPP) device. Run as root.
#
#   e2support.sh connect      Reads an enrollment token from standard input, downloads the agent and connects this player.
#   e2support.sh sync         Keeps a copy of the agent under media/, and puts the agent back if it is gone (see below).
#   e2support.sh status       Prints key=value lines for the plugin's page.
#   e2support.sh restart      Restarts the agent.
#   e2support.sh log          Prints the end of the agent's log.
#   e2support.sh uninstall    Removes the agent, its settings and the copy.
#
# Why a copy: an FPP OS upgrade (.fppos) replaces /opt, /etc and /var but leaves /home/fpp/media alone. The copy lets the
# player come back as the same device after an upgrade, without a new token. It holds the device's credential, so it is
# only kept where the file system can restrict it to root.
#
# Everything this script deletes is written out as a full path, never built from a variable: it runs as root.
set -u
umask 077

SERVICE=e2support-agent
PREFIX=/opt/e2support
CONFIG=/etc/e2support/agent.json
CREDENTIAL=/var/lib/e2support/device.json
UNIT=/etc/systemd/system/e2support-agent.service
DROPIN=/etc/systemd/system/e2support-agent.service.d
DATA=/home/fpp/media/plugindata/fpp-e2support
COPY=/home/fpp/media/plugindata/fpp-e2support/agent
DOWNLOAD=/home/fpp/media/plugindata/fpp-e2support/download
HERE=$(cd "$(dirname "$0")/.." && pwd)
# What the last connect said, ending in result=ok or result=failed: the reply to the page can get lost in FPP.
LAST=/run/e2support-connect.log
SERVER=$(head -n 1 "$HERE/server" 2>/dev/null)

log() { echo "E2 Support: $*"; }
fail() { echo "E2 Support: $*" >&2; exit 1; }

# Which build this system can run. A 32-bit FPP image often runs a 64-bit kernel, so uname alone gives the wrong answer.
architecture() {
  case "$(uname -m)" in armv6*) fail "this Raspberry Pi model is too old for the agent (it needs a Pi 2, Zero 2 W or newer)" ;; esac
  case "$(dpkg --print-architecture 2>/dev/null || uname -m)" in
    amd64|x86_64) echo x64 ;;
    arm64|aarch64) echo arm64 ;;
    armhf|armv7*) echo arm ;;
    *) fail "this device's processor ($(uname -m)) is not supported" ;;
  esac
}

installed() { [ -x "$PREFIX/E2Agent" ] && [ -f "$UNIT" ]; }

# The show comes first: the agent gives way to fppd whenever both want the processor.
yield_to_show() {
  mkdir -p "$DROPIN"
  printf '[Service]\nNice=10\nCPUWeight=20\nIOWeight=20\n' > "$DROPIN/fpp.conf"
  chmod 755 "$DROPIN"
  chmod 644 "$DROPIN/fpp.conf"
}

# Copies a file only if it changed, through a temporary name so a power cut can't leave half a file.
refresh() {
  if [ -f "$2" ] && [ "$(stat -c '%s %Y' "$1")" = "$(stat -c '%s %Y' "$2")" ]; then return 0; fi
  cp -p "$1" "$2.new" && mv -f "$2.new" "$2"
}

save() {
  installed || return 0
  mkdir -p "$COPY"
  # FPP hands everything under media/ back to its own user at boot; take the copy back each time.
  chown -R root:root "$DATA" 2>/dev/null
  chmod 700 "$DATA" "$COPY" 2>/dev/null
  if [ "$(stat -c '%u %a' "$DATA")" != "0 700" ]; then
    rm -rf /home/fpp/media/plugindata/fpp-e2support
    log "media/ is on a file system without permissions, so no copy is kept there; after an FPP OS upgrade this player needs a new token"
    return 0
  fi
  if ! { refresh "$PREFIX/E2Agent" "$COPY/E2Agent" && refresh "$PREFIX/install.sh" "$COPY/install.sh" \
      && refresh "$UNIT" "$COPY/$SERVICE.service" && refresh "$CONFIG" "$COPY/agent.json"; }; then
    log "could not update the copy under media/"
    return 1
  fi
  if [ -f "$CREDENTIAL" ]; then
    refresh "$CREDENTIAL" "$COPY/device.json"
  else
    # Not connected yet, or the device was removed in the console: don't bring an old credential back.
    rm -f /home/fpp/media/plugindata/fpp-e2support/agent/device.json
  fi
  sync
}

restore() {
  [ -f "$COPY/E2Agent" ] && [ -f "$COPY/install.sh" ] && [ -f "$COPY/agent.json" ] || return 0
  log "the agent is missing (FPP OS upgrade?); putting it back"
  mkdir -p /etc/e2support /var/lib/e2support
  chmod 700 /etc/e2support /var/lib/e2support
  install -m 600 -o root -g root "$COPY/agent.json" "$CONFIG"
  if [ -f "$COPY/device.json" ]; then install -m 600 -o root -g root "$COPY/device.json" "$CREDENTIAL"; fi
  yield_to_show
  sh "$COPY/install.sh" --skip-dependencies
}

clean_download() { rm -rf /home/fpp/media/plugindata/fpp-e2support/download; }

connect() {
  local token arch i
  IFS= read -r token
  # The console also shows the token inside install commands: take it out of a whole pasted line.
  if [[ "$token" =~ (ENROLLTOKEN=|--token[[:space:]]+)([A-Za-z0-9_-]+) ]]; then token=${BASH_REMATCH[2]}; fi
  token=${token//[[:space:]]/}
  [[ "$token" =~ ^[A-Za-z0-9_-]{43}$ ]] \
    || fail "that is not an enrollment token. It has 43 letters, digits, - or _, and this has ${#token} characters"
  [ -n "$SERVER" ] || fail "this plugin has no server address; install it again from the E2 Support console"
  arch=$(architecture) || exit 1

  # Not /tmp: FPP keeps that in memory, and small players have little of it.
  trap clean_download EXIT
  clean_download
  mkdir -p "$DOWNLOAD" || fail "could not write to $DATA"
  log "downloading the agent ($arch)"
  # The token goes in through standard input so it doesn't show in the process list.
  printf 'header = "E2-Enrollment-Token: %s"\n' "$token" \
    | curl -fsSL --proto '=https,http' --retry 3 -K - -o "$DOWNLOAD/agent.tar.gz" "$SERVER/api/agent/install/linux/$arch" \
    || fail "the download failed. The token may have expired or been revoked, or this player can't reach $SERVER"
  tar -xzf "$DOWNLOAD/agent.tar.gz" -C "$DOWNLOAD" || fail "the download is damaged; try again"

  yield_to_show
  # FPP has no desktop, so the screen control libraries are left out.
  sh "$DOWNLOAD/install.sh" --server "$SERVER" --token "$token" --skip-dependencies || exit 1

  log "connecting to $SERVER"
  for ((i = 0; i < 30; i++)); do
    [ -f "$CREDENTIAL" ] && break
    sleep 2
  done
  save
  [ -f "$CREDENTIAL" ] || fail "the agent runs but has not connected yet. It keeps trying; see: journalctl -u $SERVICE"
  log "done. This player is now in the E2 Support console as $(hostname)"
}

connect_and_note() {
  : > "$LAST"
  (connect) 2>&1 | tee "$LAST"
  if [ "${PIPESTATUS[0]}" -eq 0 ]; then echo "result=ok" >> "$LAST"; else echo "result=failed" >> "$LAST"; return 1; fi
}

status() {
  local end
  end=$(tail -n 1 "$LAST" 2>/dev/null)
  case "$end" in result=*) echo "last=${end#result=}"; echo "at=$(stat -c %Y "$LAST")" ;; esac
  echo "said=$(grep -v '^result=' "$LAST" 2>/dev/null | tail -n 1)"
  echo "server=$SERVER"
  echo "name=$(hostname)"
  if ! installed; then echo "state=missing"; return; fi
  if systemctl is-active --quiet "$SERVICE"; then echo "state=running"; else echo "state=stopped"; fi
  if [ -f "$CREDENTIAL" ]; then echo "enrolled=1"; else echo "enrolled=0"; fi
}

uninstall() {
  if [ -f "$PREFIX/install.sh" ]; then sh "$PREFIX/install.sh" --uninstall --purge; fi
  rm -rf /etc/systemd/system/e2support-agent.service.d
  rm -rf /home/fpp/media/plugindata/fpp-e2support
  systemctl daemon-reload
}

[ "$(id -u)" -eq 0 ] || fail "run this as root (sudo $0 ...)"
case "${1:-}" in
  connect) connect_and_note ;;
  sync) if installed; then save; else restore; fi ;;
  status) status ;;
  restart) systemctl restart "$SERVICE" && log "restarted" ;;
  log) journalctl -u "$SERVICE" -n 60 --no-pager -o cat ;;
  uninstall) uninstall ;;
  *) sed -n '2,9p' "$0"; exit 64 ;;
esac
