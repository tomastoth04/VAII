/**
 * Odošle formulár na mazanie cez fetch() a po úspechu odstráni riadok zo zoznamu bez obnovenia stránky.
 * Bez JavaScriptu sa formulár odošle klasicky a server presmeruje (progressive enhancement).
 */
class DeleteForm {
    /**
     * Nájde k formuláru tlačidlo, riadok a počítadlo a zaregistruje obsluhu odoslania formulára.
     *
     * @param {HTMLFormElement} form Formulár s triedou delete-form (skryté pole id, atribút data-confirm).
     */
    constructor(form) {
        this.form = form;
        this.button = form.querySelector('button');
        this.row = form.closest('.manage-row');
        this.count = document.querySelector('.manage-count');
        this.form.addEventListener('submit', (event) => this.submit(event));
    }

    /**
     * Obsluha udalosti submit: zastaví klasické odoslanie, opýta sa na potvrdenie a formulár odošle
     * na pozadí cez fetch(). Počas čakania na odpoveď je tlačidlo zablokované (ochrana pred dvojklikom).
     * Pri chybe (chyba siete, HTTP chyba, neplatný JSON) zobrazí hlášku a riadok ponechá.
     *
     * @param {SubmitEvent} event Udalosť odoslania formulára.
     * @returns {Promise<void>}
     */
    async submit(event) {
        event.preventDefault();
        if (!confirm(this.form.dataset.confirm)) {
            return;
        }
        this.button.disabled = true;
        try {
            const response = await fetch(this.form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: new FormData(this.form)
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const data = await response.json();
            this.removeRow(data.count);
        } catch (error) {
            console.error(error);
            alert('Deleting failed. Please refresh the page and try again.');
        } finally {
            this.button.disabled = false;
        }
    }

    /**
     * Po úspešnom zmazaní odstráni riadok zo zoznamu a zapíše nový počet záznamov.
     * Ak bol zmazaný posledný záznam, obnoví stránku, aby server zobrazil hlášku o prázdnom zozname.
     *
     * @param {number} count Počet záznamov, ktoré po zmazaní zostali v databáze (z odpovede servera).
     */
    removeRow(count) {
        this.row.remove();
        this.count.textContent = count;
        if (count === 0) {
            location.reload();
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-form').forEach((form) => new DeleteForm(form));
});
