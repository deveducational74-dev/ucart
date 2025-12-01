<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Page</title>
    <link rel="stylesheet" href="public/assets/css/productStyle.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Product Page Content -->
    <div class="product-page-container">
        <div class="product-breadcrumb">
            <a href="/">Home</a> / <a href="#">Category</a> / <span>Product Name</span>
        </div>

        <div class="product-content">
            <div class="product-gallery">
                <img src="" alt="Product Image" class="product-main-image" id="mainImage">
                <div class="product-thumbnails" id="thumbnailContainer">
                    <!-- Thumbnails will be dynamically added here -->
                </div>
            </div>

            <div class="product-info">
                <h1 class="product-name" id="productName">Product Name</h1>
                
                <div class="product-price-container">
                    <div class="product-price" id="productPrice">PHP 0.00</div>
                    <div class="product-original-price" id="originalPrice"></div>
                    <div class="product-discount" id="discountBadge"></div>
                </div>
                
                <div class="product-stock in-stock" id="stockStatus">
                    <i class="fas fa-check-circle"></i> In Stock
                </div>
                
                <div class="product-rating">
                    <div class="product-stars" id="productStars">
                        <!-- Stars will be dynamically added here -->
                    </div>
                    <div class="product-review-count" id="reviewCount">(0 reviews)</div>
                </div>

                <div class="product-variants" id="variantsContainer">
                    <!-- Variants will be dynamically added here -->
                </div>

                <!-- Buy Now Button -->
                <div class="product-actions">
                    <button class="product-btn product-btn-buy" id="buyButton">
                        <i class="fas fa-external-link-alt"></i> View Deal
                    </button>
                    
                    <button class="product-icon-btn wishlist-btn" id="wishlistBtn" data-product-id="">
                        <i class="far fa-heart"></i>
                    </button>
                </div>

                <div class="product-features">
                    <h3>Key Features</h3>
                    <div class="features-list" id="featuresList">
                        <!-- Features will be dynamically added here -->
                    </div>
                </div>

                <div class="product-description">
                    <h3>Product Description</h3>
                    <p id="productDescription">Product description will be loaded here.</p>
                    
                    <div class="product-specs">
                        <h3>Specifications</h3>
                        <table class="specs-table" id="specsTable">
                            <!-- Specifications will be dynamically added here -->
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <section class="similar-products">
            <h2>Similar Products</h2>
            <div class="similar-products-grid" id="similarProductsGrid">
                <!-- Similar products will be dynamically added here -->
            </div>
        </section>
    </div>

    <footer class="product-footer">
        <div class="container">
            <p>&copy; 2025 UCART. All rights reserved.</p>
        </div>
    </footer>

    <!-- Add the bookmarks modal script -->
    <script src="/public/assets/js/bookmarkScript.js"></script>
    <script src="/public/assets/js/productScript.js"></script>
    
    <script>
    // Set global variables for user session
    window.userId = <?= json_encode($_SESSION['user_id'] ?? null) ?>;
    window.sessionId = <?= json_encode(session_id()) ?>;
    
    console.log('USER ID:', window.userId);
    console.log('SESSION ID:', window.sessionId);
    
    // Make sure bookmarks modal is initialized
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Initializing product page...');
    });
    </script>

</body>
</html>