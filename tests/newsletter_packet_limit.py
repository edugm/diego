"""Exercise the article upload against a disposable MySQL with a 1 MB packet limit."""

import re

import newsletter_integration as test


def main():
    status, page, _ = test.request("login.php")
    assert status == 200
    status, page, _ = test.form("login.php", {
        "csrf": test.csrf(page), "email": test.EMAIL, "password": test.PASSWORD,
    })
    assert status == 200 and b"Nuevo art" in page
    token = test.csrf(page)
    status, page, _ = test.request("article.php")
    assert status == 200
    today = test.minimum_publication_date(page).isoformat()
    image = test.PNG + b"\0" * (1100000 - len(test.PNG))
    fields = {"csrf": token, "title": "Prueba de límite", "body": "<p>Texto</p>",
              "publication_date": today}
    status, page, _ = test.multipart("article.php", fields, image)
    assert b"MySQL server has gone away" not in page
    assert status == 200 and "Artículo creado.".encode() in page, f"Save failed: {status}"
    article_id = re.search(rb'article\.php\?id=(\d+)', page).group(1).decode()
    status, saved_image, _ = test.request("image.php?id=" + article_id)
    assert status == 200 and saved_image == image
    status, page, _ = test.multipart("article.php?id=" + article_id, fields, test.PNG)
    assert status == 200 and "Artículo actualizado.".encode() in page
    status, saved_image, _ = test.request("image.php?id=" + article_id)
    assert status == 200 and saved_image == test.PNG
    status, page, _ = test.multipart("article.php?id=" + article_id, fields, image)
    assert status == 200 and "Artículo actualizado.".encode() in page
    status, saved_image, _ = test.request("image.php?id=" + article_id)
    assert status == 200 and saved_image == image
    status, page, _ = test.request("index.php")
    assert status == 200 and b"Nuevo art" in page
    status, page, _ = test.form("index.php", {
        "csrf": token, "action": "delete", "confirm": "yes", "id": article_id,
    })
    assert status == 200 and "Artículo eliminado.".encode() in page
    print("Packet limit regression passed.")


if __name__ == "__main__":
    main()
