import os
import re
import requests

LOGIN_URL = "http://localhost:8000/react2/LoginPrac.php"

def prihlas():
    username = os.environ["TEST_USERNAME"]
    password = os.environ["TEST_PASSWORD"]

    session = requests.Session()

    # 1. Načítanie prihlasovacieho formulára
    odpoved = session.get(LOGIN_URL, timeout=5)
    odpoved.raise_for_status()

    # 2. Vybratie CSRF tokenu z HTML
    token = re.search(
        r'name="csrf"\s+value="([^"]+)"',
        odpoved.text
    )

    if token is None:
        raise RuntimeError("CSRF token sa nenašiel.")

    csrf = token.group(1)

    # 3. Prihlásenie
    odpoved = session.post(
        LOGIN_URL,
        data={
            "username": username,
            "password": password,
            "csrf": csrf
        },
        allow_redirects=False,
        timeout=5
    )

    # PHP skript pri úspechu vracia 303
    if odpoved.status_code != 303:
        raise RuntimeError(
            f"Prihlásenie zlyhalo: HTTP {odpoved.status_code}"
        )

    print("Prihlásenie OK")

    return session
