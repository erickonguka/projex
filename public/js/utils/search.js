// Document Search Functionality
class SearchManager {
    constructor() {
        this.searchInput = null;
        this.searchResults = null;
        this.debounceTimer = null;
        this.init();
    }

    init() {
        this.createSearchUI();
        this.setupEventListeners();
    }

    createSearchUI() {
        // Search UI is now in the blade template
        this.searchInput = document.getElementById('documentSearch');
        this.searchResults = document.getElementById('searchResults');
    }

    setupEventListeners() {
        if (!this.searchInput) return;

        this.searchInput.addEventListener('input', (e) => {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.performSearch(e.target.value);
            }, 300);
        });

        this.searchInput.addEventListener('focus', () => {
            if (this.searchInput.value) {
                this.searchResults.classList.remove('hidden');
            }
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-container')) {
                this.searchResults.classList.add('hidden');
            }
        });
    }

    async performSearch(query) {
        if (!query.trim()) {
            this.searchResults.classList.add('hidden');
            return;
        }

        try {
            const response = await fetch(`/documents/search?q=${encodeURIComponent(query)}`, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const results = await response.json();
            this.displayResults(results, query);
        } catch (error) {
            console.error('Search error:', error);
            this.searchResults.innerHTML = `
                <div class="p-4 text-center text-red-500">
                    <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                    <div>Search failed. Please try again.</div>
                </div>
            `;
            this.searchResults.classList.remove('hidden');
        }
    }

    displayResults(results, query) {
        if (results.length === 0) {
            this.searchResults.innerHTML = `
                <div class="p-4 text-center text-gray-500">
                    <i class="fas fa-search text-2xl mb-2"></i>
                    <div>No documents found for "${query}"</div>
                </div>
            `;
        } else {
            this.searchResults.innerHTML = results.map(doc => `
                <div class="p-3 hover:bg-gray-50 cursor-pointer border-b border-gray-100 last:border-b-0" 
                     onclick="window.location.href='/d/${doc.slug}'">
                    <div class="font-medium text-gray-900">${this.highlightMatch(doc.title, query)}</div>
                    <div class="text-xs text-gray-500 mt-1">${this.formatDate(doc.updated_at)}</div>
                </div>
            `).join('');
        }
        
        this.searchResults.classList.remove('hidden');
    }

    highlightMatch(text, query) {
        const regex = new RegExp(`(${query})`, 'gi');
        return text.replace(regex, '<mark class="bg-yellow-200">$1</mark>');
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
        
        if (diffDays === 0) return 'Today';
        if (diffDays === 1) return 'Yesterday';
        if (diffDays < 7) return `${diffDays} days ago`;
        
        return date.toLocaleDateString();
    }
}

// Initialize search when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('documentsPanel')) {
        window.searchManager = new SearchManager();
    }
});