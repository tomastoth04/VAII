/**
 * Pri registrácii priebežne kontroluje, či sa „Confirm Password“ zhoduje s heslom.
 * Rozhodujúca kontrola je stále na serveri (AuthController) – toto je len okamžitá spätná väzba.
 */
class PasswordMatch {
    /**
     * @param {HTMLInputElement} password Pole s heslom.
     * @param {HTMLInputElement} confirm Pole s potvrdením hesla.
     */
    constructor(password, confirm) {
        this.password = password;
        this.confirm = confirm;
        // Kontrola pri písaní do oboch polí – heslo sa môže zmeniť aj po vyplnení potvrdenia.
        this.password.addEventListener('input', () => this.check());
        this.confirm.addEventListener('input', () => this.check());
    }


    /**
     * Ak sa potvrdenie nezhoduje s heslom, nastaví poľu vlastnú chybu (prehliadač formulár neodošle);
     * prázdny reťazec chybu zruší. Prázdne potvrdenie rieši atribút required.
     */
    check() {
        const mismatch = this.confirm.value !== '' && this.confirm.value !== this.password.value;
        this.confirm.setCustomValidity(mismatch ? 'Passwords do not match.' : '');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const password = document.querySelector('#password');
    const confirm = document.querySelector('#password_confirm');
    // Prihlásenie má tiež #password, ale nie #password_confirm – tam sa nič nespustí.
    if (password && confirm) {
        new PasswordMatch(password, confirm);
    }
});
