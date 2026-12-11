#!/usr/bin/env bash
source "$(dirname -- "${BASH_SOURCE[0]}")/../scripts/common.sh"

wp() { "${compose[@]}" --profile tools run --rm -T wpcli wp "$@"; }
