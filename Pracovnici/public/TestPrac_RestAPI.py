import os
import re
import requests

URL = "http://localhost:8000/api/Pracovnici_RestAPI.php"
LOGIN_URL = "http://localhost:8000/rest2/LoginPrac.php"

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

novyPracovnik = {
    "id": 3,
    "meno": "Ladislav Bačo",
    "oddelenie": "Výroba",
    "aktivny": False
}

def test_POST_GET_DELETE():
    session = prihlas()

    try:
        # 1. Vlozenie noveho pracovnika. =====================================================
        odpoved = session.post(URL, json=novyPracovnik, timeout=5)

        assert odpoved.status_code == 201, \
            f"POST zlyhal: {odpoved.status_code}, {odpoved.text}"
        vlozenyPracovnik = odpoved.json()
        novyPracovnik["id"] = vlozenyPracovnik["id"]
        print("POST OK")

        # 2. Nacitanie vsetkych pracovnikov. =================================================
        odpoved = session.get(URL, timeout=5)

        assert odpoved.status_code == 200, \
            f"GET zlyhal: {odpoved.status_code}, {odpoved.text}"
        pracovnici = odpoved.json()
        print("GET OK")

        # 3. Vyhladanie pracovnika podla ID. =================================================
        najdenyPracovnik = None

        for pracovnik in pracovnici:
            if pracovnik["id"] == novyPracovnik["id"]:
                najdenyPracovnik = pracovnik
                break

        assert najdenyPracovnik is not None, \
            "Pracovnik s pozadovanym ID nebol najdeny."

        # 4. Porovnanie udajov. ===============================================================
        assert najdenyPracovnik == novyPracovnik, \
            f"Udaje nesedia:\n" \
            f"Ocakavane: {novyPracovnik}\n" \
            f"Ziskane:   {najdenyPracovnik}"
        print("Porovnanie udajov OK")

        # 5. Zrusenie vlozeneho pracovnika. ======================================================
        odpoved = session.delete(URL, json=pracovnik, timeout=5)
        
        assert odpoved.status_code == 200, \
            f"DELETE zlyhal: {odpoved.status_code}, {odpoved.text}"
        print("DELETE OK")

        # 6. Nacitanie vsetkych pracovnikov po delete. ===========================================
        odpoved = session.get(URL, timeout=5)

        assert odpoved.status_code == 200, \
            f"GET zlyhal: {odpoved.status_code}, {odpoved.text}"
        pracovnici = odpoved.json()
        print("GET OK")

        # 7. Vyhladanie zruseneho pracovnika podla ID. =================================================
        najdenyPracovnik = None

        for pracovnik in pracovnici:
            if pracovnik["id"] == novyPracovnik["id"]:
                najdenyPracovnik = pracovnik
                break

        assert najdenyPracovnik is None, \
            f"Zruseny pracovnik s pozadovanym ID bol najdeny: {pracovnik}\n"
        print("Pracovnik bol naozaj zruseny.")
        
    finally:
        session.close()
    
if __name__ == "__main__":
    try:
        test_POST_GET_DELETE()
        print("test_POST_GET_DELETE PASS")

    except (AssertionError, requests.RequestException) as error:
        print("TEST FAIL")
        print(error)
        raise SystemExit(1)
    finally:
        session.close