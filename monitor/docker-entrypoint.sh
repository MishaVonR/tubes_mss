#!/bin/sh
set -eu

socket_path="${DOCKER_SOCKET:-/var/run/docker.sock}"
if [ ! -S "$socket_path" ]; then
    echo "Docker socket not found at $socket_path." >&2
    exit 1
fi

docker_gid="${DOCKER_GID:-$(stat -c '%g' "$socket_path")}"
case "$docker_gid" in
    *[!0-9]*)
        echo "DOCKER_GID must be a numeric group ID." >&2
        exit 1
        ;;
esac

docker_group="$(awk -F: -v gid="$docker_gid" '$3 == gid { print $1; exit }' /etc/group)"
if [ -z "$docker_group" ]; then
    addgroup -S -g "$docker_gid" docker-socket
    docker_group=docker-socket
fi

if ! id -G www-data | tr ' ' '\n' | grep -qx "$docker_gid"; then
    addgroup www-data "$docker_group"
fi

exec /usr/local/bin/docker-php-entrypoint "$@"
