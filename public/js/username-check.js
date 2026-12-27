/**
 * Pri registrácii počas písania overí na serveri (AJAX), či je používateľské meno voľné.
 * Je to len pohodlie pre používateľa – rozhodujúca kontrola prebehne na serveri pri odoslaní formulára.
 */
class UsernameChecker {
    static DELAY = 400;     // ms od posledného stlačenia klávesu
    static MIN_LENGTH = 3;  // kratšie meno nemá zmysel kontrolovať (je aj tak neplatné)

    /**
     * Nájde element pre hlášku a zaregistruje obsluhu písania do poľa. Kontrola sa spustí až po
     * DELAY ms od posledného stlačenia klávesu (debounce), aby sa server nepýtal pri každom písmene.
     *
     * @param {HTMLInputElement} input Pole pre používateľské meno s atribútom data-check-url.
     */
    constructor(input) {
        this.input = input;
        this.message = input.parentElement.querySelector('.username-taken');
        this.timer = null;
        this.input.addEventListener('input', () => {
            clearTimeout(this.timer);   // zruš predošlé čakanie
            this.timer = setTimeout(() => this.check(), UsernameChecker.DELAY);
        });
    }

    /**
     * Opýta sa servera (GET, AJAX), či je zadané meno voľné, a podľa odpovede zobrazí alebo skryje hlášku.
     * Kratšie mená nekontroluje. Odpoveď ignoruje, ak sa meno v poli medzičasom zmenilo (odpovede
     * nemusia prísť v poradí, v akom išli požiadavky). Pri chybe hlášku len skryje – server meno
     * skontroluje aj tak pri odoslaní formulára.
     *
     * @returns {Promise<void>}
     */
    async check() {
        const username = this.input.value.trim();
        if (username.length < UsernameChecker.MIN_LENGTH) {
            this.message.hidden = true;
            return;
        }
        try {
            const url = this.input.dataset.checkUrl + '&username=' + encodeURIComponent(username);
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const data = await response.json();

            if (this.input.value.trim() !== username) {
                return;     // meno sa medzičasom zmenilo, odpoveď je stará
            }

            this.message.textContent = 'This username is already taken.';
            this.message.hidden = data.available;
        } catch (error) {
            console.error(error);
            this.message.hidden = true;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-check-url]').forEach((input) => new UsernameChecker(input));
});
