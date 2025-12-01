/**
 * Load Rating Modal dynamically
 */
function loadRatingModal() {
    fetch('/public/components/rating-modal.html')
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.text();
        })
        .then(html => {
            document.getElementById('rating-modal-container').innerHTML = html;
            console.log('Rating modal loaded into DOM');
            
            setTimeout(() => {
                initializeRatingModal();
            }, 100);
        })
        .catch(error => {
            console.error('Error loading rating modal:', error);
        });
}

/**
 * Initialize rating modal functionality
 */
function initializeRatingModal() {
    const ratingModal = document.getElementById('ratingModal');
    const closeModal = document.querySelector('.close-rating-modal');
    const stars = document.querySelectorAll('#ratingStars i');
    const ratingText = document.getElementById('ratingText');
    const submitBtn = document.getElementById('submitRating');
    const skipBtn = document.getElementById('skipRating');
    const commentTextarea = document.getElementById('ratingComment');
    const charCount = document.getElementById('charCount');

    let selectedRating = 0;
    let hasRated = localStorage.getItem('user_has_rated');
    
    // Check if user has already rated
    if (hasRated === 'true') {
        console.log('User has already rated - skipping modal');
        return;
    }

    // Show modal after 5 seconds (or when appropriate)
    setTimeout(() => {
        if (!hasRated && ratingModal) {
            ratingModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }, 5000);

    // Close modal functionality
    if (closeModal) {
        closeModal.addEventListener('click', closeRatingModal);
    }

    if (ratingModal) {
        ratingModal.addEventListener('click', (e) => {
            if (e.target === ratingModal) closeRatingModal();
        });
    }

    // Star rating functionality
    stars.forEach(star => {
        star.addEventListener('click', function() {
            selectedRating = parseInt(this.getAttribute('data-rating'));
            
            // Update stars appearance
            stars.forEach(s => {
                const rating = parseInt(s.getAttribute('data-rating'));
                if (rating <= selectedRating) {
                    s.classList.remove('far');
                    s.classList.add('fas', 'active');
                } else {
                    s.classList.remove('fas', 'active');
                    s.classList.add('far');
                }
            });
            
            // Update rating text
            const ratingMessages = {
                1: "Poor - We're sorry to hear that",
                2: "Fair - We'll try to improve",
                3: "Good - Thanks for your feedback",
                4: "Very Good - We're glad you liked it!",
                5: "Excellent - Thank you so much!"
            };
            
            ratingText.textContent = ratingMessages[selectedRating] || 'Select your rating';
            submitBtn.disabled = false;
        });
    });

    // Character count for comments
    if (commentTextarea && charCount) {
        commentTextarea.addEventListener('input', function() {
            const length = this.value.length;
            charCount.textContent = length;
            
            if (length > 500) {
                this.value = this.value.substring(0, 500);
                charCount.textContent = 500;
            }
        });
    }

    // Submit rating
    if (submitBtn) {
        submitBtn.addEventListener('click', async function() {
            if (selectedRating === 0) return;
            
            submitBtn.textContent = 'Submitting...';
            submitBtn.disabled = true;
            
            try {
                // Get user email if logged in
                const userEmail = window.currentUser ? window.currentUser.email : 'anonymous';
                
                const result = await submitRating(selectedRating, commentTextarea.value, userEmail);
                
                if (result.success) {
                    // Mark as rated
                    localStorage.setItem('user_has_rated', 'true');
                    
                    showAlert('Thank you for your rating!', 'success');
                    closeRatingModal();
                } else {
                    showAlert(result.message || 'Failed to submit rating', 'error');
                    submitBtn.textContent = 'Submit Rating';
                    submitBtn.disabled = false;
                }
            } catch (error) {
                console.error('Rating submission error:', error);
                showAlert('Failed to submit rating. Please try again.', 'error');
                submitBtn.textContent = 'Submit Rating';
                submitBtn.disabled = false;
            }
        });
    }

    // Skip rating
    if (skipBtn) {
        skipBtn.addEventListener('click', function() {
            // Don't show again for 30 days
            const expiry = new Date();
            expiry.setDate(expiry.getDate() + 30);
            localStorage.setItem('rating_skip_until', expiry.getTime());
            closeRatingModal();
        });
    }

    // ESC key to close
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && ratingModal.classList.contains('active')) {
            closeRatingModal();
        }
    });
}

/**
 * Close rating modal
 */
function closeRatingModal() {
    const ratingModal = document.getElementById('ratingModal');
    if (ratingModal) {
        ratingModal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

/**
 * Submit rating to server
 */
async function submitRating(rating, comment, email) {
    try {
        const result = await makeApiRequest('submit_rating', {
            rating: rating,
            comment: comment,
            email: email
        });
        return result;
    } catch (error) {
        console.error('Rating API error:', error);
        return { success: false, message: 'Failed to submit rating' };
    }
}

/**
 * Check if should show rating modal
 */
function shouldShowRatingModal() {
    const hasRated = localStorage.getItem('user_has_rated');
    const skipUntil = localStorage.getItem('rating_skip_until');
    
    if (hasRated === 'true') return false;
    
    if (skipUntil) {
        const now = new Date().getTime();
        if (now < parseInt(skipUntil)) return false;
    }
    
    return true;
}
/**
 * Load and display ratings data
 */
async function loadRatingsData() {
    try {
        const result = await makeApiRequest('get_ratings_data');
        
        if (result.success) {
            updateRatingsWidget(result);
        } else {
            console.error('Failed to load ratings data:', result.message);
            // Keep default values if API fails
        }
    } catch (error) {
        console.error('Error loading ratings data:', error);
        // Keep default values if API fails
    }
}

/**
 * Update ratings widget with real data
 */
function updateRatingsWidget(ratingsData) {
    const ratingsWidget = document.querySelector('.ratings-widget');
    if (!ratingsWidget) return;
    
    // Update total reviews count
    const subtitle = ratingsWidget.querySelector('.widget-subtitle');
    if (subtitle) {
        subtitle.textContent = `Based on ${ratingsData.total_ratings} reviews`;
    }
    
    // Update rating breakdown
    const ratingBreakdown = ratingsWidget.querySelector('.rating-breakdown');
    if (ratingBreakdown && ratingsData.distribution) {
        // Clear existing bars
        ratingBreakdown.innerHTML = '';
        
        // Create bars for each rating (5 to 1 stars)
        for (let rating = 5; rating >= 1; rating--) {
            const ratingData = ratingsData.distribution[rating] || { count: 0, percentage: 0 };
            
            const ratingBar = document.createElement('div');
            ratingBar.className = 'rating-bar';
            ratingBar.innerHTML = `
                <span class="stars">${rating}★</span>
                <div class="bar-container">
                    <div class="bar-fill" style="width: ${ratingData.percentage}%"></div>
                </div>
                <span class="percentage">${ratingData.percentage}%</span>
            `;
            
            ratingBreakdown.appendChild(ratingBar);
        }
    }
    
    // Optional: Add average rating display
    const ratingsDataDiv = ratingsWidget.querySelector('.ratings-data');
    if (ratingsDataDiv && ratingsData.average_rating) {
        // Check if average rating display already exists
        if (!ratingsDataDiv.querySelector('.average-rating')) {
            const averageRating = document.createElement('div');
            averageRating.className = 'average-rating';
            averageRating.innerHTML = `
                <div style="text-align: center; margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                    <strong>Average Rating: ${ratingsData.average_rating} ★</strong>
                    <div style="font-size: 0.9rem; color: #666; margin-top: 5px;">
                        ${ratingsData.total_ratings} total ratings
                    </div>
                </div>
            `;
            ratingsDataDiv.appendChild(averageRating);
        }
    }
}
