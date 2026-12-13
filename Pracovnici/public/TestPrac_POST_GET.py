import requests

URL = "http://localhost:8000/api/Pracovnici_RESTAPI.php"

novyPracovnik = {
    "id": 3,
    "meno": "Ladislav Bačo",
    "oddelenie": "Výroba",
    "aktivny": False
}

def test_POST_GET():

    # 1. Vlozenie noveho pracovnika.
    odpoved = requests.post(URL, json=novyPracovnik, timeout=5)

    assert odpoved.status_code == 201, \
        f"POST zlyhal: {odpoved.status_code}, {odpoved.text}"
    vlozenyPracovnik = odpoved.json()
    novyPracovnik["id"] = vlozenyPracovnik["id"]
    print("POST OK")

    # 2. Nacitanie vsetkych pracovnikov.
    odpoved = requests.get(URL, timeout=5)

    assert odpoved.status_code == 200, \
        f"GET zlyhal: {odpoved.status_code}, {odpoved.text}"
    pracovnici = odpoved.json()
    print("GET OK")

    # 3. Vyhladanie pracovnika podla ID.
    najdenyPracovnik = None

    for pracovnik in pracovnici:
        if pracovnik["id"] == novyPracovnik["id"]:
            najdenyPracovnik = pracovnik
            break

    assert najdenyPracovnik is not None, \
        "Pracovnik s pozadovanym ID nebol najdeny."

    # 4. Porovnanie udajov.
    assert najdenyPracovnik == novyPracovnik, \
        f"Udaje nesedia:\n" \
        f"Ocakavane: {novyPracovnik}\n" \
        f"Ziskane:   {najdenyPracovnik}"
    print("Porovnanie udajov OK")

if __name__ == "__main__":
    try:
        test_POST_GET()
        print("TEST PASS")

    except (AssertionError, requests.RequestException) as error:
        print("TEST FAIL")
        print(error)
        raise SystemExit(1)