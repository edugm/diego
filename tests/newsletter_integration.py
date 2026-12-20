"""Run against a disposable configured database and PHP server, never production."""

import base64
import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request
import uuid

BASE = os.environ["NEWSLETTER_TEST_URL"].rstrip("/") + "/admin/"
EMAIL = os.environ["NEWSLETTER_TEST_EMAIL"]
PASSWORD = os.environ["NEWSLETTER_TEST_PASSWORD"]
PNG = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8"
    "/x8AAwMCAO+/aN8AAAAASUVORK5CYII="
)
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))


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
        "body": '<p>Hola <strong>mundo</strong><script>alert(1)</script>'
                '<a href="javascript:alert(1)">enlace</a></p>'
                '<div><b>Otra línea</b> <i>cursiva</i></div>',
    }
    image = PNG + b"\0" * (4 * 1024 * 1024 - len(PNG))
    status, page, _ = multipart("article.php", fields, image + b"\0")
    assert status == 422 and b"4 MB" in page
    status, page, _ = multipart("article.php", fields, image)
    assert status == 200 and "Artículo creado.".encode() in page
    match = re.search(rb'article\.php\?id=(\d+)', page)
    assert match
    article_id = match.group(1).decode()
    try:
        status, saved_image, headers = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == image and headers["Content-Type"] == "image/png"
        status, page, _ = request("article.php?id=" + article_id)
        assert status == 200 and b"&lt;strong&gt;mundo&lt;/strong&gt;" in page
        assert "&lt;b&gt;Otra línea&lt;/b&gt;".encode() in page
        assert b"&lt;i&gt;cursiva&lt;/i&gt;" in page
        assert b"javascript:" not in page and b"&lt;script" not in page
        token = csrf(page)
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>"
        })
        assert status == 200 and "Artículo actualizado.".encode() in page
        status, saved_image, _ = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == image
        status, page, _ = multipart("article.php?id=" + article_id, {
            "csrf": token, "title": "Título actualizado", "body": "<p>Nuevo texto</p>"
        }, PNG)
        assert status == 200 and "Artículo actualizado.".encode() in page
        status, saved_image, _ = request("image.php?id=" + article_id)
        assert status == 200 and saved_image == PNG
    finally:
        status, page, _ = form("index.php", {"csrf": token, "action": "delete", "id": article_id})
        assert status == 200 and b"no se puede deshacer" in page
        status, page, _ = form("index.php", {
            "csrf": token, "action": "delete", "confirm": "yes", "id": article_id
        })
        assert status == 200 and "Artículo eliminado.".encode() in page
    status, _, _ = request("image.php?id=" + article_id)
    assert status == 404
    status, page, _ = form("logout.php", {"csrf": token})
    assert status == 200 and b"Acceso al panel" in page
    status, page, _ = request("index.php")
    assert status == 200 and b"Acceso al panel" in page
    print("Newsletter integration checks passed.")


if __name__ == "__main__":
    main()
