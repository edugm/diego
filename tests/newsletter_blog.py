"""Exercise the public blog against a disposable configured database and PHP server."""

from datetime import timedelta
import re
import urllib.error
import urllib.parse
import urllib.request

import newsletter_integration as test


def public(path):
    try:
        response = urllib.request.urlopen(test.BASE.replace("/admin/", "/") + path, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read()


def main():
    status, page = public("home.php")
    assert status == 200 and b'id="blog"' not in page, "The test database must start empty."
    status, page = public("en/index.php")
    assert status == 200 and b'id="blog"' not in page
    status, page = public("blog")
    assert status == 200 and "Todavía no hay artículos.".encode() in page
    status, page = public("en/blog/")
    assert status == 200 and b"There are no articles yet." in page
    assert public("newsletter-image.php?id=invalid")[0] == 400
    assert public("newsletter-image.php?id=2147483647")[0] == 404
    status, page, _ = test.request("login.php")
    status, page, _ = test.form("login.php", {
        "csrf": test.csrf(page), "email": test.EMAIL, "password": test.PASSWORD,
    })
    assert status == 200 and b"Nuevo art" in page
    token = test.csrf(page)
    status, page, _ = test.request("article.php")
    assert status == 200
    today = test.minimum_publication_date(page)
    future = (today + timedelta(days=1)).isoformat()
    today = today.isoformat()
    ids = []
    image = test.PNG + b"\0" * (1100000 - len(test.PNG))
    try:
        for number in range(5):
            title = f"Blog test {number} <unsafe>"
            body = "<p>Texto &amp; más</p>" + ("<p>" + " ".join(f"palabra{i}" for i in range(1, 25)) + "</p>" if number == 4 else "")
            status, page, _ = test.multipart("article.php", {
                "csrf": token, "title": title, "body": body,
                "publication_date": today,
            }, image if number == 4 else test.PNG)
            assert status == 200 and "Artículo creado.".encode() in page
            match = re.search(rb'article\.php\?id=(\d+)', page)
            assert match
            ids.append(match.group(1).decode())
            if number == 0:
                status, page = public("home.php")
                assert status == 200 and page.count(b'class="blog-card"') == 1

        for path in ("home.php", "en/index.php"):
            status, page = public(path)
            assert status == 200
            assert page.index(b'id="contacto"') < page.index(b'id="blog"') < page.index(b'class="main-footer"')
            section = page.split(b'id="blog"', 1)[1].split(b"</section>", 1)[0]
            assert re.findall(rb"<h3>Blog test (\d) &lt;unsafe&gt;</h3>", section) == [b"4", b"3", b"2"]
            assert len(re.findall(rb'class="blog-card"', section)) == 3
            assert b'class="blog-list" role="region" aria-label="Blog" tabindex="0"' in section
            assert section.count(b'class="blog-card__main"') == 3
            assert section.count(b'&amp;thumbnail=1') == 3
            assert section.count(b'class="blog-card__excerpt"') == 3
            assert section.count(b'class="blog-card__more"') == 3
            assert "Texto &amp; más palabra1".encode() in section
            assert (b"Read more" if path.startswith("en/") else "Leer más".encode()) in section
            assert b"Blog test 0" not in section and b"Blog test 1" not in section
            prefix = b"/en/blog/" if path.startswith("en/") else b"/blog/"
            assert prefix + b"blog-test-4-unsafe" in section
            assert (b'href="/en/blog"' if path.startswith("en/") else b'href="/blog"') in section
            status, archive = public("en/blog" if path.startswith("en/") else "blog")
            assert status == 200
            assert b'class="blog-list blog-list--archive"' in archive
            assert archive.count(b'&amp;thumbnail=1') == 5
            assert re.findall(rb"Blog test (\d) &lt;unsafe&gt;", archive) == [b"4", b"3", b"2", b"1", b"0"]
            assert b'href="' + prefix + b'blog-test-0-unsafe"' in archive
            article_path = prefix.decode().lstrip("/") + "blog-test-4-unsafe"
            status, article_page = public(article_path)
            assert status == 200 and "<p>Texto &amp; más</p>".encode() in article_page
            assert article_page.index(b'class="article-page"') < article_page.index(b'id="contacto"') < article_page.index(b'class="main-footer"')
            header = article_page.split(b"</header>", 1)[0]
            assert b'class="header-language"' in header and b'alt="Movent"' in header
            assert header.count(b"<a ") == 2 and b'href="#contacto"' not in header
            assert b'nav-toggle' not in header and b'class="main-nav"' not in header
            assert (b'<html lang="en">' if path.startswith("en/") else b'<html lang="es">') in article_page
        assert public("blog/no-existe")[0] == 404
        status, saved = public("newsletter-image.php?id=" + ids[-1])
        assert status == 200 and saved == image
        status, thumbnail = public("newsletter-image.php?id=" + ids[-1] + "&thumbnail=1")
        assert status == 200 and thumbnail.startswith(b"\xff\xd8") and thumbnail != image
        status, page, _ = test.multipart("article.php?id=" + ids[0], {
            "csrf": token, "title": "Updated old article", "body": "<p>Texto</p>",
            "publication_date": today, "published": "1",
        })
        assert status == 200 and "Artículo actualizado.".encode() in page
        _, page = public("home.php")
        assert b"Updated old article" not in page
        status, page = public("blog/blog-test-0-unsafe")
        assert status == 200 and b"Updated old article" in page
        translated = {
            "csrf": token, "title": "Updated old article", "body": "<p>Texto</p>",
            "publication_date": today, "published": "1",
        }
        for title_en, body_en, shown_title, shown_body in (
            ("English title", "<p>English body</p>", b"English title", b"<p>English body</p>"),
            ("English title", "<p><br></p>", b"English title", b"<p>Texto</p>"),
            ("", "<p>English body</p>", b"Updated old article", b"<p>English body</p>"),
            ("", "", b"Updated old article", b"<p>Texto</p>"),
        ):
            status, page, _ = test.multipart("article.php?id=" + ids[0], {
                **translated, "title_en": title_en, "body_en": body_en,
            })
            assert status == 200 and "Artículo actualizado.".encode() in page
            status, page = public("en/blog/blog-test-0-unsafe")
            assert status == 200 and b"<h1>" + shown_title + b"</h1>" in page and shown_body in page
            assert b"<h3>" + shown_title + b"</h3>" in public("en/blog")[1]
            status, page = public("blog/blog-test-0-unsafe")
            assert b"<h1>Updated old article</h1>" in page and b"<p>Texto</p>" in page
        booking = urllib.request.Request(
            test.BASE.replace("/admin/", "/") + "en/blog/blog-test-4-unsafe",
            urllib.parse.urlencode({"form": "booking", "email": "invalid"}).encode(),
        )
        with urllib.request.urlopen(booking, timeout=30) as response:
            page = response.read()
        assert b"form-message--error" in page and b'id="contacto"' in page
        for expected in (b"blog-test-4-unsafe-2", b"blog-test-4-unsafe-3"):
            status, page, _ = test.multipart("article.php", {
                "csrf": token, "title": "Blog test 4 <unsafe>", "body": "<p>Texto</p>",
                "publication_date": today,
            }, test.PNG)
            assert status == 200 and "Artículo creado.".encode() in page
            match = re.search(rb'article\.php\?id=(\d+)', page)
            assert match
            ids.append(match.group(1).decode())
            status, page = public("blog/" + expected.decode())
            assert status == 200 and b"Blog test 4 &lt;unsafe&gt;" in page
        status, page, _ = test.multipart("article.php", {
            "csrf": token, "title": "Private draft", "body": "<p>Draft</p>",
            "publication_date": future,
        }, test.PNG)
        assert status == 200 and "Artículo creado.".encode() in page
        draft_id = re.search(rb'article\.php\?id=(\d+)', page).group(1).decode()
        ids.append(draft_id)
        assert b"Private draft" in page and b"Borrador" in page
        for path in ("home.php", "en/index.php", "blog", "en/blog"):
            assert b"Private draft" not in public(path)[1]
        for path in ("blog/private-draft", "en/blog/private-draft",
                     "newsletter-image.php?id=" + draft_id,
                     "newsletter-image.php?id=" + draft_id + "&thumbnail=1"):
            assert public(path)[0] == 404
        assert test.request("image.php?id=" + draft_id)[0] == 200
        status, page, _ = test.multipart("article.php?id=" + draft_id, {
            "csrf": token, "title": "Private draft", "body": "<p>Draft</p>",
            "publication_date": future, "published": "1",
        })
        assert status == 200 and "Artículo actualizado.".encode() in page
        assert public("blog/private-draft")[0] == 200
        assert public("newsletter-image.php?id=" + draft_id)[0] == 200
        status, page, _ = test.multipart("article.php?id=" + draft_id, {
            "csrf": token, "title": "Private draft", "body": "<p>Draft</p>",
            "publication_date": future,
        })
        assert status == 200 and "Artículo actualizado.".encode() in page
        assert public("blog/private-draft")[0] == 404
        assert public("newsletter-image.php?id=" + draft_id)[0] == 404
    finally:
        for article_id in ids:
            status, page, _ = test.form("index.php", {
                "csrf": token, "action": "delete", "confirm": "yes", "id": article_id,
            })
            assert status == 200 and "Artículo eliminado.".encode() in page
    _, page = public("home.php")
    assert b'id="blog"' not in page
    print("Public blog integration checks passed.")


if __name__ == "__main__":
    main()
