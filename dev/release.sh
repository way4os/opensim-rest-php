#!/usr/bin/env bash
# Releases this project, from where it stands to the end (build-tools release). The executable of the client the clones use,
# bin/opensim-rest-cli, is first built again from the sources of the release (the last commit) and committed when it differs:
# a release never ships a stale one.

set -e
root="$(cd "$(dirname "$0")/.." && pwd)"
tool="$root/vendor/bin/build-tools"
[[ -x "$tool" ]] || { echo "build-tools is not installed: composer install" >&2; exit 1; }

if [[ "${1:-}" != status ]]; then
    [[ -z "$(git -C "$root" status --porcelain --untracked-files=no)" ]] || { echo "uncommitted changes, commit them first" >&2; exit 1; }
    sources=$(mktemp -d)
    trap 'rm -rf "$sources"' EXIT
    git -C "$root" archive HEAD | tar -x -C "$sources"
    php -d phar.readonly=off "$root/dev/build-phar.php" "$sources" "$sources/opensim-rest-cli.built" >/dev/null
    if ! php "$root/dev/build-phar.php" --same "$root/bin/opensim-rest-cli" "$sources/opensim-rest-cli.built"; then
        cp "$sources/opensim-rest-cli.built" "$root/bin/opensim-rest-cli"
        chmod 755 "$root/bin/opensim-rest-cli"
        git -C "$root" add bin/opensim-rest-cli
        git -C "$root" commit -q -m "update (phar): bin/opensim-rest-cli built from the sources of the release" -- bin/opensim-rest-cli
        echo "bin/opensim-rest-cli built again from the sources and committed"
    fi
fi

exec "$tool" release "$@"
