"""Test subscriptions against a disposable configured database and PHP server."""

import json
import os
import subprocess
import urllib.error
import urllib.parse
import urllib.request
import uuid

URL = os.environ["NEWSLETTER_TEST_URL"].rstrip("/")
EMAIL = f"newsletter-{uuid.uuid4().hex}@example.test"


def request(fields=None):
    data = None if fields is None else urllib.parse.urlencode(fields).encode()
    try:
        response = urllib.request.urlopen(URL + "/includes/newsletter-subscribe.php", data, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, json.loads(response.read())


def database(action):
    code = (
        'require "includes/newsletter-db.php"; '
        '$db=newsletterDb(); '
        '$q=$db->prepare('
        + ('"SELECT COUNT(*) FROM newsletter_subscribers WHERE email = ?"' if action == "count"
           else '"DELETE FROM newsletter_subscribers WHERE email = ?"')
        + '); $q->execute([getenv("TEST_SUBSCRIBER_EMAIL")]); '
        + ('echo $q->fetchColumn();' if action == "count" else "")
    )
    env = dict(os.environ, TEST_SUBSCRIBER_EMAIL=EMAIL)
    output = subprocess.run(["php", "-r", code], env=env, check=True, capture_output=True, text=True)
    if action == "count":
        return int(output.stdout.strip().splitlines()[-1])


def main():
    try:
        assert request()[0] == 405
        assert request({"email": "incorrect", "consent": "yes"})[0] == 422
        assert request({"email": EMAIL})[0] == 422
        assert database("count") == 0
        status, result = request({"email": EMAIL, "consent": "yes", "locale": "es"})
        assert status == 200 and result["status"] == "success"
        assert database("count") == 1
        status, result = request({"email": EMAIL.upper(), "consent": "yes", "locale": "en"})
        assert status == 200 and result["status"] == "success"
        assert database("count") == 1
        status, result = request({"email": "invalid", "consent": "yes", "locale": "en"})
        assert status == 422 and result["message"] == "Please enter a valid email address."
        print("Newsletter subscription checks passed.")
    finally:
        database("delete")


if __name__ == "__main__":
    main()
