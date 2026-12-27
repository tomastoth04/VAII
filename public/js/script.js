class GameCard {
    constructor(element) {
        this.element = element;
        this.title = element.dataset.title;
        this.genreIds = element.dataset.genres ? element.dataset.genres.split(',').map(Number) : [];
        this.releaseDate = element.dataset.releaseDate || null;
        this.addedAt = element.dataset.addedAt || null;
        this.rating = element.dataset.rating ? Number(element.dataset.rating) : null;
    }

    matches(searchText, selectedGenreIds, minRating) {
        const titleMatches = this.title.toLowerCase().includes(searchText.toLowerCase());
        const genresMatch = selectedGenreIds.length === 0 || selectedGenreIds.every(id => this.genreIds.includes(id));
        const ratingMatches = minRating === null || (this.rating !== null && this.rating >= minRating);
        return titleMatches && genresMatch && ratingMatches;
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
        this.ratingRadios = root.querySelectorAll('input[name="rating"]');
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
        'rating-desc': (a, b) => (b.rating ?? 0) - (a.rating ?? 0),
    };

    getSearchText() {
        return this.searchInput.value.trim();
    }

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

    update() {
        const searchText = this.getSearchText();
        const selectedGenreIds = this.getSelectedGenreIds();
        const minRating = this.getMinRating();
        let visibleCount = 0;


        this.gameCards.forEach(card => {
            const isVisible = card.matches(searchText, selectedGenreIds, minRating);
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
