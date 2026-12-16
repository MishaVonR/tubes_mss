import http.client
import json
import os
import socket
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import quote

SOCKET_PATH = os.environ.get("DOCKER_SOCKET", "/var/run/docker.sock")


class UnixHTTPConnection(http.client.HTTPConnection):
    def __init__(self, socket_path, timeout=4):
        super().__init__("localhost", timeout=timeout)
        self.socket_path = socket_path

    def connect(self):
        self.sock = socket.socket(socket.AF_UNIX, socket.SOCK_STREAM)
        self.sock.settimeout(self.timeout)
        self.sock.connect(self.socket_path)


def docker_get(path):
    connection = UnixHTTPConnection(SOCKET_PATH)
    try:
        connection.request("GET", path)
        response = connection.getresponse()
        body = response.read()
        if response.status >= 400:
            raise RuntimeError(f"Docker Engine API returned HTTP {response.status}")
        return json.loads(body)
    finally:
        connection.close()


def container_metrics(container):
    if container["State"] != "running":
        return None, None

    stats = docker_get(f"/containers/{quote(container['Id'], safe='')}/stats?stream=false")
    cpu_stats = stats.get("cpu_stats", {})
    previous_cpu = stats.get("precpu_stats", {})
    cpu_delta = cpu_stats.get("cpu_usage", {}).get("total_usage", 0) - previous_cpu.get(
        "cpu_usage", {}
    ).get("total_usage", 0)
    system_delta = cpu_stats.get("system_cpu_usage", 0) - previous_cpu.get(
        "system_cpu_usage", 0
    )
    cpu_count = cpu_stats.get("online_cpus") or len(
        cpu_stats.get("cpu_usage", {}).get("percpu_usage", [])
    )
    cpu_percent = (
        round(cpu_delta / system_delta * cpu_count * 100, 1)
        if system_delta > 0 and cpu_delta >= 0
        else 0
    )
    memory_stats = stats.get("memory_stats", {})
    memory_usage = memory_stats.get("usage")
    memory_limit = memory_stats.get("limit")
    return cpu_percent, {
        "usage": memory_usage,
        "limit": memory_limit,
    } if memory_usage is not None and memory_limit is not None else None


class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path != "/containers":
            self.send_error(404)
            return

        try:
            containers = docker_get("/containers/json?all=1")
            result = []
            for container in containers:
                try:
                    cpu_percent, memory = container_metrics(container)
                    metrics_error = None
                except (OSError, RuntimeError, ValueError, KeyError) as error:
                    cpu_percent, memory = None, None
                    metrics_error = str(error)

                result.append(
                    {
                        "id": container["Id"][:12],
                        "name": container.get("Names", [container["Id"][:12]])[0].lstrip("/"),
                        "image": container.get("Image", ""),
                        "state": container.get("State", "unknown"),
                        "status": container.get("Status", ""),
                        "cpu_percent": cpu_percent,
                        "memory": memory,
                        "metrics_error": metrics_error,
                    }
                )
            self.send_json(200, {"containers": result})
        except (OSError, RuntimeError, ValueError) as error:
            self.send_json(503, {"error": f"Unable to read Docker container data: {error}"})

    def send_json(self, status, payload):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, format_string, *args):
        print("%s - %s" % (self.address_string(), format_string % args), flush=True)


if __name__ == "__main__":
    server = ThreadingHTTPServer(("127.0.0.1", 9001), Handler)
    server.serve_forever()
