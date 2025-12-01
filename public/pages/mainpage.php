<?php
// public/pages/mainpage.php

// =============================================
// SECURITY - AT THE VERY TOP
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
?>

<!-- THEME TOGGLING -->
<?php
$theme = $_COOKIE['theme'] ?? 'light';

if (isset($_POST['toggle_theme'])) {
    $theme = ($theme === 'dark') ? 'light' : 'dark';

    // Save cookie for 30 days
    setcookie('theme', $theme, time() + 86400 * 7, "/");

    // Reload page to apply theme immediately
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!-- GREETINGS -->
<?php

    date_default_timezone_set('Asia/Manila');

    function get_welcome_message () {
        $current_hour = date('H');

        if ($current_hour < 12) {
            $greeting = "Good Morning";
        } elseif ($current_hour < 17) {
            $greeting = "Good Afternoon";
        } else {
            $greeting = "Good Evening";
        }
        return "$greeting";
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
    <title>U-CART - Online Shopping</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/ratingmodalStyle.css">
    <link rel="stylesheet" href="../assets/css/chatStyle.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Set user data before any scripts run
        window.userId = <?= json_encode($_SESSION['user_id'] ?? null) ?>;
        window.sessionId = <?= json_encode(session_id()) ?>;
        window.greetingFromPHP = "<?php echo $_SESSION['greeting'] ?? 'Hi'; ?>";
        
        console.log('USER ID:', window.userId);
        console.log('SESSION ID:', window.sessionId);
        console.log('Session status:', <?= json_encode(isset($_SESSION['user_id']) ? 'logged_in' : 'not_logged_in') ?>);
    </script>
</head>
<body>
    <!-- Header / Navbar -->
    <header>
        <div class="container header-container">
            <a href="#" class="logo">UCART</a>
            
            <div class="search-bar">
                <input type="text" placeholder="Search for products..." id="mainSearchInput">
                <button id="mainSearchButton"><i class="fas fa-search"></i></button>
            </div>
            
            <nav class="nav-links">
                <a href="#" class="nav-link">Home</a>
                <a href="help.php" class="nav-link">Help</a>
                
                <button class="nav-link login-signup-btn" id="loginSignupBtn">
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
                    <form method="POST" style="display:inline;">
                        <button type="submit" name="toggle_theme" class="theme-toggle">
                            <i class="fas <?= $theme === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
                        </button>
                    </form>
            </nav>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

<!-- Hero Section with Carousel and Widgets -->
<!-- Hero Section with Carousel and Widgets -->
<section class="hero-section">
    <div class="container hero-container">
        <!-- Main Content Area -->
        <div class="main-hero-content">

            <div class="carousel-section">
                <div class="carousel-container">
                    <div class="carousel">
                        <div class="carousel-slide active">
                            <img src="../assets/images/lazada.png" alt="Lazada" class="carousel-img">
                        </div>
                        <div class="carousel-slide">
                            <img src="../assets/images/shopee.png" alt="Shopee" class="carousel-img">
                        </div>
                        <div class="carousel-slide">
                            <img src="../assets/images/alibaba.png" alt="Alibaba" class="carousel-img">
                        </div>
                        <div class="carousel-slide">
                            <img src="../assets/images/shein.png" alt="Shein" class="carousel-img">
                        </div>
                    </div>
                    <div class="carousel-indicators">
                        <span class="indicator active" data-slide="0"></span>
                        <span class="indicator" data-slide="1"></span>
                        <span class="indicator" data-slide="2"></span>
                        <span class="indicator" data-slide="3"></span>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Weather & Events Widgets -->
            <div class="widgets-section">
                <div class="hero-widgets">
                    <!-- Weather Widget - Horizontal -->
                    <div class="hero-widget weather-widget">
                        <div class="widget-badge">LIVE</div>
                        <div class="widget-content-horizontal">
                            <div class="widget-main">
                                <div class="widget-header">
                                    <div class="widget-icon">
                                        <i class="fas fa-cloud-rain"></i>
                                    </div>
                                    <div class="widget-title-section">
                                        <h3 id="city" class="widget-title">Philippines</h3>
                                        <p id="region" class="offer-text">Philippines</p>
                                    </div>
                                </div>
                                <div class="weather-data">
                                    <div class="temperature-section">
                                        <span id="temperature" class="temperature">0°C</span>
                                    </div>
                                </div>
                            </div>
                            <div class="widget-offer">
                                <p class="offer-text">⚡ <strong>FLASH SALE:</strong> Waterproof gear 50% OFF!</p>
                                <button class="widget-btn">Shop Now <i class="fas fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Events Widget - Horizontal -->
                    <div class="hero-widget events-widget">
                        <div class="widget-badge">HOLIDAY</div>
                        <div class="widget-content-horizontal">
                            <div class="widget-main">
                                <div class="widget-header">
                                    <div class="widget-icon">
                                        <i class="fas fa-gift"></i>
                                    </div>
                                    <div class="widget-title-section">
                                        <h3 class="widget-title">Christmas Deals</h3>
                                    </div>
                                </div>
                                <div class="events-data">
                                    <div class="countdown-section">
                                        <div class="countdown">
                                            <div class="time-unit">
                                                <span class="number">05</span>
                                                <span class="label">Days</span>
                                            </div>
                                            <div class="time-unit">
                                                <span class="number">12</span>
                                                <span class="label">Hours</span>
                                            </div>
                                            <div class="time-unit">
                                                <span class="number">45</span>
                                                <span class="label">Mins</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="widget-offer">
                                <p class="offer-text">🎁 <strong>GIFT GUIDE:</strong> Perfect presents for everyone!</p>
                                <button class="widget-btn">Explore <i class="fas fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Trending Events Carousel -->
        <div class="trending-events-section">
            <div class="trending-events-carousel-container">
                <div class="trending-events-carousel">
                    <!-- EVENTS WILL BE DYNAMICALLY RENDERED HERE -->
                </div>
                
                <!-- Carousel Controls - REMOVE ONCLICK ATTRIBUTES -->
                <button class="events-carousel-btn prev">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="events-carousel-btn next">
                    <i class="fas fa-chevron-right"></i>
                </button>
                
                <!-- Loading State -->
                <div class="events-loading" id="eventsLoading">
                    <div class="loading-spinner"></div>
                    <p>Loading popular events...</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Category Section -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title">Browse Categories</h2>
        <div class="categories-carousel-container">
            <button class="carousel-btn prev" aria-label="Previous categories">
                <i class="fas fa-chevron-left"></i>
            </button>
            
            <div class="categories-container" id="categories-container">
                <!-- CATEGORIES WILL BE RENDERED HERE -->
            </div>
            
            <button class="carousel-btn next" aria-label="Next categories">
                <i class="fas fa-chevron-right"></i>
            </button>
            
            <!-- Scroll Indicators -->
            <div class="scroll-indicators">
                <span class="scroll-indicator active"></span>
                <span class="scroll-indicator"></span>
                <span class="scroll-indicator"></span>
                <span class="scroll-indicator"></span>
            </div>
        </div>
    </div>
</section>



    <!-- Top Deals & Trending Products Section -->
    <section class="trending-section">
        <div class="container">
            <h2 class="section-title">Top Deals & Trending Products</h2>
            
            <div class="platform-filter" id="sites-grid">
                <!-- SITES HERE -->
            </div>
            
            <div class="products-grid" id="products-grid">
                <!-- PRODUCTS HERE -->
            </div>
        </div>
    </section>

<!-- Footer -->
<footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-column">
                    <h3>About UCART</h3>
                    <p>UCART is your one-stop destination for all your shopping needs. We aggregate products from multiple platforms to give you the best deals. Our mission is to make online shopping easier and more efficient by bringing together the best prices and products from across the web in one convenient location.</p>
                </div>

                <div class="footer-column">
                    <h3>Contact / Support</h3>
                    <ul>
                        <li><a href="help.php">Customer Service</a></li>
                        <li><a href="help.php">FAQ</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Terms & Policies</h3>
                    <ul>
                        <li><a href="#" class="legal-link terms-link" onclick="event.preventDefault(); viewFullTerms(); return false;">Terms of Service</a></li>
                        <li><a href="#" class="legal-link privacy-link" onclick="event.preventDefault(); viewFullPrivacy(); return false;">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Follow Us</h3>
                    <p>Stay connected with us on social media</p>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/maryynah.sese"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            <p>&copy; 2025 UCART. All rights reserved.</p>
            <p class="disclaimer">
                Disclaimer: This website is a student project created for academic purposes only. 
                All logos, trademarks, and brand names appearing on this site are the property of their respective owners. 
                They are used solely for illustrative and educational purposes. 
                The developers have no affiliation, sponsorship, or endorsement from any of the companies or brands mentioned.
            </p>
        </div>
    </div>
</footer>

<!-- Chat Widget Container -->
<div id="chat-widget-container"></div>

<script src="../assets/js/unified-chat.js"></script>
<script>
// Load chat widget and THEN initialize
fetch('/public/components/chat-widget.html')
    .then(response => response.text())
    .then(html => {
        document.getElementById('chat-widget-container').innerHTML = html;
        // Initialize chat AFTER HTML is loaded
        window.unifiedChat = new UnifiedChat();
    })
    .catch(error => {
        console.error('Error loading chat widget:', error);
    });
</script>
    <!-- ============================================= -->
    <!-- COOKIE CONSENT - AT THE BOTTOM OF BODY -->
    <!-- ============================================= -->
    <?php echo Security::generateCookieConsentHTML(); ?>

    <!-- User Modal -->
    <div id="modal-container"></div>
    <!-- Rating Modal -->
    <div id="rating-modal-container"></div>


    <script src="../assets/js/script.js"></script>
    <script type="module" src="../assets/js/contentScript.js"></script>
    <script src="../assets/js/ratingScript.js"></script>
    <script src="../assets/js/searchScript.js"></script>
    <!-- Load the fixed bookmark script -->
    <script src="../assets/js/bookmarkScript.js"></script>
    <script type="module" src="../assets/js/mainPageContent.js"></script>
    <script loadCategories()></script>

</body>
</html>