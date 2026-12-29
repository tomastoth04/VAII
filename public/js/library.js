/**
 * Filter stavov v záložke Library na stránke My Library (Library/index.view.php).
 *
 * Tlačidlá filtra sú v HTML skryté (hidden) a zobrazí ich až tento skript – bez JavaScriptu by nič nerobili
 * a používateľ vidí všetky hry (progressive enhancement).
 */
class LibraryFilter {
    /**
     * Nájde tlačidlá filtra, položky knižnice a správu pre prázdny výsledok, zobrazí filter
     * a napojí kliknutia na tlačidlá.
     *
     * @param {HTMLElement} root Kontajner .status-filter s tlačidlami .status-filter-button.
     */
    constructor(root) {
        this.root = root;
        this.buttons = root.querySelectorAll('.status-filter-button');
        this.items = document.querySelectorAll('.library-item');
        this.emptyMessage = document.querySelector('.library-filter-empty');

        this.root.hidden = false;
        this.buttons.forEach(button => {
            button.addEventListener('click', () => this.select(button));
        });

        // Na začiatku je aktívne tlačidlo All (trieda active v HTML) – nastaví aj aria-pressed.
        this.select(root.querySelector('.status-filter-button.active') ?? this.buttons[0]);
    }


    /**
     * Označí kliknuté tlačidlo ako aktívne (trieda active, aria-pressed pre čítačky obrazovky)
     * a vyfiltruje hry podľa jeho stavu.
     *
     * @param {HTMLButtonElement} selectedButton Kliknuté tlačidlo.
     */
    select(selectedButton) {
        this.buttons.forEach(button => {
            const isActive = button === selectedButton;
            // toggle(názov, podmienka): pri true triedu pridá, pri false odstráni.
            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });
        this.filter(selectedButton.dataset.status);
    }


    /**
     * Zobrazí len hry so zvoleným stavom; prázdny stav (tlačidlo All) zobrazí všetky.
     * Ak nezostane žiadna hra, zobrazí správu „No games with this status.“
     *
     * @param {string} status Stav z data-status tlačidla, napr. "playing"; "" = všetky.
     */
    filter(status) {
        let visibleCount = 0;
        this.items.forEach(item => {
            const isVisible = status === '' || item.dataset.status === status;
            item.hidden = !isVisible;
            if (isVisible) visibleCount++;
        });

        if (this.emptyMessage) {
            this.emptyMessage.hidden = visibleCount !== 0;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const filterRoot = document.querySelector('.status-filter');
    if (filterRoot) {
        new LibraryFilter(filterRoot);
    }
});
