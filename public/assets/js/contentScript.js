// ==========================================
// CENTRAL CONTENT SCRIPT
// All API calls and reusable functions
// ==========================================

// ==========================================
// API - PRODUCTS
// ==========================================

export async function fetchProducts() {
    try {
        const response = await fetch('/products');
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Products loaded:', data.length);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching products:", error);
        return [];
    }
}

export async function fetchRecommendations() {
    try {
        const response = await fetch('/proxy/recommendations');
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Products loaded:', data.length);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching products:", error);
        return [];
    }
}

export async function fetchProductBySlug(slug) {
    try {
        const response = await fetch(`/products/slug?slug=${slug}`);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Product loaded:', data.product_name);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching product:", error);
        return null;
    }
}

export async function fetchProductById(id) {
    try {
        const response = await fetch(`/products/id?id=${id}`);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Product loaded:', data.product_name);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching product:", error);
        return null;
    }
}

// ==========================================
// API - CATEGORIES
// ==========================================

export async function fetchCategories() {
    try {
        const response = await fetch('/categories');
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Categories loaded:', data.categories.length);
        return data.categories;
        
    } catch (error) {
        console.error("❌ Error fetching categories:", error);
        return [];
    }
}

export async function fetchProductsByCategory(categoryId) {
    try {
        const response = await fetch(`/products/category?id=${categoryId}`);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Products by category loaded:', data.length);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching products by category:", error);
        return [];
    }
}

// ==========================================
// API - SITES
// ==========================================

export async function fetchSites() {
    try {
        const response = await fetch('/sites');
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Sites loaded:', data.sites.length);
        return data.sites;
        
    } catch (error) {
        console.error("❌ Error fetching sites:", error);
        return [];
    }
}

export async function fetchProductsBySite(siteId) {
    try {
        const response = await fetch(`/products/site?id=${siteId}`);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Products by site loaded:', data.length);
        return data;
        
    } catch (error) {
        console.error("❌ Error fetching products by site:", error);
        return [];
    }
}

// ==========================================
// API - SEARCH
// ==========================================

export async function searchProducts(params = {}) {
    try {
        const queryParams = new URLSearchParams(params);
        const response = await fetch(`/proxy/search?${queryParams}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        console.log('✅ Search results:', data.pagination?.total_results || data.results?.length);
        return data;
        
    } catch (error) {
        console.error('❌ Search failed:', error);
        throw error;
    }
}

export async function fetchSuggestions(query, limit = 5) {
    try {
        const response = await fetch(`/python/search/suggest?q=${encodeURIComponent(query)}&limit=${limit}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        console.log('✅ Suggestions loaded:', data.suggestions?.length);
        return data.suggestions || [];
        
    } catch (error) {
        console.error('❌ Failed to fetch suggestions:', error);
        return [];
    }
}

// ==========================================
// API - EVENTS
// ==========================================

export async function fetchEvents() {
    try {
        const response = await fetch('/proxy/events');
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        
        const data = await response.json();
        console.log('✅ Events loaded:', data.events?.length);
        return data.events || [];
        
    } catch (error) {
        console.error("❌ Error fetching events:", error);
        return [];
    }
}

// ==========================================
// RENDERING - GENERIC
// ==========================================

export function renderItems(items, template, containerId) {
    const container = document.getElementById(containerId);
    if (!container) {
        console.error(`❌ Container '${containerId}' not found`);
        return;
    }
    
    container.innerHTML = '';
    
    items.forEach(item => {
        let card = template;
        for (const key in item) {
            card = card.replace(new RegExp(`\\$\\{${key}\\}`, 'g'), item[key]);
        }
        container.innerHTML += card;
    });
    
    console.log(`✅ Rendered ${items.length} items to '${containerId}'`);
}

export function renderCategories(categories, template, containerId) {
    renderItems(categories, template, containerId);
}

export function renderSites(sites, template, containerId) {
    renderItems(sites, template, containerId);
}

export function renderProducts(products, template, containerId) {
    renderItems(products, template, containerId);
}

// ==========================================
// UTILITIES - PRODUCT HELPERS
// ==========================================

export function getSiteBadgeColor(siteName) {
    const colors = {
        'shopee': '#ee4d2d',
        'lazada': '#0f146d',
        'amazon': '#ff9900',
        'alibaba': '#ff6a00',
        'ebay': '#e53238',
        'default': '#667eea'
    };
    
    return colors[siteName?.toLowerCase()] || colors.default;
}

export function generateRatingStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = (rating % 1) >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let html = '';
    for (let i = 0; i < fullStars; i++) html += '<i class="fas fa-star"></i>';
    if (hasHalfStar) html += '<i class="fas fa-star-half-alt"></i>';
    for (let i = 0; i < emptyStars; i++) html += '<i class="far fa-star"></i>';
    
    return html;
}

export function formatPrice(price) {
    return price ? parseFloat(price).toFixed(2) : 'N/A';
}

export function formatPricePHP(price) {
    return price ? `₱${parseFloat(price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}` : '₱N/A';
}

// ==========================================
// UTILITIES - UI HELPERS
// ==========================================

export function showAlert(message, type = 'info') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            text: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    } else {
        alert(message);
    }
}

export function showError(message, title = 'Error') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: title,
            text: message || 'An error occurred. Please try again.',
            confirmButtonText: 'OK'
        });
    } else {
        alert(message);
    }
}

export function showSuccess(message, title = 'Success') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            confirmButtonText: 'OK',
            timer: 2000
        });
    } else {
        alert(message);
    }
}

export function showLoading(message = 'Loading...') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: message,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }
}

export function hideLoading() {
    if (typeof Swal !== 'undefined') {
        Swal.close();
    }
}

// ==========================================
// UTILITIES - URL HELPERS
// ==========================================

export function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

export function updateUrlParameter(name, value) {
    const url = new URL(window.location);
    url.searchParams.set(name, value);
    window.history.pushState({}, '', url);
}

export function removeUrlParameter(name) {
    const url = new URL(window.location);
    url.searchParams.delete(name);
    window.history.pushState({}, '', url);
}

// ==========================================
// UTILITIES - VALIDATION
// ==========================================

export function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

export function isValidPrice(price) {
    return !isNaN(price) && parseFloat(price) >= 0;
}

export function sanitizeInput(input) {
    const div = document.createElement('div');
    div.textContent = input;
    return div.innerHTML;
}

// ==========================================
// CONSOLE LOGGING
// ==========================================

console.log('📦 ContentScript loaded and ready');