class Pracovnik {
    // Súkromné vlastnosti.
    #id;
    #meno;
    #oddelenie;
    #aktivny;

    constructor(
        id = 0,
        meno = "",
        oddelenie = "IT",
        aktivny = true
    ) {
        this.#id = id;
        this.#meno = meno;
        this.#oddelenie = oddelenie;
        this.#aktivny = aktivny;
    }

    get id() { return this.#id; }

	get meno() { return this.#meno; }
    set meno(hodnota) { this.#meno = hodnota; }

    get oddelenie() { return this.#oddelenie; }
    set oddelenie(hodnota) { this.#oddelenie = hodnota; }

    get aktivny() { return this.#aktivny; }
    set aktivny(hodnota) { this.#aktivny = hodnota; }

    // Vytvorí samostatnú kópiu pracovníka.
    kopia() {
        return new Pracovnik(
            this.#id,
            this.#meno,
            this.#oddelenie,
            this.#aktivny
        );
    }

    toJSON() { // Určí podobu objektu pri JSON.stringify().
        return {
            id: this.#id,
            meno: this.#meno,
            oddelenie: this.#oddelenie,
            aktivny: this.#aktivny
        };
    }

    static zObjektu(objekt) { // Z obyčajného objektu vytvorí inštanciu triedy.
        return new Pracovnik(
            objekt.id,
            objekt.meno,
            objekt.oddelenie,
            objekt.aktivny
        );
    }

	equals(iny) {
		return iny instanceof Pracovnik &&
			this.#id === iny.id &&
			this.#meno === iny.meno &&
			this.#oddelenie === iny.oddelenie &&
			this.#aktivny === iny.aktivny;
	}
}