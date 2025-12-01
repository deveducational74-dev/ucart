// ==========================================
// PRODUCT IMAGE GALLERY
// ==========================================

function setupImageGallery(product) {
  const mainImage = document.getElementById("mainImage");
  const thumbnailContainer = document.getElementById("thumbnailContainer");

  const imageList = product.images?.length
    ? product.images.map(img => img.image_url)
    : [product.image_url || "/public/assets/img/default.png"];

  mainImage.src = imageList[0];
  thumbnailContainer.innerHTML = "";

  imageList.forEach((imgUrl, index) => {
    const thumb = document.createElement("img");
    thumb.src = imgUrl;
    thumb.alt = `Thumbnail ${index + 1}`;
    thumb.classList.add("thumbnail");
    
    if (index === 0) {
      thumb.classList.add("active");
    }

    thumb.addEventListener("click", () => {
      mainImage.src = imgUrl;
      
      document.querySelectorAll(".thumbnail").forEach(t => {
        t.classList.remove("active");
      });
      
      thumb.classList.add("active");
    });

    thumbnailContainer.appendChild(thumb);
  });
}

// ==========================================
// PRODUCT VARIANTS
// ==========================================

function setupVariants(product) {
  const variantsContainer = document.getElementById("variantsContainer");
  
  if (!product.variants || !product.variants.length) {
    variantsContainer.innerHTML = `<p>No variants available.</p>`;
    return;
  }

  let variantsHTML = '<h4>Available Variants</h4><div class="variants-container">';
  variantsHTML += product.variants
    .map((v, idx) => `
      <button class="variant-btn ${idx === 0 ? 'active' : ''}" data-variant="${v.variant_name}" data-price="${v.variant_price}" data-stock="${v.variant_stock}">
        ${v.variant_name}
        <br>
        <span style="font-size: 12px; opacity: 0.8;">₱${parseFloat(v.variant_price).toLocaleString()}</span>
      </button>
    `)
    .join("");
  variantsHTML += '</div>';
  variantsContainer.innerHTML = variantsHTML;

  document.querySelectorAll(".variant-btn").forEach(btn => {
    btn.addEventListener("click", function() {
      document.querySelectorAll(".variant-btn").forEach(b => {
        b.classList.remove("active");
      });
      
      this.classList.add("active");
      
      const newPrice = parseFloat(this.dataset.price);
      document.getElementById("productPrice").textContent = `₱${newPrice.toLocaleString()}`;
    });
  });
}

// ==========================================
// PRODUCT RATING
// ==========================================

function setupRating(product) {
  const ratingContainer = document.getElementById("productStars");
  const rating = Math.floor(product.product_ratings || 4);
  ratingContainer.innerHTML = '<i class="fas fa-star"></i>'.repeat(rating);
  document.getElementById("reviewCount").textContent = rating.toFixed(1);
}

// ==========================================
// PRODUCT FEATURES
// ==========================================

function setupFeatures(product) {
  const featuresList = document.getElementById("featuresList");
  
  if (!product.features || !product.features.length) {
    featuresList.innerHTML = `<p>No key features listed.</p>`;
    return;
  }

  featuresList.innerHTML = product.features
    .map(f => `<div class="feature-item"><i class="fas fa-check"></i> ${f}</div>`)
    .join("");
}

// ==========================================
// PRODUCT SPECIFICATIONS
// ==========================================

function setupSpecifications(product) {
  const specsTable = document.getElementById("specsTable");
  
  if (!product.specifications || !Object.keys(product.specifications).length) {
    specsTable.innerHTML = `<tr><td colspan="2">No specifications available.</td></tr>`;
    return;
  }

  specsTable.innerHTML = Object.entries(product.specifications)
    .map(([key, value]) => `<tr><td>${key}</td><td>${value}</td></tr>`)
    .join("");
}

// ==========================================
// PRODUCT ACTIONS (BUY, WISHLIST)
// ==========================================

function setupProductActions(product) {
  // Buy Button - View Deal
  const buyButton = document.getElementById("buyButton");
  buyButton.addEventListener("click", () => {
    const purchaseLink = product.affiliate_link || product.original_link;
    
    if (purchaseLink) {
      window.open(purchaseLink, "_blank");
    } else {
      alert("No purchase link available.");
    }
  });

  // Wishlist/Bookmark Button
  const wishlistBtn = document.getElementById("wishlistBtn");
  wishlistBtn.setAttribute('data-product-id', product.product_id);
  
  // Initialize bookmark state
  initializeBookmarkState(product.product_id, wishlistBtn);
  
  wishlistBtn.addEventListener("click", function() {
    const productId = this.getAttribute('data-product-id');
    bookmarkProduct(productId, this);
  });
}

// ==========================================
// BOOKMARK FUNCTIONALITY
// ==========================================

async function initializeBookmarkState(productId, btnElement) {
  try {
    const response = await fetch('/products/bookmarks');
    const data = await response.json();
    
    if (data.status === "success" && data.bookmarks) {
      const isBookmarked = data.bookmarks.includes(parseInt(productId));
      updateBookmarkUI(btnElement, isBookmarked);
    }
  } catch (err) {
    console.error('Error initializing bookmark state:', err);
    // Fallback to localStorage
    const bookmarks = getBookmarkedProducts();
    const isBookmarked = bookmarks.includes(parseInt(productId));
    updateBookmarkUI(btnElement, isBookmarked);
  }
}

function updateBookmarkUI(btnElement, isBookmarked) {
  if (isBookmarked) {
    btnElement.querySelector('i').classList.remove('far');
    btnElement.querySelector('i').classList.add('fas');
    btnElement.classList.add('bookmarked');
  } else {
    btnElement.querySelector('i').classList.remove('fas');
    btnElement.querySelector('i').classList.add('far');
    btnElement.classList.remove('bookmarked');
  }
}

function getBookmarkedProducts() {
  try {
    const bookmarks = localStorage.getItem('userBookmarks');
    return bookmarks ? JSON.parse(bookmarks) : [];
  } catch (err) {
    console.error('Error reading bookmarks from localStorage:', err);
    return [];
  }
}

function saveBookmarkedProducts(bookmarks) {
  try {
    localStorage.setItem('userBookmarks', JSON.stringify(bookmarks));
  } catch (err) {
    console.error('Error saving bookmarks to localStorage:', err);
  }
}

function updateLocalBookmark(productId, isBookmarked) {
  const bookmarks = getBookmarkedProducts();
  
  if (isBookmarked) {
    if (!bookmarks.includes(productId)) {
      bookmarks.push(productId);
      saveBookmarkedProducts(bookmarks);
    }
  } else {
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
      updateLocalBookmark(parseInt(productId), !isCurrentlyBookmarked);
      
      // Toggle the visual state
      updateBookmarkUI(btnElement, !isCurrentlyBookmarked);
      
      console.log(isCurrentlyBookmarked ? `💔 Product ${productId} unbookmarked.` : `❤️ Product ${productId} bookmarked.`);
      
      // Show success message
      showBookmarkMessage(isCurrentlyBookmarked ? 'Removed from bookmarks!' : 'Added to bookmarks!', 'success');
    } else {
      console.warn("Bookmark operation failed:", data.message);
      showBookmarkMessage(data.message || 'Bookmark operation failed', 'error');
    }
  } catch (err) {
    console.error("Error with bookmark operation:", err);
    showBookmarkMessage('Network error. Please try again.', 'error');
  }
}

function showBookmarkMessage(message, type) {
  // Simple toast notification
  const toast = document.createElement('div');
  toast.className = `bookmark-toast bookmark-toast-${type}`;
  toast.textContent = message;
  toast.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 12px 20px;
    background: ${type === 'success' ? '#4CAF50' : '#f44336'};
    color: white;
    border-radius: 4px;
    z-index: 1000;
    font-size: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
  `;
  
  document.body.appendChild(toast);
  
  setTimeout(() => {
    document.body.removeChild(toast);
  }, 3000);
}

// ==========================================
// SIMILAR PRODUCTS
// ==========================================

async function loadSimilarProducts(productId, productName, category) {
  const container = document.getElementById("similarProductsGrid");
  
  try {
    console.log('📦 Loading similar products for:', productName);
    
    // Extract a search keyword from product name or use category
    const searchKeyword = extractSearchKeyword(productName, category);
    console.log('🔍 Search keyword:', searchKeyword);
    
    // Call the search API instead
    const response = await fetch(`/proxy/search?q=${encodeURIComponent(searchKeyword)}`);
    
    if (!response.ok) {
      throw new Error('Failed to fetch similar products');
    }
    
    const data = await response.json();
    
    // Get results from the response
    const allProducts = data.results || [];
    
    // Filter out the current product and get first 8
    const similarProducts = allProducts
      .filter(p => p.product_id != productId)
      .slice(0, 8);
    
    console.log('📦 Similar products received:', similarProducts.length);
    
    displaySimilarProducts(similarProducts, container);
    
  } catch (error) {
    console.error('Error loading similar products:', error);
    container.innerHTML = `<p>Unable to load similar products.</p>`;
  }
}

function extractSearchKeyword(productName, category) {
  // If category is provided, use it as the search keyword
  if (category) {
    return category;
  }
  
  // Otherwise, extract keywords from product name
  // Get first meaningful word or two from product name
  const words = productName.toLowerCase().split(' ').filter(w => w.length > 3);
  
  if (words.length > 0) {
    return words[0]; // Return first significant word
  }
  
  return 'products'; // Fallback
}

function displaySimilarProducts(products, container) {
  if (!products || products.length === 0) {
    container.innerHTML = `<p>No similar products found.</p>`;
    return;
  }
  
  container.innerHTML = products
    .map(product => createSimilarProductCard(product))
    .join("");
  
  console.log('✅ Similar products displayed:', products.length);
}

function createSimilarProductCard(product) {
  const imageUrl = product.image_url || '/public/assets/img/default.png';
  const name = product.name || product.product_name || 'Unknown Product';
  const price = product.price || 0;
  const slug = product.slug || '';
  const rating = product.rating || 0;
  const productId = product.product_id || '';
  
  const ratingStars = generateRatingStars(rating);
  
  return `
    <div class="similar-card">
      <div class="similar-card-image" onclick="window.location.href='/product?p=${slug}'">
        <img src="${imageUrl}" alt="${name}">
      </div>
      <div class="similar-card-content">
        <h4 onclick="window.location.href='/product?p=${slug}'">${name}</h4>
        <div class="similar-card-rating">
          ${ratingStars}
          <span class="rating-value">${rating.toFixed(1)}</span>
        </div>
        <p class="similar-card-price">₱${parseFloat(price).toLocaleString()}</p>
        <div class="similar-card-actions">
          <button class="similar-wishlist-btn" data-product-id="${productId}">
            <i class="far fa-heart"></i>
          </button>
        </div>
      </div>
    </div>
  `;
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
// SETUP SIMILAR PRODUCTS BOOKMARKS
// ==========================================

function setupSimilarProductsBookmarks() {
  const similarBookmarkButtons = document.querySelectorAll('.similar-wishlist-btn');
  
  similarBookmarkButtons.forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.stopPropagation(); // Prevent card click event
      const productId = this.getAttribute('data-product-id');
      bookmarkProduct(productId, this);
    });
  });
  
  // Initialize bookmark states for similar products
  initializeSimilarBookmarkStates();
}

async function initializeSimilarBookmarkStates() {
  try {
    const response = await fetch('/products/bookmarks');
    const data = await response.json();
    
    if (data.status === "success" && data.bookmarks) {
      const bookmarkButtons = document.querySelectorAll('.similar-wishlist-btn');
      bookmarkButtons.forEach(btn => {
        const productId = parseInt(btn.getAttribute('data-product-id'));
        if (data.bookmarks.includes(productId)) {
          btn.querySelector('i').classList.remove('far');
          btn.querySelector('i').classList.add('fas');
          btn.classList.add('bookmarked');
        }
      });
    }
  } catch (err) {
    console.error('Error initializing similar products bookmarks:', err);
  }
}

// ==========================================
// MAIN INITIALIZATION
// ==========================================

document.addEventListener("DOMContentLoaded", async () => {
  const params = new URLSearchParams(window.location.search);
  const slug = params.get("p");

  if (!slug) {
    console.error("No product slug found in URL.");
    return;
  }

  try {
    const response = await fetch(`/products/slug?slug=${slug}`);
    if (!response.ok) throw new Error("Failed to fetch product data");
    const product = await response.json();
    console.log(product);

    // === Basic product details ===
    document.getElementById("productName").textContent = product.product_name || "Unnamed Product";
    document.getElementById("productPrice").textContent = `₱${parseFloat(product.variants?.[0]?.variant_price || 0).toLocaleString()}`;
    document.getElementById("productDescription").textContent = product.product_description || "No description available.";

    // === Setup all sections ===
    setupImageGallery(product);
    setupRating(product);
    setupVariants(product);
    setupFeatures(product);
    setupSpecifications(product);
    setupProductActions(product);

    // === Load similar products ===
    if (product.product_id) {
      await loadSimilarProducts(product.product_id, product.product_name, product.category);
      setupSimilarProductsBookmarks(); // Setup bookmarks for similar products

      // === LOG PRODUCT VIEW ===
      logView(product);
    }

  } catch (err) {
    console.error("Error loading product:", err);
    document.querySelector(".product-page-container").innerHTML = `
      <div class="error-message">Failed to load product details. Please try again later.</div>
    `;
  }
});

function logView(product) {
  if (!product || !product.product_id) return;

  const payload = {
    product_id: product.product_id,
    user_id: window.userId || null,
    session_id: window.sessionId || null,
    ip_address: null
  };

  fetch('/log/view', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(data => console.log('📝 Logged view:', data))
  .catch(err => console.error('❌ Error logging product view:', err));
}

// Make bookmark function globally available
window.bookmarkProduct = bookmarkProduct;