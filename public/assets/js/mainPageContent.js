import * as load from '/public/assets/js/contentScript.js'

// ==========================================
// CONFIGURATION
// ==========================================

// Number of products to display in trending section
const PRODUCTS_TO_DISPLAY = 40;

const EVENTS_TO_DISPLAY = 9;

// Category Icons Config
const CATEGORY_CONFIG = {
    // Electronics & Tech
    'mobilephones&accessories': { icon: 'fa-mobile-alt', color: '#ee4d2d' },
    'computers&laptops': { icon: 'fa-laptop', color: '#0f146d' },
    'audio&headphones': { icon: 'fa-headphones', color: '#ff9900' },
    'cameras&photography': { icon: 'fa-camera', color: '#667eea' },
    'wearables&smartdevices': { icon: 'fa-smartwatch', color: '#20b2aa' },
    'gaming&consoles': { icon: 'fa-gamepad', color: '#9b59b6' },
    
    // Fashion & Apparel
    'women\'sclothing': { icon: 'fa-female', color: '#ff69b4' },
    'men\'sclothing': { icon: 'fa-male', color: '#3498db' },
    'footwear': { icon: 'fa-shoe-prints', color: '#8b4513' },
    'finejewelry': { icon: 'fa-gem', color: '#ffd700' },
    'luxurywatches': { icon: 'fa-clock', color: '#c0c0c0' },
    'designergoods': { icon: 'fa-crown', color: '#daa520' },
    
    // Beauty & Personal Care
    'skincare': { icon: 'fa-spa', color: '#ffb6c1' },
    'makeup': { icon: 'fa-palette', color: '#e91e63' },
    'haircare': { icon: 'fa-cut', color: '#8b4513' },
    'fragrances': { icon: 'fa-wind', color: '#7b68ee' },
    'personalhygiene': { icon: 'fa-soap', color: '#87ceeb' },
    
    // Home & Living
    'homedecor': { icon: 'fa-couch', color: '#deb887' },
    'kitchen&dining': { icon: 'fa-utensils', color: '#cd853f' },
    'lighting': { icon: 'fa-lightbulb', color: '#ffd700' },
    'livingroom': { icon: 'fa-tv', color: '#a0522d' },
    'bedroom': { icon: 'fa-bed', color: '#9370db' },
    'dining': { icon: 'fa-chair', color: '#8b7355' },
    
    // Appliances
    'kitchenappliances': { icon: 'fa-blender', color: '#dc143c' },
    'homeappliances': { icon: 'fa-fan', color: '#696969' },
    
    // Sports & Outdoor
    'fitnessequipment': { icon: 'fa-dumbbell', color: '#ff6347' },
    'outdoorgear': { icon: 'fa-hiking', color: '#228b22' },
    
    // Kids & Babies
    'toys': { icon: 'fa-puzzle-piece', color: '#ff4500' },
    'babyessentials': { icon: 'fa-baby', color: '#ffb6c1' },
    'kids': { icon: 'fa-child', color: '#32cd32' },
    
    // Additional Categories
    'womenapparel': { icon: 'fa-tshirt', color: '#ff1493' },
    'apparelaccessories': { icon: 'fa-scarf', color: '#ff69b4' },
    'beauty&health': { icon: 'fa-heartbeat', color: '#ff6b6b' },
    'men': { icon: 'fa-user', color: '#4169e1' },
    'jewelry&watches': { icon: 'fa-gem', color: '#daa520' },
    'sports&outdoor': { icon: 'fa-football-ball', color: '#228b22' },
    'automotive': { icon: 'fa-car', color: '#2f4f4f' },
    'baby': { icon: 'fa-baby-carriage', color: '#87ceeb' },
    'bags&luggage': { icon: 'fa-suitcase', color: '#8b4513' },
    'home&living': { icon: 'fa-home', color: '#ffa500' },
    'shoes': { icon: 'fa-shoe-prints', color: '#8b4513' },
    'underwear&sleepwear': { icon: 'fa-moon', color: '#9370db' },
    
    'default': { icon: 'fa-box', color: '#667eea' }
};

const EVENT_CONFIG = {
    'trending': { badge: 'TRENDING', icon: 'fa-fire', color: '#ff4444' },
    'new': { badge: 'NEW', icon: 'fa-star', color: '#ff9900' },
    'collab': { badge: 'COLLAB', icon: 'fa-handshake', color: '#667eea' },
    'limited': { badge: 'LIMITED', icon: 'fa-gem', color: '#daa520' },
    'holiday': { badge: 'HOLIDAY', icon: 'fa-gift', color: '#e91e63' },
    'ending': { badge: 'ENDING SOON', icon: 'fa-clock', color: '#ff6b6b' },
    'default': { badge: 'POPULAR', icon: 'fa-bolt', color: '#9b59b6' }
};

// ==========================================
// TEMPLATE STRINGS
// ==========================================

const categoryCard = `
    <div class="category-card category-home" data-slug="\${slug}" data-category-name="\${category_name_lower}">
        <div class="category-icon" style="background-color: \${iconColor}; color: white;">
            <i class="fas \${icon}"></i>
        </div>
        <h3>\${category_name}</h3>
    </div>
`;

const productCard = `
    <div class="product-card" data-slug="\${slug}" data-product-id="\${product_id}">
        <a href="/product?p=\${slug}" class="product-main-link">
            <div class="product-img">
                <img src="\${image_url}" alt="\${product_name}" loading="lazy"
                    onerror="this.src='/public/assets/images/default.png?height=240&width=240'">
                <span class="site-badge" style="background:\${badgeColor}; color:#fff;">
                    \${site_name}
                </span>
            </div>
            <div class="product-info">
                <h3 class="product-title">\${product_name}</h3>
                <p class="product-price">₱\${formattedPrice}</p>
                <div class="product-rating">
                    \${ratingStars}
                    <span class="rating-text">\${rating}</span>
                </div>
            </div>
        </a>
        <div class="product-actions">
            <a href="\${affiliate_link}" target="_blank" class="add-to-cart-btn">
                <i class="fas fa-external-link-alt"></i> View Deal
            </a>
            <button class="wishlist-btn" data-product-id="\${product_id}">
                <i class="far fa-heart"></i>
            </button>
        </div>
    </div>
`;

const eventCard = `
    <div class="trending-event-slide" data-event-id="\${event_id}">
        <div class="event-badge" style="background-color: \${badgeColor}">\${badgeText}</div>
        <div class="event-header">
            <h3 class="event-title">\${event_name}</h3>
            <div class="event-keywords">
                \${keywordTags}
            </div>
        </div>
        
        <div class="event-products">
            <div class="event-product">
                <div class="product-image-placeholder">
                    <i class="fas \${primaryIcon}"></i>
                </div>
                <div class="product-info">
                    <p class="product-name">\${primaryProduct}</p>
                    <p class="product-price">\${primaryPrice}</p>
                </div>
            </div>
            <div class="event-product">
                <div class="product-image-placeholder">
                    <i class="fas \${secondaryIcon}"></i>
                </div>
                <div class="product-info">
                    <p class="product-name">\${secondaryProduct}</p>
                    <p class="product-price">\${secondaryPrice}</p>
                </div>
            </div>
        </div>
        
        <div class="event-footer">
            <div class="event-stats">
                <span class="stat">
                    <i class="fas fa-hashtag"></i>
                    \${keywordCount} keywords
                </span>
                <span class="stat">
                    <i class="fas \${trendIcon}"></i>
                    \${trendStatus}
                </span>
            </div>
            <button class="event-action" onclick="searchEvent('\${primary_search_query}')">
                Shop Now <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>
`;

// ==========================================
// INITIALIZATION
// ==========================================

document.addEventListener('DOMContentLoaded', async () => {
    try {
        await loadPageContent(); // This loads and renders products
        setupCategoryClickHandlers();
        setupMainSearchBar();
        loadUserContext();
        setupBookmarkButtons();
        await initializeBookmarkStates();
        
        // Load and render events
        await loadAndRenderEvents();
        
        // Initialize more card span calculation
        setTimeout(calculateMoreCardSpan, 500);
    } catch (error) {
        console.error('Error loading main page content:', error);
    }
});

async function loadPageContent() {
    try {
        console.log('📦 Loading main page content...');
        
        // Load categories with custom icons
        const categories = await load.fetchCategories();
        renderCategoriesWithIcons(categories);
        
        // Load products for trending section
        const products = await load.fetchRecommendations();
        renderTrendingProducts(products);
        
        console.log('✅ Main page content loaded successfully');
    } catch (error) {
        console.error('Error loading page content:', error);
    }
}

// ==========================================
// CATEGORY CAROUSEL FUNCTIONALITY
// ==========================================

function initializeCategoryCarousel() {
    const container = document.getElementById('categories-container');
    const prevBtn = document.querySelector('.carousel-btn.prev');
    const nextBtn = document.querySelector('.carousel-btn.next');
    const indicators = document.querySelectorAll('.scroll-indicator');
    
    if (!container || !prevBtn || !nextBtn) {
        console.warn('❌ Carousel elements not found');
        return;
    }
    
    const scrollAmount = 300;
    let autoScrollInterval;
    
    // Update button states and indicators
    function updateCarouselState() {
        const maxScroll = container.scrollWidth - container.clientWidth;
        const currentScroll = container.scrollLeft;
        
        // Update buttons
        prevBtn.disabled = currentScroll <= 0;
        nextBtn.disabled = currentScroll >= maxScroll;
        
        // Update indicators
        if (indicators.length > 0 && maxScroll > 0) {
            const indicatorIndex = Math.round((currentScroll / maxScroll) * (indicators.length - 1));
            indicators.forEach((indicator, index) => {
                indicator.classList.toggle('active', index === indicatorIndex);
            });
        }
        
        // Hide scrollbar if no overflow
        if (maxScroll <= 0) {
            container.classList.add('no-scrollbar');
        } else {
            container.classList.remove('no-scrollbar');
        }
    }
    
    // Scroll functions
    function scrollLeft() {
        container.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
    }
    
    function scrollRight() {
        container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
    }
    
    // Scroll to specific position
    function scrollToPosition(position) {
        container.scrollTo({ left: position, behavior: 'smooth' });
    }
    
    // Event listeners
    prevBtn.addEventListener('click', scrollLeft);
    nextBtn.addEventListener('click', scrollRight);
    
    // Scroll indicators click
    if (indicators.length > 0) {
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                const maxScroll = container.scrollWidth - container.clientWidth;
                const targetScroll = (maxScroll / (indicators.length - 1)) * index;
                scrollToPosition(targetScroll);
            });
        });
    }
    
    // Update on scroll
    container.addEventListener('scroll', updateCarouselState);
    
    // Update on window resize
    window.addEventListener('resize', updateCarouselState);
    
    // Initial state
    setTimeout(updateCarouselState, 100);
    
    console.log('✅ Category carousel initialized');
}   

function renderCategoriesWithIcons(categories) {
    const container = document.getElementById('categories-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    categories.forEach(category => {
        const config = getCategoryConfig(category.category_name);
        const categoryNameLower = category.category_name.toLowerCase();
        
        let card = categoryCard;
        card = card.replace(/\$\{slug\}/g, category.slug || '');
        card = card.replace(/\$\{category_name\}/g, category.category_name || '');
        card = card.replace(/\$\{category_name_lower\}/g, categoryNameLower);
        card = card.replace(/\$\{icon\}/g, config.icon);
        card = card.replace(/\$\{iconColor\}/g, config.color);
        
        container.innerHTML += card;
    });
    
    // Initialize carousel after rendering
    setTimeout(initializeCategoryCarousel, 100);
    
    console.log('✅ Categories rendered with carousel');
}

function getCategoryConfig(categoryName) {
    const normalized = categoryName.toLowerCase().replace(/\s+/g, '').replace(/[^a-z0-9&']/g, '');
    return CATEGORY_CONFIG[normalized] || CATEGORY_CONFIG['default'];
}

// ==========================================
// CATEGORY CLICK HANDLERS
// ==========================================

function setupCategoryClickHandlers() {
    const categoryCards = document.querySelectorAll('.category-card');
    
    categoryCards.forEach(card => {
        card.style.cursor = 'pointer';
        
        // Main click - redirect to browse page
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking preview button
            if (e.target.closest('.category-preview-btn')) {
                return;
            }
            
            const categoryName = this.getAttribute('data-category-name');
            if (categoryName) {
                navigateToCategory(categoryName);
            }
        });
        
        // Optional: Add preview on hover (desktop only)
        if (window.innerWidth > 768) {
            card.addEventListener('mouseenter', function() {
                const categoryName = this.getAttribute('data-category-name');
                if (categoryName) {
                    // Small delay before showing preview
                    this.previewTimeout = setTimeout(() => {
                        showCategoryPreview(categoryName);
                    }, 500);
                }
            });
            
            card.addEventListener('mouseleave', function() {
                if (this.previewTimeout) {
                    clearTimeout(this.previewTimeout);
                }
            });
        }
    });
    
    console.log('✅ Category click handlers attached');
}

function navigateToCategory(categoryName) {
    // Build URL with ONLY category filter (no search query needed!)
    const url = new URL('/pages/search', window.location.origin);
    url.searchParams.set('category', categoryName);
    url.searchParams.set('sort_by', 'rating'); // Show highest rated products first
    
    // Redirect to search page with category pre-filtered
    window.location.href = url.toString();
    
    console.log(`🔄 Navigating to category: ${categoryName} (browse mode)`);
}

async function showCategoryPreview(categoryName) {
    const section = document.getElementById('browsePreviewSection');
    const title = document.getElementById('browsePreviewTitle');
    const loading = document.getElementById('browsePreviewLoading');
    const grid = document.getElementById('browsePreviewGrid');
    const viewAllBtn = document.getElementById('browsePreviewViewAll');
    
    if (!section) return;
    
    // Show section
    section.style.display = 'block';
    loading.style.display = 'block';
    grid.style.display = 'none';
    
    // Update title
    title.textContent = `Browse ${categoryName.charAt(0).toUpperCase() + categoryName.slice(1)}`;
    
    // Set view all link
    viewAllBtn.href = `/pages/search?category=${categoryName}&sort_by=rating`;
    
    try {
        // Fetch preview products (first 8 items)
        const results = await load.browseCategory(categoryName, {
            sort_by: 'rating',
            page: 1,
            page_size: 8,
            min_rating: 4.0 // Only show highly rated
        });
        
        loading.style.display = 'none';
        
        if (results.results && results.results.length > 0) {
            grid.style.display = 'grid';
            grid.innerHTML = '';
            
            results.results.forEach(result => {
                const product = result.product || result;
                const card = createProductCard(product);
                grid.innerHTML += card;
            });
            
            console.log(`✅ Preview loaded: ${results.results.length} products from ${categoryName}`);
        } else {
            grid.innerHTML = '<p class="no-preview">No products available in this category</p>';
            grid.style.display = 'block';
        }
        
    } catch (error) {
        console.error('❌ Failed to load category preview:', error);
        loading.style.display = 'none';
        grid.innerHTML = '<p class="no-preview">Failed to load preview</p>';
        grid.style.display = 'block';
    }
}

// ==========================================
// RENDER TRENDING PRODUCTS
// ==========================================

function renderTrendingProducts(apiResponse) {
    const container = document.getElementById('products-grid');
    if (!container) return;

    container.innerHTML = '';

    // Extract products array from API response
    const products = apiResponse.products || [];
    
    // Debug log to see what we're working with
    console.log(`📊 API returned ${products.length} products, displaying ${Math.min(products.length, PRODUCTS_TO_DISPLAY)}`);
    
    // Use configurable limit - EXACTLY the number specified
    const trendingProducts = products.slice(0, PRODUCTS_TO_DISPLAY);

    // Clear any existing content
    container.innerHTML = '';

    // Add exactly PRODUCTS_TO_DISPLAY number of product cards
    trendingProducts.forEach(product => {
        const card = createProductCard(product);
        container.innerHTML += card;
    });

    // Add "More Relevant Products" card (this is EXTRA, not counted in PRODUCTS_TO_DISPLAY)
    const moreCard = `
        <div class="product-card more-products-card" onclick="window.goToSearchPage()" id="moreProductsCard">
            <div class="more-products-content">
                <div class="more-products-icon">
                    <i class="fas fa-arrow-right"></i>
                </div>
                <h3>More Relevant Products</h3>
                <p>Explore more deals and products</p>
            </div>
        </div>
    `;
    container.innerHTML += moreCard;

    // Verify the count
    const productCards = document.querySelectorAll('.product-card:not(.more-products-card)');
    console.log(`✅ Rendered ${productCards.length} product cards + 1 more card`);

    // Setup bookmark button event listeners after products are rendered
    setTimeout(setupBookmarkButtons, 150);

    // Calculate grid span after DOM is fully updated
    setTimeout(calculateMoreCardSpan, 400);
}

function calculateMoreCardSpan() {
    const container = document.getElementById('products-grid');
    const moreCard = document.getElementById('moreProductsCard');

    if (!container || !moreCard) {
        console.warn('❌ Container or more card not found');
        return;
    }

    // Reset the span first
    moreCard.style.gridColumn = 'span 1';

    // Get all regular product cards (excluding the more card)
    const productCards = Array.from(container.children).filter(child => 
        child !== moreCard && 
        child.classList.contains('product-card') && 
        !child.classList.contains('more-products-card')
    );
    
    const itemsCount = productCards.length;
    
    if (itemsCount === 0) {
        moreCard.style.gridColumn = 'span 1';
        return;
    }

    // Get container width and calculate columns
    const containerWidth = container.clientWidth;
    const gap = 20; // Your CSS gap
    const minCardWidth = 200; // Your minmax(200px, 1fr)
    
    // Calculate how many columns fit
    const columnsCount = Math.floor((containerWidth + gap) / (minCardWidth + gap));
    
    if (columnsCount <= 1) {
        moreCard.style.gridColumn = 'span 1';
        return;
    }

    // Calculate remaining spaces in the last row
    const itemsInLastRow = itemsCount % columnsCount;
    const remainingSpaces = itemsInLastRow === 0 ? columnsCount : columnsCount - itemsInLastRow;
    
    // Apply span to fill remaining space
    moreCard.style.gridColumn = `span ${remainingSpaces}`;

    console.log(`📏 Grid calculation: ${itemsCount} items, ${columnsCount} columns, ${itemsInLastRow} in last row, spanning ${remainingSpaces}`);
}

// ==========================================
// CREATE PRODUCT CARD
// ==========================================

function createProductCard(product) {
    const badgeColor = getSiteBadgeColor(product.site_name || product.site);
    const formattedPrice = product.price ? parseFloat(product.price).toFixed(2) : 'N/A';
    const rating = parseFloat(product.product_ratings || product.rating || 0);
    const ratingStars = generateRatingStars(rating);
    
    let card = productCard;
    card = card.replace(/\$\{slug\}/g, product.slug || '');
    card = card.replace(/\$\{product_id\}/g, product.product_id || product.id || '');
    card = card.replace(/\$\{image_url\}/g, product.image_url || '/public/assets/images/default.png');
    card = card.replace(/\$\{product_name\}/g, product.product_name || product.name || 'Unknown Product');
    card = card.replace(/\$\{site_name\}/g, product.site_name || product.site || 'Unknown');
    card = card.replace(/\$\{badgeColor\}/g, badgeColor);
    card = card.replace(/\$\{formattedPrice\}/g, formattedPrice);
    card = card.replace(/\$\{ratingStars\}/g, ratingStars);
    card = card.replace(/\$\{rating\}/g, rating.toFixed(1));
    card = card.replace(/\$\{affiliate_link\}/g, product.affiliate_link || product.original_link || '#');
    
    return card;
}

// ==========================================
// BOOKMARK FUNCTIONALITY
// ==========================================

// Setup bookmark button event listeners
function setupBookmarkButtons() {
    const bookmarkButtons = document.querySelectorAll('.wishlist-btn');
    
    bookmarkButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            bookmarkProduct(productId, this);
        });
    });    
    console.log('✅ Bookmark button handlers attached');
}

// Initialize bookmark states from localStorage (fallback)
function initializeBookmarkStatesFromLocalStorage() {
    console.log('🔄 Initializing bookmark states from localStorage...');
    const bookmarks = getBookmarkedProducts();
    
    const bookmarkButtons = document.querySelectorAll('.wishlist-btn');
    bookmarkButtons.forEach(btn => {
        const productId = parseInt(btn.getAttribute('data-product-id'));
        if (bookmarks.includes(productId)) {
            // Set as bookmarked
            btn.querySelector('i').classList.remove('far');
            btn.querySelector('i').classList.add('fas');
            btn.classList.add('bookmarked');
        }
    });
    
    console.log('✅ Bookmark states initialized from localStorage:', bookmarks.length + ' products bookmarked');
}

// Initialize bookmark states from server
async function initializeBookmarkStates() {
    try {
        console.log('🔄 Initializing bookmark states...');
        
        const response = await fetch('/products/bookmarks');
        const data = await response.json();
        
        if (data.status === "success" && data.bookmarks) {
            // Update all bookmark buttons based on server data
            const bookmarkButtons = document.querySelectorAll('.wishlist-btn');
            bookmarkButtons.forEach(btn => {
                const productId = parseInt(btn.getAttribute('data-product-id'));
                if (data.bookmarks.includes(productId)) {
                    // Set as bookmarked
                    btn.querySelector('i').classList.remove('far');
                    btn.querySelector('i').classList.add('fas');
                    btn.classList.add('bookmarked');
                } else {
                    // Set as not bookmarked
                    btn.querySelector('i').classList.remove('fas');
                    btn.querySelector('i').classList.add('far');
                    btn.classList.remove('bookmarked');
                }
            });
            
            console.log('✅ Bookmark states initialized from server:', data.bookmarks.length + ' products bookmarked');
        } else {
            console.warn('❌ Failed to initialize bookmarks:', data.message);
            // Fallback to localStorage if server fails
            initializeBookmarkStatesFromLocalStorage();
        }
    } catch (err) {
        console.error('❌ Error initializing bookmark states:', err);
        // Fallback to localStorage if server fails
        initializeBookmarkStatesFromLocalStorage();
    }
}

// Get bookmarked products from localStorage
function getBookmarkedProducts() {
    try {
        const bookmarks = localStorage.getItem('userBookmarks');
        return bookmarks ? JSON.parse(bookmarks) : [];
    } catch (err) {
        console.error('Error reading bookmarks from localStorage:', err);
        return [];
    }
}

// Save bookmarked products to localStorage
function saveBookmarkedProducts(bookmarks) {
    try {
        localStorage.setItem('userBookmarks', JSON.stringify(bookmarks));
    } catch (err) {
        console.error('Error saving bookmarks to localStorage:', err);
    }
}

// Update bookmark in localStorage
function updateLocalBookmark(productId, isBookmarked) {
    const bookmarks = getBookmarkedProducts();
    
    if (isBookmarked) {
        // Add to bookmarks if not already there
        if (!bookmarks.includes(productId)) {
            bookmarks.push(productId);
            saveBookmarkedProducts(bookmarks);
        }
    } else {
        // Remove from bookmarks
        const index = bookmarks.indexOf(productId);
        if (index > -1) {
            bookmarks.splice(index, 1);
            saveBookmarkedProducts(bookmarks);
        }
    }
}

async function bookmarkProduct(productId, btnElement) {
    try {
        const isCurrentlyBookmarked = btnElement.classList.contains('bookmarked');
        const method = isCurrentlyBookmarked ? 'DELETE' : 'POST';
        const endpoint = isCurrentlyBookmarked ? '/products/delete/bookmark' : '/products/upload/bookmark';
        
        console.log(`📤 ${method} bookmark request for product ${productId}`);
        
        const response = await fetch(endpoint, {
            method: method,
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ product_id: parseInt(productId) })
        });

        const data = await response.json();
        console.log("Bookmark response:", data);

        if (data.status === "success")  {
            // Update localStorage as backup
            updateLocalBookmark(productId, !isCurrentlyBookmarked);
            
            // Toggle the visual state
            if (isCurrentlyBookmarked) {
                // Unbookmark - change back to outline heart
                btnElement.querySelector('i').classList.remove('fas');
                btnElement.querySelector('i').classList.add('far');
                btnElement.classList.remove('bookmarked');
                console.log(`💔 Product ${productId} unbookmarked.`);
            } else {
                // Bookmark - change to filled heart
                btnElement.querySelector('i').classList.remove('far');
                btnElement.querySelector('i').classList.add('fas');
                btnElement.classList.add('bookmarked');
                console.log(`❤️ Product ${productId} bookmarked.`);
            }
            
            // Optional: Show success message
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    text: isCurrentlyBookmarked ? 'Removed from bookmarks!' : 'Added to bookmarks!',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        } else {
            console.warn("Bookmark operation failed:", data.message);
            // Optional: Show error message
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    text: data.message || 'Bookmark operation failed',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        }
    } catch (err) {
        console.error("Error with bookmark operation:", err);
        // Optional: Show error message
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                text: 'Network error. Please try again.',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }
    }
}

// ==========================================
// EVENTS FUNCTIONALITY
// ==========================================

async function loadAndRenderEvents() {
    try {
        console.log('📅 Loading popular events...');
        const events = await load.fetchEvents();
        
        if (events && events.length > 0) {
            renderEvents(events.slice(0, EVENTS_TO_DISPLAY));
            initializeEventsCarousel();
        } else {
            console.warn('No events found or empty response');
            hideEventsLoading(); // Hide loading when no events
        }
    } catch (error) {
        console.error('Error loading events:', error);
        hideEventsLoading(); // Hide loading on error
    }
}

function hideEventsLoading() {
    const loadingElement = document.getElementById('eventsLoading');
    if (loadingElement) {
        loadingElement.style.display = 'none';
    }
}

function renderEvents(events) {
    const container = document.querySelector('.trending-events-carousel');
    if (!container) {
        console.error('❌ Events container not found');
        hideEventsLoading();
        return;
    }

    hideEventsLoading();
    
    container.innerHTML = '';
    
    events.forEach((event, index) => {
        const config = getEventConfig(event, index);
        const keywordTags = generateKeywordTags(event.keywords?.generic?.slice(0, 3) || []);
        const products = generateEventProducts(event);
        
        let card = eventCard;
        card = card.replace(/\$\{event_id\}/g, event.event_id || index);
        card = card.replace(/\$\{event_name\}/g, event.event_name || 'Popular Event');
        card = card.replace(/\$\{badgeColor\}/g, config.color);
        card = card.replace(/\$\{badgeText\}/g, config.badge);
        card = card.replace(/\$\{keywordTags\}/g, keywordTags);
        card = card.replace(/\$\{primaryIcon\}/g, products.primary.icon);
        card = card.replace(/\$\{primaryProduct\}/g, products.primary.name);
        card = card.replace(/\$\{primaryPrice\}/g, products.primary.price);
        card = card.replace(/\$\{secondaryIcon\}/g, products.secondary.icon);
        card = card.replace(/\$\{secondaryProduct\}/g, products.secondary.name);
        card = card.replace(/\$\{secondaryPrice\}/g, products.secondary.price);
        card = card.replace(/\$\{keywordCount\}/g, event.total_keywords || event.all_keywords?.length || 0);
        card = card.replace(/\$\{trendIcon\}/g, config.icon);
        card = card.replace(/\$\{trendStatus\}/g, config.badge);
        card = card.replace(/\$\{primary_search_query\}/g, event.primary_search_query || event.event_name);
        
        container.innerHTML += card;
    });
    
    console.log(`✅ Rendered ${events.length} event cards`);
}

function getEventConfig(event, index) {
    const eventName = event.event_name?.toLowerCase() || '';
    
    // Determine event type based on name or content
    if (eventName.includes('mama') || eventName.includes('award')) {
        return EVENT_CONFIG.trending;
    } else if (eventName.includes('thanksgiving') || eventName.includes('christmas')) {
        return EVENT_CONFIG.holiday;
    } else if (eventName.includes('collab') || eventName.includes('x ')) {
        return EVENT_CONFIG.collab;
    } else if (eventName.includes('limited') || eventName.includes('final')) {
        return EVENT_CONFIG.limited;
    } else if (eventName.includes('trailer') || eventName.includes('new')) {
        return EVENT_CONFIG.new;
    } else {
        // Use index-based fallback for variety
        const types = Object.values(EVENT_CONFIG);
        return types[index % types.length] || EVENT_CONFIG.default;
    }
}

function generateKeywordTags(keywords) {
    if (!keywords || keywords.length === 0) {
        return '<span class="keyword-tag">trending</span>';
    }
    
    return keywords.slice(0, 3).map(keyword => 
        `<span class="keyword-tag">${keyword}</span>`
    ).join('');
}

function generateEventProducts(event) {
    const keywords = event.keywords?.generic || event.all_keywords?.slice(0, 5) || [];
    
    // Extract product types from keywords
    const productTypes = extractProductTypes(keywords);
    
    return {
        primary: {
            name: productTypes.primary?.name || 'Popular Item',
            price: formatEventPrice(productTypes.primary?.price || 999),
            icon: productTypes.primary?.icon || 'fa-star'
        },
        secondary: {
            name: productTypes.secondary?.name || 'Related Product',
            price: formatEventPrice(productTypes.secondary?.price || 499),
            icon: productTypes.secondary?.icon || 'fa-images'
        }
    };
}

function extractProductTypes(keywords) {
    const productMap = {
        'merchandise': { name: 'Official Merch', price: 899, icon: 'fa-tshirt' },
        'ticket': { name: 'Event Ticket', price: 1299, icon: 'fa-ticket-alt' },
        'lightstick': { name: 'Official Lightstick', price: 1599, icon: 'fa-magic' },
        'photocard': { name: 'Photocard Set', price: 299, icon: 'fa-images' },
        'poster': { name: 'Limited Poster', price: 399, icon: 'fa-scroll' },
        'album': { name: 'Special Album', price: 799, icon: 'fa-compact-disc' },
        'gift': { name: 'Gift Box', price: 599, icon: 'fa-gift' },
        'food': { name: 'Special Meal', price: 699, icon: 'fa-utensils' },
        'decor': { name: 'Decoration Set', price: 499, icon: 'fa-home' },
        'fashion': { name: 'Fashion Item', price: 799, icon: 'fa-tshirt' }
    };
    
    const foundProducts = [];
    
    keywords.forEach(keyword => {
        for (const [type, product] of Object.entries(productMap)) {
            if (keyword.toLowerCase().includes(type) && !foundProducts.some(p => p.type === type)) {
                foundProducts.push({ type, ...product });
                break;
            }
        }
    });
    
    // Fill with defaults if not enough products found
    while (foundProducts.length < 2) {
        const defaultTypes = Object.values(productMap);
        const randomProduct = defaultTypes[foundProducts.length % defaultTypes.length];
        foundProducts.push({ type: 'default', ...randomProduct });
    }
    
    return {
        primary: foundProducts[0],
        secondary: foundProducts[1]
    };
}

function formatEventPrice(price) {
    return `₱${price.toLocaleString('en-PH')}`;
}

function initializeEventsCarousel() {
    const carousel = document.querySelector('.trending-events-carousel');
    const container = document.querySelector('.trending-events-carousel-container');
    
    if (!carousel || !container) return;
    
    const slides = carousel.querySelectorAll('.trending-event-slide');
    const totalSlides = slides.length;
    
    if (totalSlides === 0) return;
    
    // Clone first and last slides for seamless looping
    const firstClone = slides[0].cloneNode(true);
    const lastClone = slides[totalSlides - 1].cloneNode(true);
    
    carousel.appendChild(firstClone);
    carousel.insertBefore(lastClone, slides[0]);
    
    // Update slides reference after cloning
    const allSlides = carousel.querySelectorAll('.trending-event-slide');
    const totalSlidesWithClones = allSlides.length;
    
    let currentIndex = 1; // Start at first real slide (after cloned last slide)
    carousel.style.transform = `translateX(-${currentIndex * 100}%)`;
    
    function showSlide(index) {
        carousel.style.transition = 'transform 0.5s ease';
        carousel.style.transform = `translateX(-${index * 100}%)`;
        currentIndex = index;
    }
    
    function nextSlide() {
        if (currentIndex >= totalSlidesWithClones - 1) {
            // If at the last clone, jump to first real slide without animation
            carousel.style.transition = 'none';
            carousel.style.transform = `translateX(-100%)`;
            currentIndex = 1;
            // Force reflow
            void carousel.offsetWidth;
            // Then animate to next slide
            setTimeout(() => nextSlide(), 50);
        } else {
            showSlide(currentIndex + 1);
        }
    }
    
    function prevSlide() {
        if (currentIndex <= 0) {
            // If at the first clone, jump to last real slide without animation
            carousel.style.transition = 'none';
            carousel.style.transform = `translateX(-${totalSlides * 100}%)`;
            currentIndex = totalSlides;
            // Force reflow
            void carousel.offsetWidth;
            // Then animate to previous slide
            setTimeout(() => prevSlide(), 50);
        } else {
            showSlide(currentIndex - 1);
        }
    }
    
    // Handle transition end for seamless looping
    carousel.addEventListener('transitionend', () => {
        if (currentIndex === 0) {
            // Jump to last real slide
            carousel.style.transition = 'none';
            carousel.style.transform = `translateX(-${totalSlides * 100}%)`;
            currentIndex = totalSlides;
        } else if (currentIndex === totalSlidesWithClones - 1) {
            // Jump to first real slide
            carousel.style.transition = 'none';
            carousel.style.transform = `translateX(-100%)`;
            currentIndex = 1;
        }
    });
    
    // Auto-advance carousel
    let autoAdvance = setInterval(nextSlide, 5000);
    
    // Pause auto-advance on hover
    container.addEventListener('mouseenter', () => {
        clearInterval(autoAdvance);
    });
    
    container.addEventListener('mouseleave', () => {
        autoAdvance = setInterval(nextSlide, 5000);
    });
    
    // Add click handlers for manual navigation
    const prevBtn = container.querySelector('.events-carousel-btn.prev');
    const nextBtn = container.querySelector('.events-carousel-btn.next');
    
    if (prevBtn) {
        prevBtn.addEventListener('click', prevSlide);
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', nextSlide);
    }
    
    console.log('✅ Events carousel initialized with infinite loop');
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function getSiteBadgeColor(siteName) {
    const colors = {
        'shopee': '#ee4d2d',
        'lazada': '#0f146d',
        'amazon': '#ff9900',
        'default': '#667eea'
    };
    
    return colors[siteName?.toLowerCase()] || colors.default;
}

function generateRatingStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = (rating % 1) >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let html = '';
    for (let i = 0; i < fullStars; i++) html += '<i class="fas fa-star"></i>';
    if (hasHalfStar) html += '<i class="fas fa-star-half-alt"></i>';
    for (let i = 0; i < emptyStars; i++) html += '<i class="far fa-star"></i>';
    
    return html;
}

// ==========================================
// LOAD WEATHER
// ==========================================

function loadUserContext() {
    const city = document.getElementById('city');
    const region = document.getElementById('region');
    const weather = document.getElementById('weather');
    const temperature = document.getElementById('temperature');

    const raw = localStorage.getItem('userContext');
    if (!raw) {
        console.warn("No userContext found in localStorage");
        return;
    }

    const userContext = JSON.parse(raw);
    console.log(userContext);

    // Display city
    city.innerHTML = userContext.city || "";
    region.innerHTML = userContext.region || "";
    temperature.innerHTML = userContext.weather.average_temperature + "°C";
}

// ==========================================
// GLOBAL EXPORTS
// ==========================================

window.bookmarkProduct = bookmarkProduct;
window.navigateToCategory = navigateToCategory;
window.showCategoryPreview = showCategoryPreview;

window.goToSearchPage = function() {
    window.location.href = '/pages/search';
};

// ==========================================
// MAIN SEARCH BAR HANDLER
// ==========================================

function setupMainSearchBar() {
    const searchInput = document.getElementById('mainSearchInput');
    const searchButton = document.getElementById('mainSearchButton');
    
    if (!searchInput || !searchButton) return;
    
    // Handle search button click
    searchButton.addEventListener('click', handleMainSearch);
    
    // Handle enter key in search input
    searchInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            handleMainSearch();
        }
    });
    
    console.log('✅ Main search bar handlers attached');
}

function handleMainSearch() {
    const searchInput = document.getElementById('mainSearchInput');
    const query = searchInput.value.trim();
    
    if (!query) {
        // If no query, redirect to search page
        window.location.href = '/pages/search';
        return;
    }
    
    // Redirect to search page with query
    const url = new URL('/pages/search', window.location.origin);
    url.searchParams.set('q', query);
    url.searchParams.set('sort_by', 'relevance');
    window.location.href = url.toString();
    
    console.log(`🔍 Searching for: ${query}`);
}

// ==========================================
// RESIZE HANDLER FOR MORE CARD
// ==========================================

let resizeTimeout;
function handleResize() {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        calculateMoreCardSpan();
    }, 250);
}

// Add resize event listener
window.addEventListener('resize', handleResize);

// Also calculate on page load
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(calculateMoreCardSpan, 1000);
});

// Global event carousel control
window.nextEventSlide = function() {
    const carousel = document.querySelector('.trending-events-carousel');
    const slides = carousel.querySelectorAll('.trending-event-slide');
    const currentTransform = carousel.style.transform || 'translateX(0%)';
    const currentIndex = Math.abs(parseInt(currentTransform.match(/translateX\((-?\d+)%\)/)[1]) / 100) || 0;
    const nextIndex = (currentIndex + 1) % slides.length;
    carousel.style.transform = `translateX(-${nextIndex * 100}%)`;
};

window.prevEventSlide = function() {
    const carousel = document.querySelector('.trending-events-carousel');
    const slides = carousel.querySelectorAll('.trending-event-slide');
    const currentTransform = carousel.style.transform || 'translateX(0%)';
    const currentIndex = Math.abs(parseInt(currentTransform.match(/translateX\((-?\d+)%\)/)[1]) / 100) || 0;
    const prevIndex = (currentIndex - 1 + slides.length) % slides.length;
    carousel.style.transform = `translateX(-${prevIndex * 100}%)`;
};

window.searchEvent = function(searchQuery) {
    const url = new URL('/pages/search', window.location.origin);
    url.searchParams.set('q', searchQuery);
    url.searchParams.set('sort_by', 'relevance');
    window.location.href = url.toString();
    
    console.log(`🔍 Searching event: ${searchQuery}`);
};

// ==========================================
// GLOBAL CAROUSEL CONTROLS (Backward Compatibility)
// ==========================================

// These functions provide backward compatibility for any onclick handlers
window.moveEventSlide = function(direction) {
    const carousel = document.querySelector('.trending-events-carousel');
    if (!carousel) return;
    
    const slides = carousel.querySelectorAll('.trending-event-slide');
    const totalSlides = slides.length;
    
    if (totalSlides === 0) return;
    
    const currentTransform = carousel.style.transform || 'translateX(0%)';
    const currentTranslate = parseInt(currentTransform.match(/translateX\((-?\d+)%\)/)[1]) || 0;
    const currentIndex = Math.abs(currentTranslate / 100);
    
    let newIndex = currentIndex + direction;
    
    // Handle infinite looping
    if (newIndex < 0) newIndex = totalSlides - 1;
    if (newIndex >= totalSlides) newIndex = 0;
    
    carousel.style.transform = `translateX(-${newIndex * 100}%)`;
};

// Alternative global controls
window.nextEventSlide = function() {
    window.moveEventSlide(1);
};

window.prevEventSlide = function() {
    window.moveEventSlide(-1);
};