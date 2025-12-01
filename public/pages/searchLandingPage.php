<?php
// public/pages/searchLandingPage.php

// =============================================
// SECURITY & SESSION - AT THE VERY TOP
// =============================================

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define the root path correctly
$rootPath = realpath(__DIR__ . '/../../server');

// Include required files with correct paths
require_once $rootPath . '/core/Config.php';
require_once $rootPath . '/models/Session.php';
require_once $rootPath . '/core/Security.php';

// Now we can use Security class
Security::forceSSL();
Security::setSecurityHeaders();

// Start session and generate CSRF token
Session::start();
$csrfToken = Security::generateCSRFToken();

// Get theme preference
$theme = $_COOKIE['theme'] ?? 'light';

if (isset($_POST['toggle_theme'])) {
    $theme = ($theme === 'dark') ? 'light' : 'dark';
    setcookie('theme', $theme, time() + 86400 * 7, "/");
    header("Location: " . $_SERVER['PHP_SELF'] . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
    exit();
}

// Greeting
date_default_timezone_set('Asia/Manila');

function get_welcome_message() {
    $current_hour = date('H');
    if ($current_hour < 12) {
        return "Good Morning";
    } elseif ($current_hour < 17) {
        return "Good Afternoon";
    } else {
        return "Good Evening";
    }
}

$_SESSION['greeting'] = get_welcome_message();

$lastVisit = $_COOKIE['last_visit'] ?? null;
$currentVisit = date('Y-m-d H:i:s');
setcookie('last_visit', $currentVisit, time() + 86400 * 7, "/");
?>
<!DOCTYPE html>
<html lang="en" class="<?= $theme === 'dark' ? 'dark-mode' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $csrfToken; ?>">
    <title>Search Results - U-CART</title>
    <link rel="stylesheet" href="/public/assets/css/searchStyle.css">
    <link rel="stylesheet" href="/public/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // CRITICAL: Set user data BEFORE any scripts run
        window.userId = <?= json_encode($_SESSION['user_id'] ?? null) ?>;
        window.sessionId = <?= json_encode(session_id()) ?>;
        window.greetingFromPHP = "<?php echo $_SESSION['greeting'] ?? 'Hi'; ?>";
        
        // Set current user data if logged in
        <?php if (isset($_SESSION['user_id'])): ?>
        window.currentUser = {
            user_id: <?= json_encode($_SESSION['user_id']) ?>,
            username: <?= json_encode($_SESSION['username'] ?? '') ?>,
            email: <?= json_encode($_SESSION['email'] ?? '') ?>,
            is_admin: <?= json_encode($_SESSION['is_admin'] ?? false) ?>,
            is_tech: <?= json_encode($_SESSION['is_tech'] ?? false) ?>,
            mfa_enabled: <?= json_encode($_SESSION['mfa_enabled'] ?? false) ?>
        };
        <?php else: ?>
        window.currentUser = null;
        <?php endif; ?>
        
        console.log('🔐 Search Page - USER ID:', window.userId);
        console.log('🔐 Search Page - SESSION ID:', window.sessionId);
        console.log('🔐 Search Page - Current User:', window.currentUser);
        console.log('✅ Session status:', <?= json_encode(isset($_SESSION['user_id']) ? 'logged_in' : 'not_logged_in') ?>);
    </script>
</head>
<body>
    <!-- Header / Navbar -->
    <header>
        <div class="container header-container">
            <a href="/" class="logo">UCART</a>
            
            <div class="search-bar">
                <input type="text" placeholder="Search for products..." id="searchInput">
                <button id="searchButton"><i class="fas fa-search"></i></button>
            </div>
            
            <nav class="nav-links">
                <a href="/" class="nav-link">Home</a>
                <a href="/help.php" class="nav-link">Help</a>
                
                <!-- Login/Signup Button - Only shown when NOT logged in -->
                <button class="nav-link login-signup-btn" id="loginSignupBtn" style="display: none;">
                    Login / Signup
                </button>
                
                <div class="nav-icons">
                    <button class="nav-icon wishlist-icon" id="wishlistModalBtn">
                        <i class="far fa-heart"></i>
                    </button>
                    
                    <!-- User Icon - Only shown when logged in -->
                    <button class="nav-icon user-icon" id="userIconBtn" style="display: none;">
                        <i class="fas fa-user"></i>
                    </button>
                </div>
                
                <!-- Theme Toggle -->
                <form method="POST" style="display:inline;">
                    <button type="submit" name="toggle_theme" class="theme-toggle" id="themeToggle">
                        <i class="fas <?= $theme === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
                    </button>
                </form>
            </nav>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Search Hero Section -->
    <section class="search-hero">
        <div class="search-container">
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search for products...">
                <button id="searchButton"><i class="fas fa-search"></i></button>
            </div>
            
            <div class="search-meta">
                <div class="search-results-count" id="resultsCount">
                    Search across all products
                </div>
                
                <div class="search-filters">
                    <select class="filter-select" id="categoryFilter">
                        <option value="">All Categories</option>
                        <!-- Dynamically populated -->
                    </select>
                    
                    <select class="filter-select" id="sortFilter">
                        <option value="relevance">Sort by: Relevance</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="rating">Highest Rated</option>
                        <option value="newest">Newest</option>
                    </select>
                    
                    <select class="filter-select" id="siteFilter">
                        <option value="">All Platforms</option>
                        <!-- Dynamically populated -->
                    </select>
                    
                    <button class="filter-btn" id="advancedFiltersBtn">
                        <i class="fas fa-filter"></i> More Filters
                    </button>
                </div>
            </div>
            
            <!-- Advanced Filters Panel (Hidden by default) -->
            <div class="advanced-filters" id="advancedFilters" style="display: none;">
                <div class="filter-group">
                    <label>Price Range</label>
                    <div class="price-inputs">
                        <input type="number" id="minPrice" placeholder="Min" min="0">
                        <span>—</span>
                        <input type="number" id="maxPrice" placeholder="Max" min="0">
                    </div>
                </div>
                
                <div class="filter-group">
                    <label>Rating</label>
                    <div class="rating-filter">
                        <select id="minRating">
                            <option value="">Any Rating</option>
                            <option value="4.5">4.5★ & Up</option>
                            <option value="4.0">4.0★ & Up</option>
                            <option value="3.0">3.0★ & Up</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-group">
                    <label>
                        <input type="checkbox" id="inStockFilter">
                        In Stock Only
                    </label>
                </div>
                
                <div class="filter-actions">
                    <button class="btn-secondary" id="clearFilters">Clear All</button>
                    <button class="btn-primary" id="applyFilters">Apply Filters</button>
                </div>
            </div>
            
            <div class="search-tabs">
                <div class="search-tab active" data-tab="all">All Products</div>
                <div class="search-tab" data-tab="deals">Deals</div>
                <div class="search-tab" data-tab="trending">Trending</div>
                <div class="search-tab" data-tab="new">New Arrivals</div>
            </div>
        </div>
    </section>

    <!-- Active Filters Display -->
    <section class="active-filters-section" id="activeFiltersSection" style="display: none;">
        <div class="container">
            <div class="active-filters">
                <span class="active-filters-label">Active Filters:</span>
                <div class="active-filters-list" id="activeFiltersList">
                    <!-- Dynamically populated -->
                </div>
                <button class="clear-all-filters" id="clearAllFilters">
                    <i class="fas fa-times"></i> Clear All
                </button>
            </div>
        </div>
    </section>

    <!-- Search Content -->
    <section class="search-content">
        <div class="container">
            <!-- Loading State -->
            <div class="loading-state" id="loadingState" style="display: none;">
                <div class="loading-spinner"></div>
                <p>Searching products...</p>
            </div>

            <!-- Search Results -->
            <div class="search-section" id="searchResults" style="display: none;">
                <div class="section-header">
                    <h3 class="section-title">Search Results</h3>
                    <span class="search-results-count" id="resultsCountText"></span>
                </div>
                
                <!-- Facets Sidebar (Optional) -->
                <div class="results-container">
                    <aside class="facets-sidebar" id="facetsSidebar">
                        <!-- Dynamically populated with facets -->
                    </aside>
                    
                    <!-- Products Grid -->
                    <div>
                        <div class="products-grid" id="productsGrid">
                            <!-- Dynamically populated -->
                        </div>  
                    </div>
                </div>
                
                <!-- Pagination -->
                <div class="pagination-container" id="paginationContainer">
                    <!-- Dynamically populated -->
                </div>
            </div>

            <!-- No Results State -->
            <div class="no-results" id="noResults" style="display: none;">
                <div class="no-results-icon"><i class="fas fa-search"></i></div>
                <h3 class="no-results-title">No products found</h3>
                <p class="no-results-text" id="noResultsText">Try adjusting your filters or search terms.</p>
                
                <div class="search-suggestions">
                    <h4 class="suggestions-title">Try These Popular Searches</h4>
                    <div class="suggestion-tags">
                        <div class="suggestion-tag" data-query="smartphone">Smartphone</div>
                        <div class="suggestion-tag" data-query="laptop">Laptop</div>
                        <div class="suggestion-tag" data-query="headphones">Headphones</div>
                        <div class="suggestion-tag" data-query="shoes">Shoes</div>
                        <div class="suggestion-tag" data-query="watch">Watch</div>
                        <div class="suggestion-tag" data-query="camera">Camera</div>
                    </div>
                </div>
            </div>

            <!-- Initial State (No Search Yet) -->
            <div class="no-results" id="initialState">
                <div class="no-results-icon"><i class="fas fa-search"></i></div>
                <h3 class="no-results-title">What are you looking for?</h3>
                <p class="no-results-text">Enter a search term above to find products across all platforms.</p>
                
                <div class="search-suggestions">
                    <h4 class="suggestions-title">Popular Searches</h4>
                    <div class="suggestion-tags">
                        <div class="suggestion-tag" data-query="smartphone">Smartphone</div>
                        <div class="suggestion-tag" data-query="laptop">Laptop</div>
                        <div class="suggestion-tag" data-query="headphones">Headphones</div>
                        <div class="suggestion-tag" data-query="shoes">Shoes</div>
                        <div class="suggestion-tag" data-query="watch">Watch</div>
                        <div class="suggestion-tag" data-query="camera">Camera</div>
                        <div class="suggestion-tag" data-query="backpack">Backpack</div>
                        <div class="suggestion-tag" data-query="powerbank">Power Bank</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-column">
                    <h3>About U-CART</h3>
                    <p>U-CART is your one-stop destination for all your shopping needs. We aggregate products from multiple platforms to give you the best deals.</p>
                </div>
                <div class="footer-column">
                    <h3>Data Notice</h3>
                    <p>We use cookies to personalize content and improve your experience. Your privacy is important to us.</p>
                </div>    
                <div class="footer-column">
                    <h3>Contact / Support</h3>
                    <ul>
                        <li><a href="#">Customer Service</a></li>
                        <li><a href="#">Live Chat</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Legal</h3>
                    <ul>
                        <li><a href="#" class="legal-link terms-link">Terms of Service</a></li>
                        <li><a href="#" class="legal-link privacy-link">Privacy Policy</a></li>
                        <li><a href="#">Affiliates Disclaimer</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Follow Us</h3>
                    <p>Stay connected with us on social media</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2025 U-CART. All rights reserved.</p>
                <p class="disclaimer">Disclaimer: This website is a student project for academic purposes. All logos and brands are property of their respective owners.</p>
            </div>
        </div>
    </footer>

    <!-- Modal Container for Login/Signup -->
    <div id="modal-container"></div>

    <!-- Product Details Modal (Optional) -->
    <div id="productModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" id="closeProductModal">&times;</span>
            <div id="productModalContent">
                <!-- Dynamically populated -->
            </div>
        </div>
    </div>

    <!-- CRITICAL: Load scripts in correct order -->
    <!-- 1. Main script first (provides authentication & modal) -->
    <script src="/public/assets/js/script.js"></script>
    
    <!-- 2. Bookmark script (depends on authentication) -->
    <script src="/public/assets/js/bookmarkScript.js"></script>
    
    <!-- 3. Search script (basic functionality) -->
    <script src="/public/assets/js/searchScript.js"></script>
    
    <!-- 4. Search page content (depends on all above) -->
    <script type="module" src="/public/assets/js/searchPageContent.js"></script>

    <script>
    // Ensure proper initialization order
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🚀 Search page DOMContentLoaded fired');
        console.log('👤 User state:', window.currentUser ? 'LOGGED IN' : 'NOT LOGGED IN');
        
        // Update UI based on login status immediately
        updateLoginUI();
        
        // Setup wishlist button to open bookmarks modal
        const wishlistBtn = document.getElementById('wishlistModalBtn');
        if (wishlistBtn) {
            wishlistBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (window.BookmarksModal) {
                    window.BookmarksModal.open();
                } else if (!window.currentUser) {
                    // Not logged in - show login modal
                    const loginBtn = document.getElementById('loginSignupBtn');
                    if (loginBtn) loginBtn.click();
                } else {
                    console.error('BookmarksModal not initialized');
                }
            });
        }
    });
    
    function updateLoginUI() {
        const isLoggedIn = window.currentUser !== null && window.currentUser !== undefined;
        
        const loginBtn = document.getElementById('loginSignupBtn');
        const userIcon = document.getElementById('userIconBtn');
        
        console.log('🔄 Updating login UI:', isLoggedIn ? 'SHOW USER ICON' : 'SHOW LOGIN BUTTON');
        
        if (loginBtn) {
            loginBtn.style.display = isLoggedIn ? 'none' : 'block';
        }
        
        if (userIcon) {
            userIcon.style.display = isLoggedIn ? 'block' : 'none';
        }
    }
    </script>
</body>
</html>