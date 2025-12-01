import * as API from '/public/assets/js/contentScript.js';

// ==========================================
// TEMPLATE STRINGS
// ==========================================

const productCard = `
    <div class="product-card" data-slug="\${slug}" data-product-id="\${product_id}">
        <a href="/product?p=\${slug}" class="product-main-link">
            <div class="product-img">
                <img src="\${image_url}" alt="\${name}" loading="lazy" 
                     onerror="this.src='/public/assets/images/default.png'">
                <span class="site-badge" style="background:\${badgeColor}; color:#fff;">
                    \${site}
                </span>
            </div>
            <div class="product-info">
                <h3 class="product-title">\${name}</h3>
                <p class="product-price">₱\${formattedPrice}</p>
                <div class="product-rating">
                    \${ratingStars}
                    <span class="rating-text">\${rating}</span>
                </div>
            </div>
        </a>
        <div class="product-actions">
            <a href="\${original_link}" target="_blank" class="add-to-cart-btn">
                <i class="fas fa-external-link-alt"></i> View Deal
            </a>
            <button class="wishlist-btn \${isBookmarked ? 'bookmarked' : ''}" onclick="toggleBookmark(\${product_id}, this)">
                <i class="\${isBookmarked ? 'fas' : 'far'} fa-heart"></i>
            </button>
        </div>
    </div>
`;

// ==========================================
// STATE MANAGEMENT
// ==========================================

const searchState = {
    query: '',
    filters: {
        category: '',
        site: '',
        sort_by: 'relevance',
        min_price: null,
        max_price: null,
        min_rating: null,
        max_rating: null
    },
    currentPage: 1,
    pageSize: 20,
    results: null,
    categories: [],
    sites: [],
    priceRange: { min: 0, max: 100000 },
    bookmarks: new Set() // Track bookmarked products
};

// ==========================================
// INITIALIZATION
// ==========================================

async function initializeSearchPage() {
    try {
        await loadFiltersMetadata();
        await loadUserBookmarks(); // Load user bookmarks if logged in
        
        // Get URL parameters
        const query = API.getUrlParameter('q');
        const category = API.getUrlParameter('category');
        const site = API.getUrlParameter('site');
        const sortBy = API.getUrlParameter('sort_by');
        const page = API.getUrlParameter('page');
        
        // Set state from URL parameters
        if (query) {
            searchState.query = query;
            document.getElementById('searchInput').value = query;
        }
        
        if (category) {
            searchState.filters.category = category;
            document.getElementById('categoryFilter').value = category;
        }
        
        if (site) {
            searchState.filters.site = site;
            document.getElementById('siteFilter').value = site;
        }
        
        if (sortBy) {
            searchState.filters.sort_by = sortBy;
            document.getElementById('sortFilter').value = sortBy;
        }
        
        if (page) {
            searchState.currentPage = parseInt(page);
        }
        
        // Perform search if we have query OR filters
        if (query || category || site) {
            await performSearch();
        }
        
        setupEventListeners();
        console.log('✅ Search page initialized');
        
    } catch (error) {
        console.error('❌ Initialization error:', error);
        API.showError('Failed to initialize search page');
    }
}

// ==========================================
// LOAD USER BOOKMARKS
// ==========================================

async function loadUserBookmarks() {
    if (!window.currentUser) return;
    
    try {
        const bookmarks = await API.fetchUserBookmarks();
        if (bookmarks && Array.isArray(bookmarks)) {
            searchState.bookmarks = new Set(bookmarks.map(b => b.product_id));
            console.log('✅ Loaded bookmarks:', searchState.bookmarks.size);
        }
    } catch (error) {
        console.error('❌ Failed to load bookmarks:', error);
    }
}

// ==========================================
// LOAD METADATA
// ==========================================

async function loadFiltersMetadata() {
    try {
        const [categoriesData, sitesData] = await Promise.all([
            API.fetchCategories(),
            API.fetchSites()
        ]);
        
        searchState.categories = categoriesData || [];
        searchState.sites = sitesData || [];
        
        populateCategoryFilter(searchState.categories);
        populateSiteFilter(searchState.sites);
        
        console.log('✅ Filters loaded:', {
            categories: searchState.categories.length,
            sites: searchState.sites.length
        });
        
    } catch (error) {
        console.error('❌ Failed to load filters metadata:', error);
    }
}

function populateCategoryFilter(categories) {
    const select = document.getElementById('categoryFilter');
    if (!select) return;
    
    select.innerHTML = '<option value="">All Categories</option>';
    
    categories.forEach(cat => {
        const option = document.createElement('option');
        option.value = cat.category_name.toLowerCase();
        option.textContent = cat.category_name;
        select.appendChild(option);
    });
}

function populateSiteFilter(sites) {
    const select = document.getElementById('siteFilter');
    if (!select) return;
    
    select.innerHTML = '<option value="">All Platforms</option>';
    
    sites.forEach(site => {
        const option = document.createElement('option');
        option.value = site.site_name.toLowerCase();
        option.textContent = site.site_name;
        select.appendChild(option);
    });
}

// ==========================================
// EVENT LISTENERS
// ==========================================

function setupEventListeners() {
    // Search
    document.getElementById('searchButton')?.addEventListener('click', handleSearch);
    document.getElementById('searchInput')?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') handleSearch();
    });
    
    // Quick filters
    document.getElementById('categoryFilter')?.addEventListener('change', handleFilterChange);
    document.getElementById('sortFilter')?.addEventListener('change', handleFilterChange);
    document.getElementById('siteFilter')?.addEventListener('change', handleFilterChange);
    
    // Advanced filters
    document.getElementById('advancedFiltersBtn')?.addEventListener('click', toggleAdvancedFilters);
    document.getElementById('applyFilters')?.addEventListener('click', applyAdvancedFilters);
    document.getElementById('clearFilters')?.addEventListener('click', clearAdvancedFilters);
    document.getElementById('clearAllFilters')?.addEventListener('click', clearAllFilters);
    
    // Suggestion tags
    document.querySelectorAll('.suggestion-tag').forEach(tag => {
        tag.addEventListener('click', function() {
            const query = this.getAttribute('data-query') || this.textContent;
            document.getElementById('searchInput').value = query;
            handleSearch();
        });
    });
}

// ==========================================
// SEARCH HANDLERS
// ==========================================

async function handleSearch() {
    const query = document.getElementById('searchInput').value.trim();
    
    searchState.query = query;
    searchState.currentPage = 1;
    
    if (query) {
        API.updateUrlParameter('q', query);
    } else {
        API.removeUrlParameter('q');
    }
    
    API.removeUrlParameter('page'); // Reset to page 1
    
    await performSearch();
}

async function handleFilterChange() {
    searchState.filters.category = document.getElementById('categoryFilter').value;
    searchState.filters.sort_by = document.getElementById('sortFilter').value;
    searchState.filters.site = document.getElementById('siteFilter').value;
    searchState.currentPage = 1;
    
    // Update URL parameters
    if (searchState.filters.category) {
        API.updateUrlParameter('category', searchState.filters.category);
    } else {
        API.removeUrlParameter('category');
    }
    
    if (searchState.filters.site) {
        API.updateUrlParameter('site', searchState.filters.site);
    } else {
        API.removeUrlParameter('site');
    }
    
    if (searchState.filters.sort_by !== 'relevance') {
        API.updateUrlParameter('sort_by', searchState.filters.sort_by);
    } else {
        API.removeUrlParameter('sort_by');
    }
    
    API.removeUrlParameter('page'); // Reset to page 1
    
    await performSearch();
}

function toggleAdvancedFilters() {
    const panel = document.getElementById('advancedFilters');
    if (panel) {
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    }
}

// ==========================================
// APPLY ADVANCED FILTERS - UPDATED
// ==========================================

async function applyAdvancedFilters() {
    const minPriceInput = document.getElementById('minPrice');
    const maxPriceInput = document.getElementById('maxPrice');
    
    // Get and validate price inputs
    let minPrice = parseFloat(minPriceInput.value);
    let maxPrice = parseFloat(maxPriceInput.value);
    
    // Validate prices
    if (minPrice < 0) {
        API.showAlert('Minimum price cannot be negative', 'warning');
        return;
    }
    
    if (maxPrice < 0) {
        API.showAlert('Maximum price cannot be negative', 'warning');
        return;
    }
    
    if (minPrice > 999999) {
        API.showAlert('Maximum price is ₱999,999', 'warning');
        return;
    }
    
    if (maxPrice > 999999) {
        API.showAlert('Maximum price is ₱999,999', 'warning');
        return;
    }
    
    if (minPrice && maxPrice && minPrice > maxPrice) {
        API.showAlert('Minimum price cannot be greater than maximum price', 'warning');
        return;
    }
    
    searchState.filters.min_price = minPrice || null;
    searchState.filters.max_price = maxPrice || null;
    
    const minRatingSelect = document.getElementById('minRating');
    searchState.filters.min_rating = minRatingSelect.value ? parseFloat(minRatingSelect.value) : null;
    
    searchState.currentPage = 1;
    API.removeUrlParameter('page'); // Reset to page 1
    
    toggleAdvancedFilters();
    await performSearch();
}

function clearAdvancedFilters() {
    document.getElementById('minPrice').value = '';
    document.getElementById('maxPrice').value = '';
    document.getElementById('minRating').value = '';
    
    searchState.filters.min_price = null;
    searchState.filters.max_price = null;
    searchState.filters.min_rating = null;
    searchState.filters.max_rating = null;
}

async function clearAllFilters() {
    document.getElementById('categoryFilter').value = '';
    document.getElementById('sortFilter').value = 'relevance';
    document.getElementById('siteFilter').value = '';
    clearAdvancedFilters();
    
    searchState.filters = {
        category: '',
        site: '',
        sort_by: 'relevance',
        min_price: null,
        max_price: null,
        min_rating: null,
        max_rating: null
    };
    searchState.currentPage = 1;
    
    // Clear URL parameters
    API.removeUrlParameter('category');
    API.removeUrlParameter('site');
    API.removeUrlParameter('sort_by');
    API.removeUrlParameter('page');
    API.removeUrlParameter('q');
    
    document.getElementById('searchInput').value = '';
    
    showInitialState();
}

// ==========================================
// REMOVE INDIVIDUAL FILTER
// ==========================================

async function removeFilter(filterType, filterValue) {
    switch(filterType) {
        case 'category':
            searchState.filters.category = '';
            document.getElementById('categoryFilter').value = '';
            API.removeUrlParameter('category');
            break;
        case 'site':
            searchState.filters.site = '';
            document.getElementById('siteFilter').value = '';
            API.removeUrlParameter('site');
            break;
        case 'price':
            searchState.filters.min_price = null;
            searchState.filters.max_price = null;
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            break;
        case 'rating':
            searchState.filters.min_rating = null;
            searchState.filters.max_rating = null;
            document.getElementById('minRating').value = '';
            break;
    }
    
    searchState.currentPage = 1;
    API.removeUrlParameter('page');
    await performSearch();
}

// ==========================================
// SEARCH API CALL - UPDATED FOR BROWSE MODE
// ==========================================

async function performSearch() {
    showLoading();
    
    try {
        const params = {
            page: searchState.currentPage,
            page_size: searchState.pageSize,
            sort_by: searchState.filters.sort_by
        };
        
        // Add query only if it exists
        if (searchState.query) {
            params.q = searchState.query;
        }
        
        // Add all filters to params
        if (searchState.filters.category) params.category = searchState.filters.category;
        if (searchState.filters.site) params.site = searchState.filters.site;
        if (searchState.filters.min_price !== null) params.min_price = searchState.filters.min_price;
        if (searchState.filters.max_price !== null) params.max_price = searchState.filters.max_price;
        if (searchState.filters.min_rating !== null) params.min_rating = searchState.filters.min_rating;
        if (searchState.filters.max_rating !== null) params.max_rating = searchState.filters.max_rating;
        
        // Check if we have at least query OR filters for browse mode
        const hasQueryOrFilters = params.q || params.category || params.site || 
                                  params.min_price || params.max_price || 
                                  params.min_rating || params.max_rating;
        
        if (!hasQueryOrFilters) {
            showInitialState();
            hideLoading();
            return;
        }
        
        console.log('🔍 Searching with params:', params);
        
        const data = await API.searchProducts(params);
        
        searchState.results = data;
        
        // Update dynamic price range based on results
        updateDynamicPriceRange(data.results);
        
        displayResults(data);
        updateActiveFilters();
        
    } catch (error) {
        console.error('❌ Search error:', error);
        API.showError(error.message || 'Search failed. Please try again.');
        showNoResults();
    } finally {
        hideLoading();
    }
}

// ==========================================
// DYNAMIC PRICE RANGE
// ==========================================

function updateDynamicPriceRange(results) {
    if (!results || results.length === 0) return;
    
    const prices = results.map(p => {
        const product = p.product || p;
        return product.price || 0;
    }).filter(price => price > 0);
    
    if (prices.length > 0) {
        const min = Math.min(...prices);
        const max = Math.max(...prices);
        searchState.priceRange = { min, max };
    }
    
    const minInput = document.getElementById('minPrice');
    const maxInput = document.getElementById('maxPrice');
    
    if (minInput && !minInput.value) {
        minInput.placeholder = `Min (₱${searchState.priceRange.min.toLocaleString()})`;
        minInput.min = searchState.priceRange.min;
    }
    
    if (maxInput && !maxInput.value) {
        maxInput.placeholder = `Max (₱${searchState.priceRange.max.toLocaleString()})`;
        maxInput.max = searchState.priceRange.max;
    }
    
    console.log('💰 Dynamic price range:', searchState.priceRange);
}

// ==========================================
// DISPLAY RESULTS
// ==========================================

function displayResults(data) {
    if (!data.results || data.results.length === 0) {
        showNoResults();
        return;
    }
    
    document.getElementById('initialState').style.display = 'none';
    document.getElementById('noResults').style.display = 'none';
    document.getElementById('searchResults').style.display = 'block';
    
    const totalResults = data.pagination?.total_results || data.results.length;
    const mode = data.mode || 'search';
    
    // Update results count text
    if (searchState.query) {
        document.getElementById('resultsCountText').textContent = `${totalResults} products found`;
        document.getElementById('resultsCount').textContent = `${totalResults} results for "${searchState.query}"`;
    } else {
        // Browse mode
        const categoryName = searchState.filters.category || 'products';
        document.getElementById('resultsCountText').textContent = `${totalResults} products found`;
        document.getElementById('resultsCount').textContent = `Browsing ${categoryName} (${totalResults} products)`;
    }
    
    const productsGrid = document.getElementById('productsGrid');
    productsGrid.innerHTML = '';
    
    data.results.forEach(result => {
        // Handle both search and browse result formats
        const product = result.product || result;
        const card = createProductCardFromTemplate(product);
        productsGrid.innerHTML += card;
    });
    
    if (data.pagination) displayPagination(data.pagination);
    if (data.facets) displayFacets(data.facets);
    
    console.log('✅ Displayed', data.results.length, 'products (mode:', mode + ')');
}

function createProductCardFromTemplate(product) {
    const badgeColor = API.getSiteBadgeColor(product.site || product.site_name);
    const formattedPrice = API.formatPrice(product.price);
    const rating = product.rating || product.product_ratings || 0;
    const ratingStars = API.generateRatingStars(rating);
    const isBookmarked = searchState.bookmarks.has(product.product_id);
    
    return productCard
        .replace(/\$\{slug\}/g, product.slug || '')
        .replace(/\$\{product_id\}/g, product.product_id || '')
        .replace(/\$\{image_url\}/g, product.image_url || '/placeholder.svg?height=240&width=240')
        .replace(/\$\{name\}/g, product.name || product.product_name || 'Unknown Product')
        .replace(/\$\{site\}/g, product.site || product.site_name || 'Unknown')
        .replace(/\$\{badgeColor\}/g, badgeColor)
        .replace(/\$\{formattedPrice\}/g, formattedPrice)
        .replace(/\$\{ratingStars\}/g, ratingStars)
        .replace(/\$\{rating\}/g, rating.toFixed(1))
        .replace(/\$\{original_link\}/g, product.original_link || product.affiliate_link || '#')
        .replace(/\$\{isBookmarked\}/g, isBookmarked);
}

// ==========================================
// PAGINATION - FIXED
// ==========================================

function displayPagination(pagination) {
    const container = document.getElementById('paginationContainer');
    if (!container || !pagination || pagination.total_pages <= 1) {
        if (container) container.innerHTML = '';
        return;
    }
    
    const currentPage = pagination.page || searchState.currentPage;
    const totalPages = pagination.total_pages;
    
    container.innerHTML = `
        <div class="pagination">
            <button class="page-btn" ${!pagination.has_prev ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">
                <i class="fas fa-chevron-left"></i> Previous
            </button>
            <div class="page-numbers">${generatePageNumbers(currentPage, totalPages)}</div>
            <button class="page-btn" ${!pagination.has_next ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">
                Next <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        <div class="pagination-info">
            Page ${currentPage} of ${totalPages} (${pagination.total_results} total results)
        </div>
    `;
}

function generatePageNumbers(currentPage, totalPages) {
    let html = '';
    const maxVisible = 7;
    
    let start = Math.max(1, currentPage - Math.floor(maxVisible / 2));
    let end = Math.min(totalPages, start + maxVisible - 1);
    
    if (end - start < maxVisible - 1) {
        start = Math.max(1, end - maxVisible + 1);
    }
    
    if (start > 1) {
        html += `<button class="page-num" onclick="goToPage(1)">1</button>`;
        if (start > 2) html += `<span class="page-ellipsis">...</span>`;
    }
    
    for (let i = start; i <= end; i++) {
        html += `<button class="page-num ${i === currentPage ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
    }
    
    if (end < totalPages) {
        if (end < totalPages - 1) html += `<span class="page-ellipsis">...</span>`;
        html += `<button class="page-num" onclick="goToPage(${totalPages})">${totalPages}</button>`;
    }
    
    return html;
}

async function goToPage(page) {
    if (!page || page < 1) return;
    
    const totalPages = searchState.results?.pagination?.total_pages;
    if (totalPages && page > totalPages) return;
    
    searchState.currentPage = page;
    
    // Update URL parameter
    if (page > 1) {
        API.updateUrlParameter('page', page);
    } else {
        API.removeUrlParameter('page');
    }
    
    await performSearch();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ==========================================
// BOOKMARK FUNCTIONS
// ==========================================

async function toggleBookmark(productId, button) {
    if (!window.currentUser) {
        API.showAlert('Please log in to save bookmarks', 'warning');
        return;
    }
    
    try {
        const isCurrentlyBookmarked = searchState.bookmarks.has(productId);
        
        if (isCurrentlyBookmarked) {
            // Remove bookmark
            await API.removeBookmark(productId);
            searchState.bookmarks.delete(productId);
            button.classList.remove('bookmarked');
            button.innerHTML = '<i class="far fa-heart"></i>';
            API.showAlert('Removed from bookmarks', 'success');
        } else {
            // Add bookmark
            await API.addBookmark(productId);
            searchState.bookmarks.add(productId);
            button.classList.add('bookmarked');
            button.innerHTML = '<i class="fas fa-heart"></i>';
            API.showAlert('Added to bookmarks!', 'success');
        }
        
    } catch (error) {
        console.error('❌ Bookmark error:', error);
        API.showError('Failed to update bookmark');
    }
}

// ==========================================
// FACETS
// ==========================================

function displayFacets(facets) {
    const sidebar = document.getElementById('facetsSidebar');
    if (!sidebar) return;
    
    sidebar.innerHTML = '<h3>Refine Results</h3>';
    
    // Add Price Range Filter
    sidebar.appendChild(createPriceRangeFilter());
    
    if (facets.categories && Object.keys(facets.categories).length > 0) {
        sidebar.appendChild(createFacetSection('Categories', facets.categories, 'category', 5));
    }
    
    if (facets.sites && Object.keys(facets.sites).length > 0) {
        sidebar.appendChild(createFacetSection('Platforms', facets.sites, 'site', 5));
    }
    
    if (facets.rating_ranges && Object.keys(facets.rating_ranges).length > 0) {
        sidebar.appendChild(createFacetSection('Rating', facets.rating_ranges, 'rating'));
    }
}

// ==========================================
// CREATE PRICE RANGE FILTER
// ==========================================

function createPriceRangeFilter() {
    const section = document.createElement('div');
    section.className = 'facet-section price-range-section';
    
    const header = document.createElement('h4');
    header.textContent = 'Price Range';
    section.appendChild(header);
    
    const priceContent = document.createElement('div');
    priceContent.className = 'price-range-content';
    
    const { min, max } = searchState.priceRange;
    const currentMin = searchState.filters.min_price || min;
    const currentMax = searchState.filters.max_price || max;
    
    priceContent.innerHTML = `
        <div class="price-range-display">
            <span>₱<span id="sidebar-min-price">${currentMin.toLocaleString()}</span> - ₱<span id="sidebar-max-price">${currentMax.toLocaleString()}</span></span>
        </div>
        <div class="price-range-sliders">
            <input type="range" 
                   id="sidebar-min-range" 
                   class="price-slider" 
                   min="${min}" 
                   max="${max}" 
                   value="${currentMin}" 
                   step="${calculatePriceStep(min, max)}">
            <input type="range" 
                   id="sidebar-max-range" 
                   class="price-slider" 
                   min="${min}" 
                   max="${max}" 
                   value="${currentMax}" 
                   step="${calculatePriceStep(min, max)}">
        </div>
        <div class="price-range-inputs">
            <input type="number" 
                   id="sidebar-min-input" 
                   class="price-input" 
                   placeholder="Min" 
                   min="0" 
                   max="999999"
                   step="1"
                   value="${currentMin}">
            <span>–</span>
            <input type="number" 
                   id="sidebar-max-input" 
                   class="price-input" 
                   placeholder="Max" 
                   min="0" 
                   max="999999"
                   step="1"
                   value="${currentMax}">
        </div>
        <button class="apply-price-btn" id="sidebar-apply-price">Apply Price Range</button>
    `;
    
    section.appendChild(priceContent);
    
    setTimeout(() => {
        setupPriceRangeListeners();
    }, 0);
    
    return section;
}

function calculatePriceStep(min, max) {
    const range = max - min;
    if (range <= 100) return 1;
    if (range <= 1000) return 10;
    if (range <= 10000) return 50;
    return 100;
}

// ==========================================
// SETUP PRICE RANGE LISTENERS
// ==========================================

function setupPriceRangeListeners() {
    const minRange = document.getElementById('sidebar-min-range');
    const maxRange = document.getElementById('sidebar-max-range');
    const minInput = document.getElementById('sidebar-min-input');
    const maxInput = document.getElementById('sidebar-max-input');
    const minDisplay = document.getElementById('sidebar-min-price');
    const maxDisplay = document.getElementById('sidebar-max-price');
    const applyBtn = document.getElementById('sidebar-apply-price');
    
    if (!minRange || !maxRange || !minInput || !maxInput) return;
    
    // Update slider values when inputs change
    minInput.addEventListener('input', () => {
        let value = parseInt(minInput.value) || 0;
        
        // Validate input
        if (value < 0) value = 0;
        if (value > 999999) value = 999999;
        
        minInput.value = value;
        minRange.value = Math.min(value, parseInt(maxRange.value));
        if (minDisplay) minDisplay.textContent = value.toLocaleString();
    });
    
    maxInput.addEventListener('input', () => {
        let value = parseInt(maxInput.value) || searchState.priceRange.max;
        
        // Validate input
        if (value < 0) value = 0;
        if (value > 999999) value = 999999;
        
        maxInput.value = value;
        maxRange.value = Math.max(value, parseInt(minRange.value));
        if (maxDisplay) maxDisplay.textContent = value.toLocaleString();
    });
    
    // Update input values when sliders change
    minRange.addEventListener('input', () => {
        let value = parseInt(minRange.value);
        const maxValue = parseInt(maxRange.value);
        
        if (value > maxValue) {
            value = maxValue;
            minRange.value = value;
        }
        
        minInput.value = value;
        if (minDisplay) minDisplay.textContent = value.toLocaleString();
    });
    
    maxRange.addEventListener('input', () => {
        let value = parseInt(maxRange.value);
        const minValue = parseInt(minRange.value);
        
        if (value < minValue) {
            value = minValue;
            maxRange.value = value;
        }
        
        maxInput.value = value;
        if (maxDisplay) maxDisplay.textContent = value.toLocaleString();
    });
    
    // Apply price range
    applyBtn?.addEventListener('click', async () => {
        const minValue = parseInt(minInput.value) || 0;
        const maxValue = parseInt(maxInput.value) || searchState.priceRange.max;
        
        // Validate the range
        if (minValue > maxValue) {
            API.showAlert('Minimum price cannot be greater than maximum price', 'warning');
            return;
        }
        
        if (minValue < 0 || maxValue < 0) {
            API.showAlert('Price cannot be negative', 'warning');
            return;
        }
        
        if (minValue > 999999 || maxValue > 999999) {
            API.showAlert('Maximum price is ₱999,999', 'warning');
            return;
        }
        
        searchState.filters.min_price = minValue;
        searchState.filters.max_price = maxValue;
        searchState.currentPage = 1;
        API.removeUrlParameter('page');
        
        await performSearch();
    });
}

function createFacetSection(title, items, facetType, limit = 10) {
    const section = document.createElement('div');
    section.className = 'facet-section';
    
    const header = document.createElement('h4');
    header.textContent = title;
    section.appendChild(header);
    
    const list = document.createElement('ul');
    list.className = 'facet-list';
    
    const sortedItems = Object.entries(items)
        .sort((a, b) => b[1] - a[1])
        .slice(0, limit);
    
    sortedItems.forEach(([key, count]) => {
        const item = document.createElement('li');
        item.className = 'facet-item';
        item.style.cursor = 'pointer';
        item.innerHTML = `<span>${key}</span><span class="facet-count">(${count})</span>`;
        item.addEventListener('click', () => handleFacetClick(facetType, key));
        list.appendChild(item);
    });
    
    section.appendChild(list);
    return section;
}

function handleFacetClick(facetType, value) {
    if (facetType === 'category') {
        document.getElementById('categoryFilter').value = value.toLowerCase();
        searchState.filters.category = value.toLowerCase();
    } else if (facetType === 'site') {
        document.getElementById('siteFilter').value = value.toLowerCase();
        searchState.filters.site = value.toLowerCase();
    } else if (facetType === 'rating') {
        const ratingValue = parseFloat(value);
        searchState.filters.min_rating = ratingValue;
    }
    
    searchState.currentPage = 1;
    API.removeUrlParameter('page');
    performSearch();
}

// ==========================================
// ACTIVE FILTERS
// ==========================================

function updateActiveFilters() {
    const section = document.getElementById('activeFiltersSection');
    const list = document.getElementById('activeFiltersList');
    
    if (!section || !list) return;
    
    const activeFilters = [];
    
    if (searchState.filters.category) {
        activeFilters.push({ 
            type: 'category', 
            label: 'Category', 
            value: searchState.filters.category 
        });
    }
    
    if (searchState.filters.site) {
        activeFilters.push({ 
            type: 'site', 
            label: 'Platform', 
            value: searchState.filters.site 
        });
    }
    
    if (searchState.filters.min_price || searchState.filters.max_price) {
        const minPrice = searchState.filters.min_price || 0;
        let maxPrice = searchState.filters.max_price;
        
        // Handle 10k+ display
        let displayMax = maxPrice;
        if (maxPrice >= 10000) {
            displayMax = '10k+';
        } else if (maxPrice === '∞') {
            displayMax = '∞';
        } else {
            displayMax = maxPrice?.toLocaleString() || '∞';
        }
        
        activeFilters.push({ 
            type: 'price', 
            label: 'Price', 
            value: `₱${minPrice.toLocaleString()} - ₱${displayMax}` 
        });
    }
    
    if (searchState.filters.min_rating) {
        activeFilters.push({ 
            type: 'rating', 
            label: 'Rating', 
            value: `${searchState.filters.min_rating}★+` 
        });
    }
    
    if (activeFilters.length === 0) {
        section.style.display = 'none';
        return;
    }
    
    section.style.display = 'block';
    list.innerHTML = activeFilters.map(filter => `
        <div class="active-filter-tag">
            <strong>${filter.label}:</strong> ${filter.value}
            <button class="remove-filter-btn" onclick="removeFilter('${filter.type}', '${filter.value}')" title="Remove this filter">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');
}

// ==========================================
// UI STATES
// ==========================================

function showLoading() {
    document.getElementById('loadingState').style.display = 'block';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('noResults').style.display = 'none';
    document.getElementById('initialState').style.display = 'none';
}

function hideLoading() {
    document.getElementById('loadingState').style.display = 'none';
}

function showNoResults() {
    document.getElementById('loadingState').style.display = 'none';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('initialState').style.display = 'none';
    document.getElementById('noResults').style.display = 'block';
    
    const noResultsText = document.getElementById('noResultsText');
    if (noResultsText) {
        if (searchState.query) {
            noResultsText.textContent = `No results found for "${searchState.query}"`;
        } else {
            noResultsText.textContent = 'No products found with the current filters';
        }
    }
}

function showInitialState() {
    document.getElementById('loadingState').style.display = 'none';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('noResults').style.display = 'none';
    document.getElementById('initialState').style.display = 'block';
}

// ==========================================
// GLOBAL EXPORTS
// ==========================================

window.initializeSearchPage = initializeSearchPage;
window.handleSearch = handleSearch;
window.handleFilterChange = handleFilterChange;
window.toggleAdvancedFilters = toggleAdvancedFilters;
window.applyAdvancedFilters = applyAdvancedFilters;
window.clearAdvancedFilters = clearAdvancedFilters;
window.clearAllFilters = clearAllFilters;
window.removeFilter = removeFilter;
window.goToPage = goToPage;
window.performSearch = performSearch;
window.toggleBookmark = toggleBookmark;

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSearchPage);
} else {
    initializeSearchPage();
}