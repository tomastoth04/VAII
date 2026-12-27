/**
 * Pri zmene roly v tabuľke používateľov ju uloží na pozadí cez fetch() (in-place editing).
 * Bez JavaScriptu sa rola ukladá klasicky tlačidlom Save.
 */
class RoleForm {
    /**
     * Nájde v riadku select a tlačidlo Save, tlačidlo skryje (rola sa ukladá automaticky)
     * a zaregistruje obsluhu zmeny selectu. Zapamätá si aktuálnu rolu, aby ju pri chybe vedel vrátiť.
     *
     * @param {HTMLFormElement} form Formulár s triedou role-form (skryté pole id, select role, tlačidlo Save).
     */
    constructor(form) {
        this.form = form;
        this.select = form.querySelector('select');
        this.button = form.querySelector('button');
        this.savedRole = this.select.value;   // naposledy uložená rola – na vrátenie pri chybe
        this.button.hidden = true;
        this.select.addEventListener('change', () => this.save());
    }

    /**
     * Obsluha udalosti change: odošle formulár na pozadí cez fetch() a uloží novú rolu.
     * FormData sa vytvára ešte pred zablokovaním selectu – zablokované polia sa do FormData nezahrnú.
     * Pri úspechu si zapamätá rolu vrátenú serverom, pri chybe vráti select na naposledy uloženú rolu
     * a zobrazí hlášku, aby používateľ nevidel rolu, ktorá v databáze nie je.
     *
     * @returns {Promise<void>}
     */
    async save() {
        const formData = new FormData(this.form);
        this.select.disabled = true;

        try {
            const response = await fetch(this.form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const data = await response.json();
            this.savedRole = data.role;
            this.select.value = data.role;
        } catch (error) {
            console.error(error);
            this.select.value = this.savedRole;
            alert('Saving role failed. Please refresh the page and try again.');
        } finally {
            this.select.disabled = false;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.role-form').forEach((form) => new RoleForm(form));
});
