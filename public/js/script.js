class GameCard {
    constructor(element) {
        this.element = element;
        this.title = element.dataset.title;
        this.genreIds = element.dataset.genres ? element.dataset.genres.split(',').map(Number) : [];
        this.releaseDate = element.dataset.releaseDate || null;
        this.addedAt = element.dataset.addedAt || null;
    }

    matches(searchText, selectedGenreIds) {
        const titleMatches = this.title.toLowerCase().includes(searchText.toLowerCase());
        const genresMatch = selectedGenreIds.length === 0 || selectedGenreIds.every(id => this.genreIds.includes(id));
        return titleMatches && genresMatch;
    }

    setVisible(visible) {
        this.element.hidden = !visible;
    }
}

class GameCatalog {
    constructor(root) {
        this.searchInput = root.querySelector('.search-field input[type="search"]');
        this.selectSort = root.querySelector('.sort-field select[name="sort"]');
        this.genreCheckboxes = root.querySelectorAll('.filter-group input[type="checkbox"]');
        this.gameCards = Array.from(root.querySelectorAll('.game-card')).map(card => new GameCard(card));
        this.gameCount = root.querySelector('.results-heading strong');

        this.forms = root.querySelectorAll('form');

        this.grid = root.querySelector('.catalog-game-grid');

        this.emptyMessage = root.querySelector('.catalog-empty');

        this.bindEvents();
        this.update();
    }

    static SORTERS = {
        'title-asc': (a, b) => a.title.localeCompare(b.title),
        'release-desc': (a, b) => (b.releaseDate || '').localeCompare(a.releaseDate || ''),
        'added-desc': (a, b) => b.addedAt.localeCompare(a.addedAt),
    };

    getSearchText() {
        return this.searchInput.value.trim();
    }

    /**
     * Vráti ID žánrov, ktoré sú vo filtri práve zaškrtnuté.
     * Príklad: zaškrtnuté Action (ID 1) a RPG (ID 3) → [1, 3]
     *
     * @returns {number[]} pole ID zaškrtnutých žánrov
     */
    getSelectedGenreIds() {
        return Array.from(this.genreCheckboxes)
            .filter(checkbox => checkbox.checked)
            // z každého checkboxu zoberieme jeho value (reťazec, napr. "3")
            // a prevedieme ho na číslo, aby sa dalo porovnať s genreIds v GameCard
            .map(checkbox => parseInt(checkbox.value, 10));
    }

    bindEvents() {
        this.searchInput.addEventListener('input', () => this.update());
        this.genreCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => this.update());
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

    update() {
        const searchText = this.getSearchText();
        const selectedGenreIds = this.getSelectedGenreIds();
        let visibleCount = 0;

        this.gameCards.forEach(card => {
            const isVisible = card.matches(searchText, selectedGenreIds);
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

document.addEventListener('DOMContentLoaded', () => {
    const catalogRoot = document.querySelector('.page-shell.catalog-page');
    if (!catalogRoot) return;
    new GameCatalog(catalogRoot);
});