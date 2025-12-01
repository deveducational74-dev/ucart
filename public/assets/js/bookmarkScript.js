// ==========================================
// BOOKMARKS MODAL SYSTEM - FIXED VERSION
// ==========================================

class BookmarksModal {
    constructor() {
        this.modal = null;
        this.bookmarks = [];
        this.isOpen = false;
        this.userId = null;
        this.init();
    }

    // Initialize the modal system
    init() {
        this.userId = window.userId || null;
        this.createModalHTML();
        this.setupEventListeners();
        
        // Only load bookmarks if user is logged in
        if (this.isUserLoggedIn()) {
            this.loadBookmarks();
        }
        
        console.log('✅ Bookmarks modal system initialized', { userId: this.userId });
    }

    // Check if user is logged in
    isUserLoggedIn() {
        return this.userId !== null && this.userId !== 'null' && this.userId !== undefined;
    }

    // Create modal HTML structure
    createModalHTML() {
        const modalHTML = `
            <div class="bookmarks-modal-overlay" id="bookmarksModalOverlay" style="display: none;">
                <div class="bookmarks-modal" id="bookmarksModal">
                    <div class="bookmarks-modal-header">
                        <h2 class="bookmarks-modal-title">
                            <i class="fas fa-bookmark"></i>
                            My Bookmarks
                        </h2>
                        <button class="bookmarks-modal-close" id="bookmarksModalClose">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div class="bookmarks-modal-content">
                        <!-- Login Required State -->
                        <div class="bookmarks-login-required" id="bookmarksLoginRequired" style="display: none;">
                            <i class="fas fa-user-lock"></i>
                            <h3>Login Required</h3>
                            <p>Please log in to view your bookmarks</p>
                            <button class="login-redirect-btn" id="loginRedirectBtn">
                                Go to Login
                            </button>
                        </div>
                        
                        <div class="bookmarks-loading" id="bookmarksLoading" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading bookmarks...
                        </div>
                        
                        <div class="bookmarks-empty" id="bookmarksEmpty" style="display: none;">
                            <i class="far fa-bookmark"></i>
                            <h3>No bookmarks yet</h3>
                            <p>Start saving your favorite products by clicking the heart icon!</p>
                        </div>
                        
                        <div class="bookmarks-grid" id="bookmarksGrid" style="display: none;">
                            <!-- Bookmarked products will be rendered here -->
                        </div>
                    </div>
                    
                    <div class="bookmarks-modal-footer" id="bookmarksModalFooter" style="display: none;">
                        <div class="bookmarks-count" id="bookmarksCount">
                            0 items bookmarked
                        </div>
                        <button class="bookmarks-clear-btn" id="bookmarksClearBtn">
                            Clear All
                        </button>
                    </div>
                </div>
            </div>
        `;

        // Add modal to body if not already present
        if (!document.getElementById('bookmarksModalOverlay')) {
            document.body.insertAdjacentHTML('beforeend', modalHTML);
            this.modal = document.getElementById('bookmarksModalOverlay');
        } else {
            this.modal = document.getElementById('bookmarksModalOverlay');
        }

        // Add CSS styles if not already present
        this.injectStyles();
    }

    // Inject CSS styles for the modal
    injectStyles() {
        if (document.getElementById('bookmarksModalStyles')) return;

        const styles = `
            <style id="bookmarksModalStyles">
                .bookmarks-modal-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.7);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    z-index: 10000;
                    backdrop-filter: blur(5px);
                }

                .bookmarks-modal {
                    background: white;
                    border-radius: 12px;
                    width: 90%;
                    max-width: 800px;
                    max-height: 80vh;
                    display: flex;
                    flex-direction: column;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                    animation: modalSlideIn 0.3s ease-out;
                }

                @keyframes modalSlideIn {
                    from {
                        opacity: 0;
                        transform: translateY(-50px) scale(0.9);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0) scale(1);
                    }
                }

                .bookmarks-modal-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 20px 24px;
                    border-bottom: 1px solid #e5e5e5;
                    background: #fafafa;
                    border-radius: 12px 12px 0 0;
                }

                .bookmarks-modal-title {
                    margin: 0;
                    font-size: 1.5rem;
                    font-weight: 600;
                    color: #333;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }

                .bookmarks-modal-title i {
                    color: #e74c3c;
                }

                .bookmarks-modal-close {
                    background: none;
                    border: none;
                    font-size: 1.25rem;
                    cursor: pointer;
                    padding: 8px;
                    border-radius: 50%;
                    transition: background-color 0.2s;
                    color: #666;
                }

                .bookmarks-modal-close:hover {
                    background: #f0f0f0;
                    color: #333;
                }

                .bookmarks-modal-content {
                    flex: 1;
                    overflow-y: auto;
                    padding: 0;
                }

                .bookmarks-login-required,
                .bookmarks-loading, 
                .bookmarks-empty {
                    padding: 60px 20px;
                    text-align: center;
                    color: #666;
                }

                .bookmarks-login-required i {
                    font-size: 3rem;
                    margin-bottom: 15px;
                    color: #bdc3c7;
                }

                .bookmarks-login-required h3 {
                    margin: 0 0 10px 0;
                    color: #7f8c8d;
                }

                .bookmarks-login-required p {
                    margin: 0 0 20px 0;
                    color: #95a5a6;
                }

                .login-redirect-btn {
                    background: #3498db;
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 0.9rem;
                    transition: background-color 0.2s;
                }

                .login-redirect-btn:hover {
                    background: #2980b9;
                }

                .bookmarks-loading i {
                    font-size: 2rem;
                    margin-bottom: 15px;
                    color: #3498db;
                }

                .bookmarks-empty i {
                    font-size: 3rem;
                    margin-bottom: 15px;
                    color: #bdc3c7;
                }

                .bookmarks-empty h3 {
                    margin: 0 0 10px 0;
                    color: #7f8c8d;
                }

                .bookmarks-empty p {
                    margin: 0;
                    color: #95a5a6;
                }

                .bookmarks-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                    gap: 16px;
                    padding: 20px;
                }

                .bookmark-card {
                    background: white;
                    border: 1px solid #e5e5e5;
                    border-radius: 8px;
                    overflow: hidden;
                    transition: all 0.3s ease;
                    cursor: pointer;
                }

                .bookmark-card:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
                    border-color: #3498db;
                }

                .bookmark-card-image {
                    width: 100%;
                    height: 160px;
                    object-fit: cover;
                    background: #f8f9fa;
                }

                .bookmark-card-content {
                    padding: 16px;
                }

                .bookmark-card-title {
                    font-size: 0.9rem;
                    font-weight: 600;
                    margin: 0 0 8px 0;
                    color: #333;
                    line-height: 1.3;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                }

                .bookmark-card-price {
                    font-size: 1.1rem;
                    font-weight: 700;
                    color: #e74c3c;
                    margin: 0 0 8px 0;
                }

                .bookmark-card-rating {
                    display: flex;
                    align-items: center;
                    gap: 5px;
                    margin-bottom: 12px;
                }

                .bookmark-card-rating i {
                    color: #f39c12;
                    font-size: 0.8rem;
                }

                .bookmark-card-actions {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }

                .bookmark-view-btn {
                    background: #3498db;
                    color: white;
                    border: none;
                    padding: 6px 12px;
                    border-radius: 4px;
                    font-size: 0.8rem;
                    cursor: pointer;
                    transition: background-color 0.2s;
                }

                .bookmark-view-btn:hover {
                    background: #2980b9;
                }

                .bookmark-remove-btn {
                    background: none;
                    border: none;
                    color: #e74c3c;
                    cursor: pointer;
                    padding: 6px;
                    border-radius: 4px;
                    transition: background-color 0.2s;
                }

                .bookmark-remove-btn:hover {
                    background: #ffeaea;
                }

                .bookmarks-modal-footer {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 16px 24px;
                    border-top: 1px solid #e5e5e5;
                    background: #fafafa;
                    border-radius: 0 0 12px 12px;
                }

                .bookmarks-count {
                    font-size: 0.9rem;
                    color: #666;
                    font-weight: 500;
                }

                .bookmarks-clear-btn {
                    background: #e74c3c;
                    color: white;
                    border: none;
                    padding: 8px 16px;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 0.9rem;
                    transition: background-color 0.2s;
                }

                .bookmarks-clear-btn:hover {
                    background: #c0392b;
                }

                .bookmarks-clear-btn:disabled {
                    background: #bdc3c7;
                    cursor: not-allowed;
                }

                /* Dark mode support */
                .dark-mode .bookmarks-modal {
                    background: #2d3748;
                    color: #e2e8f0;
                }

                .dark-mode .bookmarks-modal-header,
                .dark-mode .bookmarks-modal-footer {
                    background: #4a5568;
                    border-color: #4a5568;
                }

                .dark-mode .bookmarks-modal-title {
                    color: #e2e8f0;
                }

                .dark-mode .bookmarks-modal-close {
                    color: #cbd5e0;
                }

                .dark-mode .bookmarks-modal-close:hover {
                    background: #4a5568;
                    color: #e2e8f0;
                }

                .dark-mode .bookmark-card {
                    background: #4a5568;
                    border-color: #4a5568;
                    color: #e2e8f0;
                }

                .dark-mode .bookmark-card-title {
                    color: #e2e8f0;
                }

                .dark-mode .bookmarks-empty,
                .dark-mode .bookmarks-login-required {
                    color: #a0aec0;
                }

                .dark-mode .bookmarks-count {
                    color: #cbd5e0;
                }

                /* Responsive design */
                @media (max-width: 768px) {
                    .bookmarks-modal {
                        width: 95%;
                        max-height: 90vh;
                    }

                    .bookmarks-grid {
                        grid-template-columns: 1fr;
                        gap: 12px;
                        padding: 16px;
                    }

                    .bookmarks-modal-header {
                        padding: 16px 20px;
                    }

                    .bookmarks-modal-footer {
                        padding: 12px 20px;
                    }
                }

                @media (max-width: 480px) {
                    .bookmarks-modal-title {
                        font-size: 1.25rem;
                    }

                    .bookmarks-grid {
                        padding: 12px;
                    }
                }

                /* Enhanced bookmark card styles */
                .bookmark-card-image-container {
                    position: relative;
                    width: 100%;
                    height: 160px;
                    overflow: hidden;
                }

                .bookmark-site-badge {
                    position: absolute;
                    top: 8px;
                    left: 8px;
                    background: #3498db;
                    color: white;
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 0.7rem;
                    font-weight: 600;
                    text-transform: uppercase;
                }

                .bookmark-card-site {
                    font-size: 0.8rem;
                    color: #666;
                    margin: 4px 0 8px 0;
                    font-weight: 500;
                }

                .bookmark-card-actions {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 8px;
                }

                .bookmark-view-deal-btn {
                    background: #27ae60;
                    color: white;
                    border: none;
                    padding: 6px 10px;
                    border-radius: 4px;
                    font-size: 0.75rem;
                    cursor: pointer;
                    text-decoration: none;
                    text-align: center;
                    flex: 1;
                    transition: background-color 0.2s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 4px;
                }

                .bookmark-view-deal-btn:hover {
                    background: #219653;
                    color: white;
                    text-decoration: none;
                }

                .bookmark-view-btn {
                    background: #3498db;
                    color: white;
                    border: none;
                    padding: 6px 10px;
                    border-radius: 4px;
                    font-size: 0.75rem;
                    cursor: pointer;
                    transition: background-color 0.2s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 4px;
                    flex: 1;
                }

                .bookmark-view-btn:hover {
                    background: #2980b9;
                }

                .bookmark-remove-btn {
                    background: none;
                    border: none;
                    color: #e74c3c;
                    cursor: pointer;
                    padding: 6px;
                    border-radius: 4px;
                    transition: background-color 0.2s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                .bookmark-remove-btn:hover {
                    background: #ffeaea;
                }

                /* Dark mode adjustments */
                .dark-mode .bookmark-card-site {
                    color: #cbd5e0;
                }

                .dark-mode .bookmark-site-badge {
                    background: #4a5568;
                }

                .dark-mode .bookmark-view-deal-btn {
                    background: #38a169;
                }

                .dark-mode .bookmark-view-deal-btn:hover {
                    background: #2f855a;
                }

                .dark-mode .bookmark-view-btn {
                    background: #4a5568;
                }

                .dark-mode .bookmark-view-btn:hover {
                    background: #718096;
                }

                .dark-mode .bookmark-remove-btn:hover {
                    background: #4a2525;
                }
            </style>
        `;

        document.head.insertAdjacentHTML('beforeend', styles);
    }

    // Setup event listeners
    setupEventListeners() {
        // Close modal on overlay click
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.close();
            }
        });

        // Close modal on close button click
        const closeBtn = document.getElementById('bookmarksModalClose');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                this.close();
            });
        }

        // Close modal on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });

        // Clear all bookmarks
        const clearBtn = document.getElementById('bookmarksClearBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                this.clearAllBookmarks();
            });
        }

        // Login redirect button
        const loginBtn = document.getElementById('loginRedirectBtn');
        if (loginBtn) {
            loginBtn.addEventListener('click', () => {
                this.redirectToLogin();
            });
        }
    }

    // Open the modal
    async open() {
        // Update userId in case it changed
        this.userId = window.userId || null;
        
        if (!this.isUserLoggedIn()) {
            this.showLoginRequired();
            this.modal.style.display = 'flex';
            this.isOpen = true;
            document.body.style.overflow = 'hidden';
            return;
        }

        this.modal.style.display = 'flex';
        this.isOpen = true;
        document.body.style.overflow = 'hidden';
        
        // Reload bookmarks when opening
        await this.loadBookmarks();
        
        console.log('📖 Bookmarks modal opened for user:', this.userId);
    }

    // Show login required state
    showLoginRequired() {
        const loginRequiredEl = document.getElementById('bookmarksLoginRequired');
        const loadingEl = document.getElementById('bookmarksLoading');
        const emptyEl = document.getElementById('bookmarksEmpty');
        const gridEl = document.getElementById('bookmarksGrid');
        const footerEl = document.getElementById('bookmarksModalFooter');

        loginRequiredEl.style.display = 'block';
        loadingEl.style.display = 'none';
        emptyEl.style.display = 'none';
        gridEl.style.display = 'none';
        footerEl.style.display = 'none';
    }

    // Redirect to login page
    redirectToLogin() {
        // You can modify this to match your login page URL
        window.location.href = '/login.php';
    }

    // Close the modal
    close() {
        this.modal.style.display = 'none';
        this.isOpen = false;
        document.body.style.overflow = '';
        
        console.log('📕 Bookmarks modal closed');
    }

    // Load bookmarks from server
    async loadBookmarks() {
        if (!this.isUserLoggedIn()) {
            this.showLoginRequired();
            return;
        }

        const loadingEl = document.getElementById('bookmarksLoading');
        const emptyEl = document.getElementById('bookmarksEmpty');
        const gridEl = document.getElementById('bookmarksGrid');
        const countEl = document.getElementById('bookmarksCount');
        const clearBtn = document.getElementById('bookmarksClearBtn');
        const footerEl = document.getElementById('bookmarksModalFooter');
        const loginRequiredEl = document.getElementById('bookmarksLoginRequired');

        // Show loading state
        loginRequiredEl.style.display = 'none';
        loadingEl.style.display = 'block';
        emptyEl.style.display = 'none';
        gridEl.style.display = 'none';
        footerEl.style.display = 'flex';

        try {
            // Use the correct endpoint from your routes
            const response = await fetch('/products/bookmarks', {
                credentials: 'same-origin' // Include session cookies
            });
            
            if (response.status === 401) {
                throw new Error('User not authenticated');
            }

            const data = await response.json();

            if (data.status === "success") {
                this.bookmarks = data.bookmarks || [];
                this.renderBookmarks();
                
                // Update count
                countEl.textContent = `${this.bookmarks.length} item${this.bookmarks.length !== 1 ? 's' : ''} bookmarked`;
                clearBtn.disabled = this.bookmarks.length === 0;
                
                console.log('✅ Bookmarks loaded:', this.bookmarks.length);
            } else {
                throw new Error(data.message || 'Failed to load bookmarks');
            }
        } catch (error) {
            console.error('❌ Error loading bookmarks:', error);
            
            if (error.message.includes('authenticated')) {
                this.showLoginRequired();
            } else {
                this.showError('Failed to load bookmarks');
                // Fallback to localStorage
                this.loadBookmarksFromLocalStorage();
            }
        }
    }

    // Fallback: Load bookmarks from localStorage
    loadBookmarksFromLocalStorage() {
        try {
            const localBookmarks = localStorage.getItem('userBookmarks');
            this.bookmarks = localBookmarks ? JSON.parse(localBookmarks) : [];
            this.renderBookmarks();
            
            const countEl = document.getElementById('bookmarksCount');
            const clearBtn = document.getElementById('bookmarksClearBtn');
            
            countEl.textContent = `${this.bookmarks.length} item${this.bookmarks.length !== 1 ? 's' : ''} bookmarked`;
            clearBtn.disabled = this.bookmarks.length === 0;
            
            console.log('✅ Bookmarks loaded from localStorage:', this.bookmarks.length);
        } catch (error) {
            console.error('❌ Error loading bookmarks from localStorage:', error);
            this.showEmptyState();
        }
    }

    // Render bookmarks in the grid
    async renderBookmarks() {
        const loadingEl = document.getElementById('bookmarksLoading');
        const emptyEl = document.getElementById('bookmarksEmpty');
        const gridEl = document.getElementById('bookmarksGrid');

        if (this.bookmarks.length === 0) {
            loadingEl.style.display = 'none';
            emptyEl.style.display = 'block';
            gridEl.style.display = 'none';
            return;
        }

        // Fetch product details for each bookmark
        try {
            const productDetails = await this.fetchBookmarkProducts(this.bookmarks);
            this.renderBookmarkCards(productDetails);
            console.log("Fetched bookmark products:", productDetails);
            
            loadingEl.style.display = 'none';
            emptyEl.style.display = 'none';
            gridEl.style.display = 'grid';
        } catch (error) {
            console.error('❌ Error rendering bookmarks:', error);
            this.showError('Failed to load bookmark details');
        }
    }

    // Fetch product details for bookmarked product IDs
    async fetchBookmarkProducts(productIds) {
        if (!productIds.length) return [];

        try {
            const productPromises = productIds.map(productId => 
                fetch(`/products/id?id=${productId}`, {
                    credentials: 'same-origin'
                })
                .then(response => {
                    if (!response.ok) throw new Error('Product not found');
                    return response.json();
                })
                .then(data => data.product || data)
                .catch(error => {
                    console.error(`Error fetching product ${productId}:`, error);
                    return null;
                })
            );

            const products = await Promise.all(productPromises);
            return products.filter(product => product !== null);
            
        } catch (error) {
            console.error('❌ Error fetching bookmark products:', error);
            return [];
        }
    }

    // Render individual bookmark cards
    renderBookmarkCards(products) {
        const gridEl = document.getElementById('bookmarksGrid');
        
        gridEl.innerHTML = products.map(product => this.createBookmarkCard(product)).join('');
        
        // Add event listeners to the new cards
        this.setupBookmarkCardListeners();
    }

    // Create HTML for a single bookmark card - UPDATED TO MATCH SEARCH SCRIPT
    createBookmarkCard(product) {
        // Use the exact same logic as your search script's product card
        const image_url = product.image_url 
            ? product.image_url 
            : '/images/default.png?height=240&width=240';

        const name = product.name || product.product_name || "Unknown Product";
        const slug = product.slug || "";
        const product_id = product.product_id || product.id;

        // Get price from variants or product (same logic as search script)
        const baseVariant = product.variants && product.variants.find(v => v.is_base) || 
                           (product.variants && product.variants[0]);
        const price = baseVariant ? baseVariant.variant_price : product.price || 0;
        const formattedPrice = parseFloat(price).toFixed(2);

        const rating = parseFloat(product.rating || product.product_ratings || 0);
        const ratingStars = this.generateRatingStars(rating);

        // Get site name - match your search script's logic
        const site_name = product.site_name || product.site || "";
        const badgeColor = this.getSiteBadgeColor(site_name);
        const affiliate_link = product.affiliate_link || product.original_link || "#";

        return `
            <div class="bookmark-card" data-product-id="${product_id}">
                <div class="bookmark-card-image-container">
                    <img src="${image_url}" 
                         alt="${name}" 
                         class="bookmark-card-image"
                         loading="lazy"
                         onerror="this.src='/images/default.png?height=240&width=240'">

                    ${site_name ? `<span class="bookmark-site-badge" style="background:${badgeColor}; color:#fff;">${site_name}</span>` : ""}
                </div>

                <div class="bookmark-card-content">
                    <h3 class="bookmark-card-title">${this.escapeHtml(name)}</h3>
                    <p class="bookmark-card-price">₱${formattedPrice}</p>

                    <div class="bookmark-card-rating">
                        ${ratingStars}
                        <span>${rating.toFixed(1)}</span>
                    </div>

                    ${site_name ? `<p class="bookmark-card-site">${site_name}</p>` : ""}

                    <div class="bookmark-card-actions">
                        <a href="${affiliate_link}" 
                           target="_blank" 
                           class="bookmark-view-deal-btn">
                            <i class="fas fa-external-link-alt"></i> View Deal
                        </a>

                        <button class="bookmark-view-btn" data-slug="${slug}">
                            <i class="fas fa-info-circle"></i> Details
                        </button>

                        <button class="bookmark-remove-btn" data-product-id="${product_id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    // Get site badge color - match your search script's logic
    getSiteBadgeColor(siteName) {
        const colors = {
            'shopee': '#ee4d2d',
            'lazada': '#0f146d',
            'amazon': '#ff9900',
            'default': '#667eea'
        };
        
        return colors[siteName?.toLowerCase()] || colors.default;
    }

    // Utility: Escape HTML to prevent XSS
    escapeHtml(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Setup event listeners for bookmark cards
    setupBookmarkCardListeners() {
        // View deal buttons (external link)
        document.querySelectorAll('.bookmark-view-deal-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                // This opens in new tab via href, no need for additional handling
                console.log('Opening external deal link');
            });
        });

        // View details buttons (internal page)
        document.querySelectorAll('.bookmark-view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const slug = btn.getAttribute('data-slug');
                this.viewProduct(slug);
            });
        });

        // Remove bookmark buttons
        document.querySelectorAll('.bookmark-remove-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const productId = btn.getAttribute('data-product-id');
                this.removeBookmark(productId, btn.closest('.bookmark-card'));
            });
        });

        // Card click (view product details)
        document.querySelectorAll('.bookmark-card').forEach(card => {
            card.addEventListener('click', (e) => {
                // Don't trigger if clicking on buttons or links
                if (!e.target.closest('.bookmark-card-actions') && 
                    !e.target.closest('.bookmark-view-deal-btn')) {
                    const slug = card.querySelector('.bookmark-view-btn')?.getAttribute('data-slug');
                    if (slug) {
                        this.viewProduct(slug);
                    }
                }
            });
        });
    }

    // Generate rating stars HTML
    generateRatingStars(rating) {
        const fullStars = Math.floor(rating);
        const hasHalfStar = (rating % 1) >= 0.5;
        const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
        
        let html = '';
        for (let i = 0; i < fullStars; i++) html += '<i class="fas fa-star"></i>';
        if (hasHalfStar) html += '<i class="fas fa-star-half-alt"></i>';
        for (let i = 0; i < emptyStars; i++) html += '<i class="far fa-star"></i>';
        
        return html;
    }

    // View product
    viewProduct(slug) {
        if (slug) {
            window.location.href = `/product?p=${slug}`;
        }
    }

    // Remove single bookmark
    async removeBookmark(productId, cardElement) {
        try {
            const response = await fetch('/products/bookmark/delete', {
                method: 'DELETE',
                headers: { 
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ 
                    product_id: parseInt(productId),
                    user_id: this.userId
                })
            });

            const data = await response.json();

            if (data.status === "success") {
                // Remove from local array
                this.bookmarks = this.bookmarks.filter(id => id !== parseInt(productId));
                
                // Remove from localStorage
                this.updateLocalBookmark(productId, false);
                
                // Remove card with animation
                if (cardElement) {
                    cardElement.style.opacity = '0';
                    cardElement.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        cardElement.remove();
                        this.updateUIAfterRemove();
                    }, 300);
                } else {
                    this.updateUIAfterRemove();
                }
                
                console.log(`💔 Bookmark removed: ${productId}`);
                this.showMessage('Bookmark removed', 'success');
            } else {
                throw new Error(data.message || 'Failed to remove bookmark');
            }
        } catch (error) {
            console.error('❌ Error removing bookmark:', error);
            this.showMessage('Failed to remove bookmark', 'error');
        }
    }

    // Update UI after removing a bookmark
    updateUIAfterRemove() {
        const countEl = document.getElementById('bookmarksCount');
        const clearBtn = document.getElementById('bookmarksClearBtn');
        
        countEl.textContent = `${this.bookmarks.length} item${this.bookmarks.length !== 1 ? 's' : ''} bookmarked`;
        clearBtn.disabled = this.bookmarks.length === 0;
        
        // Show empty state if no bookmarks left
        if (this.bookmarks.length === 0) {
            this.showEmptyState();
        }
    }

    // Clear all bookmarks
    async clearAllBookmarks() {
        if (this.bookmarks.length === 0) return;

        if (!confirm('Are you sure you want to remove all bookmarks?')) {
            return;
        }

        try {
            // Since you don't have a clear all endpoint, we'll remove one by one
            const deletePromises = this.bookmarks.map(productId => 
                fetch('/products/bookmark/delete', {
                    method: 'DELETE',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ 
                        product_id: parseInt(productId),
                        user_id: this.userId
                    })
                })
            );

            await Promise.all(deletePromises);
            
            // Clear local array
            this.bookmarks = [];
            
            // Clear localStorage
            localStorage.removeItem('userBookmarks');
            
            // Update UI
            this.showEmptyState();
            
            const countEl = document.getElementById('bookmarksCount');
            const clearBtn = document.getElementById('bookmarksClearBtn');
            
            countEl.textContent = '0 items bookmarked';
            clearBtn.disabled = true;
            
            console.log('🗑️ All bookmarks cleared');
            this.showMessage('All bookmarks cleared', 'success');
        } catch (error) {
            console.error('❌ Error clearing bookmarks:', error);
            this.showMessage('Failed to clear bookmarks', 'error');
        }
    }

    // Update bookmark in localStorage
    updateLocalBookmark(productId, isBookmarked) {
        try {
            const bookmarks = JSON.parse(localStorage.getItem('userBookmarks') || '[]');
            
            if (isBookmarked) {
                if (!bookmarks.includes(parseInt(productId))) {
                    bookmarks.push(parseInt(productId));
                }
            } else {
                const index = bookmarks.indexOf(parseInt(productId));
                if (index > -1) {
                    bookmarks.splice(index, 1);
                }
            }
            
            localStorage.setItem('userBookmarks', JSON.stringify(bookmarks));
        } catch (error) {
            console.error('Error updating localStorage bookmark:', error);
        }
    }

    // Show empty state
    showEmptyState() {
        const loadingEl = document.getElementById('bookmarksLoading');
        const emptyEl = document.getElementById('bookmarksEmpty');
        const gridEl = document.getElementById('bookmarksGrid');
        const footerEl = document.getElementById('bookmarksModalFooter');

        loadingEl.style.display = 'none';
        emptyEl.style.display = 'block';
        gridEl.style.display = 'none';
        footerEl.style.display = 'flex';
    }

    // Show error message
    showError(message) {
        this.showMessage(message, 'error');
    }

    // Show message toast
    showMessage(message, type = 'info') {
        // Simple toast implementation
        const toast = document.createElement('div');
        toast.className = `bookmark-toast bookmark-toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#f44336' : '#2196F3'};
            color: white;
            border-radius: 4px;
            z-index: 10001;
            font-size: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            if (document.body.contains(toast)) {
                document.body.removeChild(toast);
            }
        }, 3000);
    }

    // Public method to refresh bookmarks
    async refresh() {
        await this.loadBookmarks();
    }

    // Public method to check if product is bookmarked
    isBookmarked(productId) {
        return this.bookmarks.includes(parseInt(productId));
    }

    // Public method to get bookmarks count
    getBookmarksCount() {
        return this.bookmarks.length;
    }
}

// ==========================================
// GLOBAL INITIALIZATION
// ==========================================

// Create global instance when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.BookmarksModal = new BookmarksModal();
    
    // Update wishlist button event listener
    const wishlistBtn = document.getElementById('wishlistModalBtn');
    if (wishlistBtn) {
        wishlistBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (window.BookmarksModal) {
                window.BookmarksModal.open();
            } else {
                console.error('BookmarksModal not found');
                alert('Bookmarks system not loaded properly');
            }
        });
    }
});

console.log('📚 Fixed bookmarks modal script loaded');