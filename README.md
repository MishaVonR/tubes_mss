# tubes_mss

This project runs three Docker Compose services:

| Service | Purpose | Local URL |
| --- | --- | --- |
| `db` | MariaDB database for CRUD items | Internal to the Compose network |
| `web` | Nginx and PHP-FPM application for creating, viewing, editing, and deleting items | <http://localhost:8080> |
| `monitor` | Nginx dashboard showing Docker container state, CPU, and memory | <http://localhost:8081> |

## Requirements

- Docker Engine with the Compose plugin, or Docker Desktop with Compose.

## Start the stack

1. Copy `.env.example` to `.env` (in PowerShell, run `Copy-Item .env.example .env`).
2. Replace `MARIADB_ROOT_PASSWORD` and `MARIADB_PASSWORD` in `.env` with strong, unique passwords. Do not commit `.env`.
3. From the repository directory, build and start the services:

   ```sh
   docker compose up --build -d
   ```

4. Open the CRUD app at <http://localhost:8080> and the container dashboard at <http://localhost:8081>.

The web app waits for MariaDB's health check before starting. The database schema is created from `db/init.sql` when the MariaDB data volume is initialized for the first time.

## Useful commands

```sh
docker compose ps
docker compose logs -f
docker compose logs -f web
docker compose logs -f monitor
docker compose down
```

`docker compose down` stops and removes the containers but preserves the named `mariadb_data` volume. To also erase the database data and initialize it from scratch, run `docker compose down -v`.

The default published ports are `8080` (CRUD) and `8081` (monitor). Change `WEB_PORT` or `MONITOR_PORT` in `.env` if those ports are already in use. Both ports are bound to localhost by default.

## Container monitoring and security

The monitor reads container names, states, CPU, and memory from the Docker Engine API through `/var/run/docker.sock`. It is a read-only dashboard, but mounting the Docker socket gives the monitor access to a highly privileged host interface; the `:ro` mount does **not** make Docker API requests read-only. Only run this stack on a machine you trust, keep the dashboard bound to localhost, and do not expose it to untrusted networks. The monitor currently lists all containers visible to the Docker daemon.

## Configuration and troubleshooting

- Compose reads the database credentials and port settings from `.env`. Keep real credentials out of version control.
- The `mariadb_data` volume persists database contents across container restarts and `docker compose down`.
- If you change the database name, user, or password after the data volume has already been initialized, MariaDB will not reapply its initialization environment or `db/init.sql`. Update the database and application credentials consistently, or remove the volume only if you intend to delete its data.
- If the monitor reports that Docker data is unavailable, check that Docker Desktop/Engine is running and that its socket is available inside Linux containers.
- Inspect service output with `docker compose logs db web monitor`.
