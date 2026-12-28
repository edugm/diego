"""Run against a disposable configured database and PHP server, never production."""

import base64
from datetime import date, timedelta
import http.cookiejar
import os
from pathlib import Path
import re
import urllib.error
import urllib.parse
import urllib.request
import uuid

BASE = os.environ["NEWSLETTER_TEST_URL"].rstrip("/") + "/admin/"
EMAIL = os.environ["NEWSLETTER_TEST_EMAIL"]
PASSWORD = os.environ["NEWSLETTER_TEST_PASSWORD"]
PNG = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4"
    "z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC"
)
GREEN_PNG = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNg"
    "+M8AAAICAQB7CYF4AAAAAElFTkSuQmCC"
)
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
IMAGE_DIRECTORY = Path(__file__).resolve().parents[1] / "uploads" / "newsletter"


def image_files():
    return set(IMAGE_DIRECTORY.glob("*")) if IMAGE_DIRECTORY.exists() else set()


def request(path, data=None, content_type=None):
    headers = {"Content-Type": content_type} if content_type else {}
    req = urllib.request.Request(BASE + path, data=data, headers=headers)
    try:
        response = client.open(req, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read(), response.headers


def form(path, fields):
    return request(
        path,
        urllib.parse.urlencode(fields).encode(),
        "application/x-www-form-urlencoded",
    )


def multipart(path, fields, image=None):
    boundary = "newsletter-test-boundary"
    parts = []
    for name, value in fields.items():
        parts.append(
            (f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"'
             f"\r\n\r\n{value}\r\n").encode()
        )
    if image is not None:
        parts.append(
            (f'--{boundary}\r\nContent-Disposition: form-data; name="image"; '
             'filename="test.png"\r\nContent-Type: image/png\r\n\r\n').encode()
            + image + b"\r\n"
        )
    parts.append(f"--{boundary}--\r\n".encode())
    return request(path, b"".join(parts), f"multipart/form-data; boundary={boundary}")


def csrf(html):
    match = re.search(rb'name="csrf" value="([a-f0-9]+)"', html)
    assert match, "Missing CSRF token"
    return match.group(1).decode()


def minimum_publication_date(html):
    match = re.search(rb'name="publication_date" type="date" min="(\d{4}-\d{2}-\d{2})"', html)
    assert match, "Missing publication date minimum"
    return date.fromisoformat(match.group(1).decode())


def main():
    status, page, _ = request("index.php")
    assert status == 200 and b"Acceso al panel" in page
    token = csrf(page)
    missing_email = f"missing-{uuid.uuid4().hex}@example.test"
    status, _, _ = form("login.php", {"csrf": "invalid", "email": EMAIL, "password": PASSWORD})
    assert status == 403
    for _ in range(5):
        status, page, _ = form("login.php", {
            "csrf": token, "email": missing_email, "password": "wrong"
        })
        assert status == 200 and b"incorrectos" in page
    status, _, _ = form("login.php", {
        "csrf": token, "email": missing_email, "password": "wrong"
    })
    assert status == 429
    status, page, _ = form("login.php", {"csrf": token, "email": EMAIL, "password": PASSWORD})
    assert status == 200 and b"Art" in page and b"Nuevo art" in page
    token = csrf(page)
    status, page, _ = request("article.php")
    assert status == 200 and b'name="published"' not in page
    today = minimum_publication_date(page)
    yesterday = (today - timedelta(days=1)).isoformat()
    tomorrow = (today + timedelta(days=1)).isoformat()
    day_after_tomorrow = (today + timedelta(days=2)).isoformat()
    status, page, _ = multipart("article.php", {
        "csrf": token, "title": "Sin imagen", "body": "<p>Texto</p>"
    })
    assert status == 422 and b"imagen es obligatoria" in page
    status, page, _ = multipart("article.php", {
        "csrf": token, "title": "Imagen falsa", "body": "<p>Texto</p>"
    }, b"not an image")
    assert status == 422 and b"imagen JPEG" in page
    fields = {
        "csrf": token,
        "title": "Artículo de prueba",
        "publication_date": today.isoformat(),
        "body": '<p>Hola <strong>mundo</strong><script>alert(1)</script>'
                '<a href="javascript:alert(1)">enlace</a></p>'
                '<div><b>Otra línea</b> <i>cursiva</i></div>',
    }
    image = PNG + b"\0" * (4 * 1024 * 1024 - len(PNG))
    for invalid_date in ("", "2023-02-29", "0999-01-01", "2024-02-29 12:00:00"):
        status, page, _ = multipart("article.php", {**fields, "publication_date": invalid_date}, PNG)
        assert status == 422 and "fecha de publicación válida".encode() in page
    status, page, _ = multipart("article.php", {**fields, "publication_date": yesterday}, PNG)
    assert status == 422 and "no puede ser anterior a hoy".encode() in page
    status, page, _ = multipart("article.php", {**fields, "published": "1"}, PNG)
    assert status == 422 and "solo se puede modificar al editar".encode() in page
    status, page, _ = multipart("article.php", fields, image + b"\0")
    assert status == 422 and b"4 MB" in page
    before = image_files()
    status, page, _ = multipart("article.php", fields, image)
    assert status == 200 and "Artículo creado.".encode() in page
    match = re.search(rb'article\.php\?id=(\d+)', page)
    assert match
    article_id = match.group(1).decode()
    files = image_files() - before
    assert len(files) == 2 and sorted(path.suffix for path in files) == [".jpg", ".png"]
    assert next(path for path in files if path.suffix == ".png").read_bytes() == image
    try:
        assert b'image.php?id=' + article_id.encode() + b'&amp;thumbnail=1' in page
        status, saved_image, headers = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == image and headers["Content-Type"] == "image/png"
        status, thumbnail, headers = request("image.php?id=" + article_id + "&thumbnail=1")
        assert status == 200 and headers["Content-Type"] == "image/jpeg"
        assert thumbnail.startswith(b"\xff\xd8") and thumbnail != image
        status, page, _ = request("article.php?id=" + article_id)
        assert status == 200 and b"&lt;strong&gt;mundo&lt;/strong&gt;" in page
        assert "&lt;b&gt;Otra línea&lt;/b&gt;".encode() in page
        assert b"&lt;i&gt;cursiva&lt;/i&gt;" in page
        assert b"javascript:" not in page and b"&lt;script" not in page
        assert minimum_publication_date(page) == today
        assert ('value="' + today.isoformat() + '"').encode() in page
        assert re.search(rb'name="published" type="checkbox" value="1"\s+checked', page)
        token = csrf(page)
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>",
            "publication_date": yesterday, "published": "1",
        })
        assert status == 422 and "no puede ser anterior a la creación".encode() in page
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>",
            "publication_date": tomorrow, "published": "yes",
        })
        assert status == 422 and "estado de publicación no es válido".encode() in page
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>",
            "publication_date": tomorrow,
        })
        assert status == 200 and "Artículo actualizado.".encode() in page
        status, saved_image, _ = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == image
        status, saved_thumbnail, _ = request("image.php?id=" + article_id + "&thumbnail=1")
        assert status == 200 and saved_thumbnail == thumbnail
        assert all(path.exists() for path in files)
        status, page, _ = request("article.php?id=" + article_id)
        assert status == 200 and ('value="' + tomorrow + '"').encode() in page
        assert not re.search(rb'name="published" type="checkbox" value="1"\s+checked', page)
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>",
            "publication_date": day_after_tomorrow, "published": "1",
        }, GREEN_PNG)
        assert status == 200 and "Artículo actualizado.".encode() in page
        status, page, _ = request("article.php?id=" + article_id)
        assert status == 200 and ('value="' + day_after_tomorrow + '"').encode() in page
        assert re.search(rb'name="published" type="checkbox" value="1"\s+checked', page)
        status, saved_image, _ = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == GREEN_PNG
        status, saved_thumbnail, _ = request("image.php?id=" + article_id + "&thumbnail=1")
        assert status == 200 and saved_thumbnail != thumbnail
        assert all(not path.exists() for path in files)
        files = image_files() - before
        assert len(files) == 2
        assert next(path for path in files if path.suffix == ".png").read_bytes() == GREEN_PNG
    finally:
        status, page, _ = form("index.php", {"csrf": token, "action": "delete", "id": article_id})
        assert status == 200 and b"no se puede deshacer" in page
        status, page, _ = form("index.php", {
            "csrf": token, "action": "delete", "confirm": "yes", "id": article_id
        })
        assert status == 200 and "Artículo eliminado.".encode() in page
        assert all(not path.exists() for path in files)
    status, _, _ = request("image.php?id=" + article_id)
    assert status == 404
    status, page, _ = form("logout.php", {"csrf": token})
    assert status == 200 and b"Acceso al panel" in page
    status, page, _ = request("index.php")
    assert status == 200 and b"Acceso al panel" in page
    print("Newsletter integration checks passed.")


if __name__ == "__main__":
    main()
