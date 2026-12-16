# tubes_mss

This project runs three Docker Compose services:

| Service | Purpose | URL from the LAN |
| --- | --- | --- |
| `db` | MariaDB database for CRUD items | Internal to the Compose network |
| `web` | Nginx and PHP-FPM application for creating, viewing, editing, and deleting items | `http://<server-lan-ip>:8082` |
| `monitor` | Nginx/PHP-FPM dashboard showing Docker container state, CPU, and memory | `http://<server-lan-ip>:8081` |

## Requirements

- Docker Engine with the Compose plugin, or Docker Desktop with Compose.

## Start the stack

1. Copy `.env.example` to `.env` (in PowerShell, run `Copy-Item .env.example .env`).
2. Replace `MARIADB_ROOT_PASSWORD` and `MARIADB_PASSWORD` in `.env` with strong, unique passwords. Do not commit `.env`.
3. From the repository directory, build and start the services:

   ```sh
   docker compose up --build -d
   ```

4. On another device on the local network, open `http://<server-lan-ip>:8082` for CRUD and `http://<server-lan-ip>:8081` for monitoring. Find the Debian server's LAN address with `hostname -I`.

The web app waits for MariaDB's health check before starting. The database schema is created from `db/init.sql` when the MariaDB data volume is initialized for the first time.

## Useful commands

```sh
docker compose ps
docker compose logs -f
docker compose logs -f web
docker compose logs -f monitor
docker compose up --build -d --force-recreate monitor
docker compose down
```

`docker compose down` stops and removes the containers but preserves the named `mariadb_data` volume. To also erase the database data and initialize it from scratch, run `docker compose down -v`.

The default published ports are `8082` (CRUD) and `8081` (monitor). Change `WEB_PORT` or `MONITOR_PORT` in `.env` if those ports are already in use. `BIND_ADDRESS` defaults to `0.0.0.0` to allow LAN connections; for tighter exposure, set it to the server's LAN IP instead.

### Debian: port is already allocated

This error means another process or container is already listening on the requested host port; it is not a MariaDB error. Check what owns the port (replace `8082` with the port reported by Docker) before stopping anything:

```sh
sudo ss -ltnp 'sport = :8082'
docker ps --filter publish=8082 --format 'table {{.ID}}\t{{.Names}}\t{{.Ports}}'
```

If it is an old instance of this Compose project, run `docker compose down` from the directory containing this project's `compose.yaml`. Otherwise, leave the unrelated service running and select free ports in `.env`, for example `WEB_PORT=8083` and `MONITOR_PORT=8084`, then recreate the stack:

```sh
docker compose up --build -d
docker compose ps
```

Use the configured ports when opening the app. After changing `.env`, apply the settings and verify the published addresses:

```sh
docker compose up --build -d
docker compose ps
```

`docker compose ps` should show the published ports on `0.0.0.0` or the configured LAN IP, not `127.0.0.1`. Then browse to `http://<server-lan-ip>:8082` and `http://<server-lan-ip>:8081` from another LAN device.

## Container monitoring and security

The monitor's PHP endpoint reads container names, states, CPU, and memory from the Docker Engine API through `/var/run/docker.sock`. It is a read-only dashboard, but mounting the Docker socket gives the monitor access to a highly privileged host interface; the `:ro` mount does **not** make Docker API requests read-only. Keep the dashboard limited to a trusted LAN and do not expose it to untrusted networks or the public internet. Docker-published ports can bypass UFW's normal filtering path, so do not rely on `ufw allow` rules alone to restrict Docker-published services; bind to a specific LAN address and configure appropriate Docker host firewall rules.

On Debian/Linux, PHP-FPM needs the Docker socket's group permission to query the Engine API. The monitor entrypoint detects the mounted socket's group ID and adds `www-data` to that group. If automatic detection is unsuitable for your setup, set `DOCKER_GID` in `.env` to the socket's group ID:

```sh
stat -c '%g' /var/run/docker.sock
```

For example, if that prints `999`, set `DOCKER_GID=999` in `.env`. The entrypoint adds PHP-FPM's `www-data` account to that group; it does not make the socket world-readable.

## Configuration and troubleshooting

- Compose reads the database credentials and port settings from `.env`. Keep real credentials out of version control.
- The `mariadb_data` volume persists database contents across container restarts and `docker compose down`.
- If you change the database name, user, or password after the data volume has already been initialized, MariaDB will not reapply its initialization environment or `db/init.sql`. Update the database and application credentials consistently, or remove the volume only if you intend to delete its data.
- If the monitor reports that Docker data is unavailable, check that Docker Desktop/Engine is running and that its socket is available inside Linux containers.
- If a page refuses the connection, use the full URL with its port (`:8082` for CRUD, `:8081` for monitoring). On the Debian host, check `docker compose ps` for published ports and test locally with `curl -i http://127.0.0.1:8082/` and `curl -i http://127.0.0.1:8081/`. If `docker compose ps` shows `127.0.0.1` instead of `0.0.0.0` or the server's LAN IP, set `BIND_ADDRESS=0.0.0.0` in `.env` and recreate the services with `docker compose up --build -d --force-recreate web monitor`.
- Inspect service output with `docker compose logs db web monitor`.
