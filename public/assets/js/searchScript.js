document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.querySelector(".search-bar input");
    const searchButton = document.querySelector(".search-bar button");
    let debounceTimeout;
    
    // CONFIG
    const searchDelay = 100; // ms

    // PRESS SEARCH LISTENER
    searchButton.addEventListener("click", async () => {
        await logSearch(searchInput.value, 0, 1);
        searchTerm(searchInput.value);
    });

    // ENTER PRESS LISTENER
    searchInput.addEventListener("keypress", async (e) => {
        if (e.key === "Enter") {
            await logSearch(searchInput.value, 0, 1);
            debugger;
            searchTerm(searchInput.value);
        }
    });

    // INPUT LISTENER
    searchInput.addEventListener("input", async (e) => {
        const query = e.target.value.trim();
        clearTimeout(debounceTimeout);

        if (query.length >= 2) {
            debounceTimeout = setTimeout(async () => {
                try {
                    const suggestions = await fetchSuggestions(query);
                    displaySuggestions(suggestions);
                } catch (error) {
                    console.error('Suggestion error:', error);
                    clearSuggestions();
                }
            }, searchDelay);
        } else {
            clearSuggestions();
        }
    });

    // CLOSE SUGGESTIONS WHEN CLICKING OUTSIDE
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-bar')) {
            clearSuggestions();
        }
    });
});

/**
 * Navigate to search results page
 */
function searchTerm(keyword) {
    const query = keyword.trim();
    if (!query) return;

    window.location.href = `/pages/search?q=${encodeURIComponent(query)}`;
}

/**
 * Fetch autocomplete suggestions from API
 * @param {string} keyword - Search query
 * @returns {Promise<Array<string>>} - Array of suggestion strings
 */
async function fetchSuggestions(keyword) {
    const query = keyword.trim();
    if (!query) return [];

    try {
        const response = await fetch(`/proxy/search/suggest?q=${encodeURIComponent(query)}&limit=5`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();
        
        // Handle the response format: { query: "...", suggestions: [...] }
        return data.suggestions || [];
        
    } catch (error) {
        console.error('Failed to fetch suggestions:', error);
        return [];
    }
}

/**
 * Display autocomplete suggestions dropdown
 * @param {Array<string>} suggestions - Array of suggestion strings
 */
function displaySuggestions(suggestions) {
    // Remove existing dropdown
    clearSuggestions();

    if (!suggestions || suggestions.length === 0) {
        return;
    }

    const searchBar = document.querySelector('.search-bar');
    const searchInput = searchBar.querySelector('input');
    
    // Create dropdown container
    const dropdown = document.createElement('div');
    dropdown.className = 'suggestions-dropdown';
    dropdown.style.cssText = `
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 8px 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        max-height: 300px;
        overflow-y: auto;
        z-index: 1000;
        margin-top: -1px;
    `;

    // Add each suggestion
    suggestions.forEach((suggestion, index) => {
        const item = document.createElement('div');
        item.className = 'suggestion-item';
        item.textContent = suggestion;
        item.style.cssText = `
            padding: 12px 16px;
            cursor: pointer;
            transition: background-color 0.2s;
            border-bottom: 1px solid #f1f5f9;
        `;

        // Hover effect
        item.addEventListener('mouseenter', () => {
            item.style.backgroundColor = '#f8fafc';
        });
        item.addEventListener('mouseleave', () => {
            item.style.backgroundColor = 'white';
        });

        // Click to search
        item.addEventListener('click', async () => {
            searchInput.value = suggestion;
            await logSearch(suggestion, 0, 1);
            searchTerm(suggestion);
        });

        // Remove border from last item
        if (index === suggestions.length - 1) {
            item.style.borderBottom = 'none';
        }

        dropdown.appendChild(item);
    });

    // Make search bar position relative
    if (getComputedStyle(searchBar).position === 'static') {
        searchBar.style.position = 'relative';
    }

    searchBar.appendChild(dropdown);
}

/**
 * Clear/remove suggestions dropdown
 */
function clearSuggestions() {
    const existingDropdown = document.querySelector('.suggestions-dropdown');
    if (existingDropdown) {
        existingDropdown.remove();
    }
}

/**
 * Keyboard navigation for suggestions (Arrow keys, Enter, Escape)
 */
document.addEventListener('keydown', async (e) => {
    const dropdown = document.querySelector('.suggestions-dropdown');
    if (!dropdown) return;

    const items = dropdown.querySelectorAll('.suggestion-item');
    const currentActive = dropdown.querySelector('.suggestion-item.active');
    let currentIndex = Array.from(items).indexOf(currentActive);

    switch(e.key) {
        case 'ArrowDown':
            e.preventDefault();
            if (currentIndex < items.length - 1) {
                if (currentActive) currentActive.classList.remove('active');
                items[currentIndex + 1].classList.add('active');
                items[currentIndex + 1].style.backgroundColor = '#f8fafc';
            } else if (items.length > 0) {
                if (currentActive) currentActive.classList.remove('active');
                items[0].classList.add('active');
                items[0].style.backgroundColor = '#f8fafc';
            }
            break;

        case 'ArrowUp':
            e.preventDefault();
            if (currentIndex > 0) {
                if (currentActive) {
                    currentActive.classList.remove('active');
                    currentActive.style.backgroundColor = 'white';
                }
                items[currentIndex - 1].classList.add('active');
                items[currentIndex - 1].style.backgroundColor = '#f8fafc';
            }
            break;

        case 'Enter':
            if (currentActive) {
                e.preventDefault();
                const searchInput = document.querySelector('.search-bar input');
                searchInput.value = currentActive.textContent;
                await logSearch(currentActive.textContent, 0, 1);
                searchTerm(currentActive.textContent);
            }
            break;

        case 'Escape':
            clearSuggestions();
            break;
    }
});


function logSearch(term, resultsCount, hasResults) {
    return fetch('/log/search', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            search_term: term,
            user_id: window.AUTH_USER_ID,
            session_id: window.SESSION_ID,
            results_count: resultsCount,
            has_results: hasResults
        })
    })
    .then(res => res.json())
    .then(data => {
        console.log('Search logged:', data);
        return data;
    })
    .catch(err => {
        console.error('Search logging failed:', err);
    });
}
