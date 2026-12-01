#!/usr/bin/env bash
# Uploads www/ to the hosting over SFTP.
#
#   deploy.sh               upload the files and remove the obsolete ones
#   deploy.sh --check       log in and list the remote directory, change nothing
#   deploy.sh --batch-only  print the sftp commands of an upload, do not connect
#
# Needs SFTP_HOST, SFTP_USER and SFTP_PASSWORD, except with --batch-only.
set -euo pipefail

github_dir="$(cd "$(dirname "$0")/.." && pwd)"
local_dir="$github_dir/../www"
remote_dir="www"
# The name under which the server key is stored in ovh_known_hosts.
host_key_name="ftp.cluster129.hosting.ovh.net"
mode="${1:-upload}"

list_files() {
    (cd "$local_dir" && find . -type f ! -name '.DS_Store' ! -name '.git*' | sed 's|^\./||' | LC_ALL=C sort)
}

put() {
    printf 'put "%s" "%s"\n' "$local_dir/$1" "$remote_dir/$1"
}

# Pages and scripts go last, so they never point at files that are not there yet.
upload_batch() {
    local files path
    files="$(list_files)"

    # A leading dash tells sftp to carry on when the command fails, here: the directory exists.
    printf -- '-mkdir "%s"\n' "$remote_dir"
    (cd "$local_dir" && find . -mindepth 1 -type d | sed 's|^\./||' | LC_ALL=C sort) | while read -r path; do
        printf -- '-mkdir "%s"\n' "$remote_dir/$path"
    done

    echo "$files" | grep -vE '(\.php|\.htaccess)$|^index\.html$' | while read -r path; do put "$path"; done
    # php/.htaccess protects config.php, so it must arrive first.
    put "php/.htaccess"
    echo "$files" | grep -E '\.php$' | while read -r path; do put "$path"; done
    put ".htaccess"
    put "index.html"

    # Paths that end with a slash are directories. A path that exists locally is never removed.
    grep -vE '^[[:space:]]*(#|$)' "$github_dir/deploy-remove.txt" | while read -r path; do
        if [ -e "$local_dir/$path" ]; then
            echo "deploy-remove.txt lists a path that exists in www/: $path" >&2
            exit 1
        fi
        case "$path" in
            */) printf -- '-rmdir "%s"\n' "$remote_dir/${path%/}" ;;
            *) printf -- '-rm "%s"\n' "$remote_dir/$path" ;;
        esac
    done
}

if [ "$mode" = "--batch-only" ]; then
    upload_batch
    exit 0
fi

: "${SFTP_HOST:?}" "${SFTP_USER:?}" "${SFTP_PASSWORD:?}"
export SFTP_PASSWORD

work_dir="$(mktemp -d)"
trap 'rm -rf "$work_dir"' EXIT

case "$mode" in
    --check)
        printf 'ls -la "%s"\n' "$remote_dir" > "$work_dir/batch"
        ;;
    upload)
        if [ ! -f "$local_dir/php/config.php" ]; then
            echo "www/php/config.php is missing. Run write-config.php first." >&2
            exit 1
        fi
        upload_batch > "$work_dir/batch"
        ;;
    *)
        echo "Unknown option: $mode" >&2
        exit 2
        ;;
esac

# sftp asks this program for the password. The file holds no secret itself.
printf '#!/bin/sh\nprintf "%%s\\n" "$SFTP_PASSWORD"\n' > "$work_dir/askpass"
chmod 700 "$work_dir/askpass"

# BatchMode=no must come before -b, which would otherwise switch password login off.
SSH_ASKPASS="$work_dir/askpass" SSH_ASKPASS_REQUIRE=force sftp \
    -o BatchMode=no \
    -o PreferredAuthentications=password,keyboard-interactive \
    -o NumberOfPasswordPrompts=1 \
    -o StrictHostKeyChecking=yes \
    -o UserKnownHostsFile="$github_dir/ovh_known_hosts" \
    -o GlobalKnownHostsFile=/dev/null \
    -o HostKeyAlias="$host_key_name" \
    -o ConnectTimeout=30 \
    -b "$work_dir/batch" \
    "$SFTP_USER@$SFTP_HOST"
