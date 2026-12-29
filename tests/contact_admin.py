"""Exercise contact storage and admin access on a disposable MySQL database."""

import http.cookiejar
from datetime import date
import os
import re
import socket
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid


if not re.search(r"test|prueba", os.environ.get("DB_NAME", ""), re.I):
    raise SystemExit("Use a disposable test database.")

admin_email = "contact-admin@example.test"
admin_password = "contact-test-password"
contact_email = f"contact-{uuid.uuid4().hex}@example.test"
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))

subprocess.run(
    [
        "php",
        "-r",
        'require "includes/newsletter-db.php"; '
        '$q = newsletterDb()->prepare("INSERT INTO newsletter_users (email, password_hash) VALUES (?, ?)"); '
        '$q->execute([getenv("TEST_ADMIN_EMAIL"), password_hash(getenv("TEST_ADMIN_PASSWORD"), PASSWORD_DEFAULT)]);',
    ],
    env=dict(os.environ, TEST_ADMIN_EMAIL=admin_email, TEST_ADMIN_PASSWORD=admin_password),
    check=True,
    capture_output=True,
)


def request(path, fields=None):
    data = None if fields is None else urllib.parse.urlencode(fields).encode()
    try:
        response = client.open(base + path, data=data, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read()


with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    port = sock.getsockname()[1]
base = f"http://127.0.0.1:{port}/"
server = subprocess.Popen(
    ["php", "-S", f"127.0.0.1:{port}", "router.php"],
    env=dict(os.environ, BREVO_CONTACT_SANDBOX="invalid", BREVO_CONTACT_API_KEY="test-key"),
    stdout=subprocess.DEVNULL,
    stderr=subprocess.DEVNULL,
)
try:
    for _ in range(50):
        if server.poll() is not None:
            raise RuntimeError("The test server stopped unexpectedly.")
        try:
            status, page = request("admin/contacts.php")
            break
        except urllib.error.URLError:
            time.sleep(0.1)
    else:
        raise RuntimeError("The test server did not start.")
    assert status == 200 and b"Acceso al panel" in page
    status, home = request("home.php")
    assert status == 200
    day = re.search(rb'name="day" value="(\d{4}-\d{2}-\d{2})"', home)
    assert day
    day = day.group(1).decode()

    status, login = request("admin/login.php")
    token = re.search(rb'name="csrf" value="([a-f0-9]+)"', login)
    assert status == 200 and token
    status, _ = request(
        "admin/login.php",
        {"csrf": token.group(1).decode(), "email": admin_email, "password": admin_password},
    )
    assert status == 200
    status, page = request("admin/contacts.php")
    assert status == 200 and "Todavía no hay solicitudes".encode() in page

    fields = {
        "form": "booking",
        "locale": "es",
        "name": "Cliente & <b>amigo</b>",
        "email": contact_email,
        "class": "fuerza",
        "level": "antes",
        "day": day,
        "slot": "manana",
    }
    status, _ = request("includes/booking-submit.php", fields)
    assert status == 502, "The test server must reject email without making a request."
    status, _ = request("includes/booking-save.php", fields)
    assert status == 200, "Storage must succeed independently of email delivery."

    status, page = request("admin/contacts.php")
    assert status == 200 and b"<table" in page and b"<th" in page
    weekdays = ["lunes", "martes", "miércoles", "jueves", "viernes", "sábado", "domingo"]
    chosen_day = f"{weekdays[date.fromisoformat(day).weekday()]} {day}"
    for expected in (
        b"Fuerza",
        b"He entrenado antes",
        chosen_day.encode(),
        "Mañana apertura - 13:00".encode(),
    ):
        assert expected in page
    assert contact_email.encode() not in page and b"Cliente" not in page
    assert b'<th scope="col">Nombre</th>' not in page
    assert b'<th scope="col">Email</th>' not in page
    assert b"Paginaci" not in page

    subprocess.run(
        [
            "php",
            "-r",
            'require "includes/newsletter-db.php"; '
            '$q = newsletterDb()->prepare("INSERT INTO contact_requests '
            '(class_name, preferred_day, created_at) VALUES (?, ?, ?)"); '
            'for ($i = 0; $i < 20; $i++) { '
            '$q->execute([sprintf("Prueba <%02d>", $i), '
            'sprintf("2024-01-%02d", $i + 1), "2001-01-01 00:00:00"]); }',
        ],
        check=True,
        capture_output=True,
    )
    status, page = request("admin/contacts.php")
    assert status == 200 and len(re.findall(rb"<tr(?:\s|>)", page)) == 21
    assert chosen_day.encode() in page
    assert b"Prueba &lt;00&gt;" not in page
    assert b"Prueba &lt;19&gt;" in page and b"Prueba <19>" not in page
    for number in range(1, 7):
        assert f"{weekdays[number]} 2024-01-{number + 1:02d}".encode() in page
    assert "Página 1 de 2".encode() in page and b'href="?page=2"' in page

    status, page = request("admin/contacts.php?page=2")
    assert status == 200 and len(re.findall(rb"<tr(?:\s|>)", page)) == 2
    assert b"Prueba &lt;00&gt;" in page and chosen_day.encode() not in page
    assert "lunes 2024-01-01".encode() in page
    assert "Página 2 de 2".encode() in page and b'href="?page=1"' in page
    status, page = request("admin/contacts.php?page=999")
    assert status == 200 and "Página 2 de 2".encode() in page
    for query in ("page=0", "page=abc", "page[]=1", "page=999999999999999999999"):
        assert request("admin/contacts.php?" + query)[0] == 400
    print("Contact admin checks passed.")
finally:
    server.terminate()
    server.wait(timeout=10)
