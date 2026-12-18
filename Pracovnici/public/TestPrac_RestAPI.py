import os
import re
import requests
from py_import.prihlasenie import prihlas

URL = "http://localhost:8000/api/Pracovnici_RestAPI.php"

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