/**
 * Rozbaľovacie menu postavené na elemente <details> (napr. Management v hlavičke).
 *
 * Otváranie a zatváranie klikom na <summary> zvláda prehliadač sám (funguje aj bez JavaScriptu).
 * Trieda pridáva zatvorenie menu klikom kamkoľvek mimo neho a klávesom Esc.
 */
class Dropdown {
    /**
     * Zapamätá si menu a jeho <summary> a napojí udalosti na celý dokument – vďaka bublaniu udalostí
     * sa k nim dostane klik alebo stlačená klávesa z hociktorého miesta stránky.
     *
     * @param {HTMLDetailsElement} details Element <details> s menu.
     */
    constructor(details) {
        this.details = details;
        this.summary = details.querySelector('summary');

        document.addEventListener('click', (event) => this.handleOutsideClick(event));
        document.addEventListener('keydown', (event) => this.handleKeydown(event));
    }


    /**
     * Zatvorí otvorené menu, ak sa kliklo mimo neho. Klik na <summary> je vnútri menu,
     * ten necháme na prehliadač (otvorí/zatvorí menu sám).
     *
     * @param {MouseEvent} event Udalosť kliknutia.
     */
    handleOutsideClick(event) {
        if (this.details.open && !this.details.contains(event.target)) {
            this.close();
        }
    }


    /**
     * Pri klávese Esc zatvorí otvorené menu a vráti zameranie na <summary>,
     * aby používateľ ovládajúci stránku klávesnicou nestratil miesto, kde bol.
     *
     * @param {KeyboardEvent} event Udalosť stlačenia klávesy.
     */
    handleKeydown(event) {
        if (event.key === 'Escape' && this.details.open) {
            this.close();
            this.summary.focus();
        }
    }


    /**
     * Zatvorí menu (to isté ako odstránenie atribútu open z <details>).
     */
    close() {
        this.details.open = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.nav-dropdown').forEach((details) => {
        new Dropdown(details);
    });
});
