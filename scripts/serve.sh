#!/usr/bin/env bash

# TelUFound - starts the dev server with PHP upload limits large enough for 5 MB photos.

set -euo pipefail

cd "$(dirname "$0")/.."

default_scan_dir="$(php --ini | sed -n 's#^Scan for additional .ini files in: ##p')"
overlay_dir="${PWD}/php.d"

if [ -n "${PHP_INI_SCAN_DIR:-}" ]; then
    scan_dir="${PHP_INI_SCAN_DIR}"
elif [ -n "${default_scan_dir}" ]; then
    scan_dir="${default_scan_dir}"
else
    scan_dir=""
fi

if [ -n "${scan_dir}" ]; then
    export PHP_INI_SCAN_DIR="${scan_dir}:${overlay_dir}"
else
    export PHP_INI_SCAN_DIR="${overlay_dir}"
fi

exec php artisan serve "$@"
