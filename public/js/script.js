/**
 * Vyhľadávanie, filtrovanie a triedenie hier v katalógu priamo v prehliadači.
 *
 * Údaje o hrách sa čítajú z atribútov data-* na kartách (App/Views/Game/_card.view.php), takže pri zmene
 * filtra sa nič neposiela na server – karty sa len skryjú alebo zobrazia a preusporiadajú.
 */
class GameCard {
    /**
     * Načíta údaje hry z atribútov data-* karty (ID žánrov a platforiem prevedie z "1,3" na [1, 3]).
     *
     * @param {HTMLElement} element Element <article class="game-card"> s atribútmi data-*.
     */
    constructor(element) {
        this.element = element;
        this.title = element.dataset.title;
        this.genreIds = element.dataset.genres ? element.dataset.genres.split(',').map(Number) : [];
        this.platformIds = element.dataset.platforms ? element.dataset.platforms.split(',').map(Number) : [];
        this.releaseDate = element.dataset.releaseDate || null;
        this.addedAt = element.dataset.addedAt || null;
        this.rating = element.dataset.rating ? Number(element.dataset.rating) : null;
    }


    /**
     * Zistí, či karta vyhovuje všetkým filtrom naraz.
     *
     * Žánre (every): hra musí mať všetky zaškrtnuté žánre – filter výber zužuje, napr. Action + RPG = akčné RPG.
     * Platformy (some): stačí aspoň jedna zo zaškrtnutých – kto má PC aj Switch, chce vidieť hry,
     * ktoré si zahrá aspoň na jednom z nich. Nič nezaškrtnuté = bez obmedzenia.
     *
     * @param {string} searchText Hľadaný text (porovnáva sa s názvom bez ohľadu na veľké a malé písmená).
     * @param {number[]} selectedGenreIds ID zaškrtnutých žánrov.
     * @param {number[]} selectedPlatformIds ID zaškrtnutých platforiem.
     * @param {number|null} minRating Minimálne priemerné hodnotenie; null = bez obmedzenia.
     * @returns {boolean} True, ak sa má karta zobraziť.
     */
    matches(searchText, selectedGenreIds, selectedPlatformIds, minRating) {
        const titleMatches = this.title.toLowerCase().includes(searchText.toLowerCase());
        const genresMatch = selectedGenreIds.length === 0 || selectedGenreIds.every(id => this.genreIds.includes(id));
        const platformsMatch = selectedPlatformIds.length === 0 || selectedPlatformIds.some(id => this.platformIds.includes(id));
        const ratingMatches = minRating === null || (this.rating !== null && this.rating >= minRating);
        return titleMatches && genresMatch && platformsMatch && ratingMatches;
    }


    /**
     * Zobrazí alebo skryje kartu (atribút hidden).
     *
     * @param {boolean} visible True = zobraziť, false = skryť.
     */
    setVisible(visible) {
        this.element.hidden = !visible;
    }
}

/**
 * Ovládanie katalógu: vyhľadávanie podľa názvu, filtre (žánre, platformy, hodnotenie) a triedenie.
 */
class GameCatalog {
    /**
     * Nájde ovládacie prvky a karty katalógu, napojí udalosti a hneď použije aktuálne nastavenie filtrov.
     *
     * Checkboxy žánrov a platforiem sa vyberajú podľa atribútu name – spoločný selektor
     * (napr. všetky checkboxy vo .filter-group) by žánrom priradil aj platformy.
     *
     * @param {HTMLElement} root Koreňový element stránky katalógu (.catalog-page).
     */
    constructor(root) {
        this.searchInput = root.querySelector('.search-field input[type="search"]');
        this.selectSort = root.querySelector('.sort-field select[name="sort"]');
        this.genreCheckboxes = root.querySelectorAll('input[name="genre[]"]');
        this.platformCheckboxes = root.querySelectorAll('input[name="platform[]"]');
        this.ratingRadios = root.querySelectorAll('input[name="rating"]');
        this.gameCards = Array.from(root.querySelectorAll('.game-card')).map(card => new GameCard(card));
        this.gameCount = root.querySelector('.results-heading strong');

        this.forms = root.querySelectorAll('form');

        this.grid = root.querySelector('.catalog-game-grid');

        this.emptyMessage = root.querySelector('.empty-state');

        this.bindEvents();
        this.update();
    }


    /**
     * Porovnávacie funkcie pre Array.sort() podľa hodnoty v selecte triedenia
     * (záporné číslo = karta a pôjde pred kartu b). Hry bez dátumu vydania alebo bez hodnotenia skončia na konci.
     */
    static SORTERS = {
        'title-asc': (a, b) => a.title.localeCompare(b.title),
        'release-desc': (a, b) => (b.releaseDate || '').localeCompare(a.releaseDate || ''),
        'added-desc': (a, b) => b.addedAt.localeCompare(a.addedAt),
        'rating-desc': (a, b) => (b.rating ?? 0) - (a.rating ?? 0),
    };


    /**
     * @returns {string} Text z vyhľadávacieho poľa bez medzier na začiatku a na konci.
     */
    getSearchText() {
        return this.searchInput.value.trim();
    }


    /**
     * Vráti minimálne hodnotenie podľa zaškrtnutého prepínača (radio) vo filtri.
     *
     * @returns {number|null} Napr. 8 pre „8.0+“; null pri „Any rating“.
     */
    getMinRating() {
        const selected = Array.from(this.ratingRadios).find(radio => radio.checked);
        if (!selected || selected.value === '') {
            return null;
        }
        return parseInt(selected.value, 10);
    }


    /**
     * Vráti ID žánrov, ktoré sú vo filtri práve zaškrtnuté.
     * Príklad: zaškrtnuté Action (ID 1) a RPG (ID 3) → [1, 3]
     *
     * @returns {number[]} pole ID zaškrtnutých žánrov
     */
    getSelectedGenreIds() {
        return this.getSelectedIds(this.genreCheckboxes);
    }


    /**
     * Vráti ID platforiem, ktoré sú vo filtri práve zaškrtnuté.
     * Príklad: zaškrtnuté PC (ID 1) a Nintendo Switch (ID 4) → [1, 4]
     *
     * @returns {number[]} pole ID zaškrtnutých platforiem
     */
    getSelectedPlatformIds() {
        return this.getSelectedIds(this.platformCheckboxes);
    }


    /**
     * Spoločný kód pre žánre aj platformy: vráti hodnoty zaškrtnutých checkboxov ako čísla.
     *
     * Hodnota checkboxu (value) je vždy reťazec, napr. "3". Prevádza sa na číslo, aby sa dala porovnať
     * s ID v GameCard – includes() porovnáva striktne, takže "3" by sa s číslom 3 nezhodovalo.
     *
     * @param {NodeListOf<HTMLInputElement>} checkboxes Checkboxy jednej skupiny filtra.
     * @returns {number[]} ID zaškrtnutých checkboxov.
     */
    getSelectedIds(checkboxes) {
        return Array.from(checkboxes)
            .filter(checkbox => checkbox.checked)
            .map(checkbox => parseInt(checkbox.value, 10));
    }


    /**
     * Napojí udalosti: každá zmena vyhľadávania, filtrov alebo triedenia hneď prekreslí katalóg.
     */
    bindEvents() {
        this.searchInput.addEventListener('input', () => this.update());
        this.genreCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => this.update());
        });
        this.platformCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => this.update());
        });

        this.ratingRadios.forEach(radio => {
            radio.addEventListener('change', () => this.update());
        });

        // Filtrujeme priebežne v JS, takže formuláre sa nesmú odoslať
        // (napr. Enterom vo vyhľadávaní), inak by sa stránka znova načítala.
        this.forms.forEach(form => {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
            });
        });

        this.selectSort.addEventListener('change', () => this.update());
    }


    /**
     * Prekreslí katalóg podľa aktuálnych filtrov: skryje nevyhovujúce karty, zoradí karty, aktualizuje
     * počet nájdených hier a pri nule zobrazí správu „No games match…“.
     *
     * Zoradené karty sa vkladajú späť do mriežky cez appendChild(). Ten existujúci element presunie
     * na koniec (nevytvorí kópiu), takže postupným vložením všetkých kariet vznikne nové poradie.
     */
    update() {
        const searchText = this.getSearchText();
        const selectedGenreIds = this.getSelectedGenreIds();
        const selectedPlatformIds = this.getSelectedPlatformIds();
        const minRating = this.getMinRating();
        let visibleCount = 0;

        this.gameCards.forEach(card => {
            const isVisible = card.matches(searchText, selectedGenreIds, selectedPlatformIds, minRating);
            card.setVisible(isVisible);
            if (isVisible) visibleCount++;
        });

        const sorter = GameCatalog.SORTERS[this.selectSort.value];
        if (sorter) {
            this.gameCards.sort(sorter);
            this.gameCards.forEach(card => this.grid.appendChild(card.element));
        }

        this.gameCount.textContent = visibleCount;

        this.emptyMessage.hidden = visibleCount !== 0;
    }
}

// script.js sa načítava na každej stránke (layout), katalóg sa však spustí len na stránke Game Catalog.
document.addEventListener('DOMContentLoaded', () => {
    const catalogRoot = document.querySelector('.page-shell.catalog-page');
    if (!catalogRoot) return;
    new GameCatalog(catalogRoot);
});
