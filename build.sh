#!/usr/bin/env bash
# Membuat file zip siap upload ke WordPress (Plugins/Themes → Add New → Upload).
set -e
cd "$(dirname "$0")"
mkdir -p dist
(cd plugin && zip -qr ../dist/eventchecklist-plugin.zip eventchecklist)
(cd theme && zip -qr ../dist/eventchecklist-theme.zip eventchecklist-theme)
ls -la dist
