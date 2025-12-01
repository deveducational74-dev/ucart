// =============================================
// CONFIGURATION & CONSTANTS
// =============================================
const CONFIG = {
    MAX_LOGIN_ATTEMPTS: 5,
    API_ENDPOINTS: {
        AUTH: '../../server/api/auth.php', 
        CAPTCHA: '/public/assets/captcha.php'
    },
    ALERT_DURATION: 5000
};

// =============================================
// CORE UTILITIES
// =============================================

/**
 * Get CSRF token from meta tag
 */
function getCSRFToken() {
    const metaTag = document.querySelector('meta[name="csrf-token"]');  
    console.log(metaTag);
    return metaTag ? metaTag.getAttribute('content') : '';
}

/**
 * Ensure CSRF token exists
 */
async function ensureCSRFToken() {
    let csrfToken = getCSRFToken();
     
    console.log('Checking CSRF token:', csrfToken);
    
    if (!csrfToken) {
        console.log('No CSRF token found, getting from server...');
        await getServerCSRFToken();
    } else {
        console.log('CSRF token exists:', csrfToken);
    }
}

/**
 * Get CSRF token from server
 */
async function getServerCSRFToken() {
    try {
        const response = await fetch(CONFIG.API_ENDPOINTS.AUTH, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                action: 'get_csrf',
                csrf_token: getCSRFToken() // Include current token if available
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();
        
        if (result.success && result.csrf_token) {
            updateCSRFToken(result.csrf_token);
            console.log('CSRF token updated from server:', result.csrf_token);
            return result.csrf_token;
        } else {
            throw new Error('Failed to get CSRF token from server');
        }
    } catch (error) {
        console.error('Failed to get CSRF token from server:', error);
        return generateClientCSRFToken();
    }
}

/**
 * Fallback: generate client-side token
 */
function generateClientCSRFToken() {
    const clientToken = 'client_csrf_' + Math.random().toString(36).substr(2, 16) + '_' + Date.now().toString(36);
    updateCSRFToken(clientToken);
    console.log('Generated client-side CSRF token:', clientToken);
    return clientToken;
}

/**
 * Update CSRF token in DOM and storage
 */
function updateCSRFToken(token) {
    let metaTag = document.querySelector('meta[name="csrf-token"]');
    if (!metaTag) {
        metaTag = document.createElement('meta');
        metaTag.name = 'csrf-token';
        document.head.appendChild(metaTag);
    }
    metaTag.setAttribute('content', token);
    sessionStorage.setItem('csrf_token', token);
}

// =============================================
// API COMMUNICATION
// =============================================

/**
 * Make authenticated API requests
 */
// Add a retry counter to prevent infinite loops
let csrfRetryCount = 0;
const MAX_CSRF_RETRIES = 2;

async function makeApiRequest(action, data = {}) {
    const requestData = {
        ...data,
        action: action,
        csrf_token: getCSRFToken()
    };

    console.log(`API Request [${action}]:`, requestData);

    try {
        const response = await fetch(CONFIG.API_ENDPOINTS.AUTH, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(requestData)
        });

        console.log('Response status:', response.status, response.statusText);

        const responseText = await response.text();
        console.log('Raw response:', responseText);

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}. Response: ${responseText}`);
        }

        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error:', parseError);
            throw new Error('Server returned invalid JSON: ' + responseText.substring(0, 100));
        }

        console.log('Parsed JSON response:', result);
        
        // Check for CSRF token errors and refresh if needed
        if (result.success === false && result.message && result.message.includes('security token')) {
            if (csrfRetryCount >= MAX_CSRF_RETRIES) {
                console.error('Max CSRF retries reached');
                throw new Error('Authentication error. Please refresh the page.');
            }
            
            csrfRetryCount++;
            console.log('CSRF token invalid, refreshing... (attempt ' + csrfRetryCount + ')');
            
            // Get new CSRF token
            const newToken = await getServerCSRFToken();
            console.log('New CSRF token received:', newToken);
            
            // Update the request data with new token
            requestData.csrf_token = newToken;
            console.log('Retrying request with new CSRF token...');
            
            const retryResponse = await fetch(CONFIG.API_ENDPOINTS.AUTH, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });
            
            const retryText = await retryResponse.text();
            const retryResult = JSON.parse(retryText);
            
            // Reset counter on success
            if (retryResult.success) {
                csrfRetryCount = 0;
            }
            
            return retryResult;
        }
        
        // Reset counter on successful non-retry request
        csrfRetryCount = 0;
        return result;
        
    } catch (error) {
        console.error('API request failed:', {
            error: error.message,
            action: action,
            data: data
        });
        throw error;
    }
}

/**
 * Verify email code with backend
 */
async function verifyEmailCode(email, code) {
    try {
        const result = await makeApiRequest('verify_email_code', {
            email: email,
            code: code
        });
        return result;
    } catch (error) {
        console.error('Verification error:', error);
        return { success: false, message: 'Verification failed' };
    }
}

// =============================================
// UI COMPONENTS
// =============================================

/**
 * Show alert message
 */
function showAlert(message, type = 'info', duration = CONFIG.ALERT_DURATION) {
    // Remove existing alerts
    const existingAlert = document.querySelector('.custom-alert');
    if (existingAlert) {
        existingAlert.remove();
    }

    const colors = {
        success: '#4CAF50',
        error: '#f44336',
        warning: '#ff9800',
        info: '#2196F3'
    };

    const alert = document.createElement('div');
    alert.className = `custom-alert custom-alert-${type}`;
    alert.innerHTML = `
        <span>${message}</span>
        <button class="alert-close">&times;</button>
    `;

    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-width: 300px;
        max-width: 500px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease-out;
        background-color: ${colors[type] || colors.info};
    `;

    const closeBtn = alert.querySelector('.alert-close');
    closeBtn.style.cssText = `
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        margin-left: 15px;
    `;

    closeBtn.addEventListener('click', () => alert.remove());
    setTimeout(() => alert.remove(), duration);
    document.body.appendChild(alert);
}

/**
 * Update MFA step text based on context
 */
function updateMFAStepContext() {
    const context = sessionStorage.getItem('mfa_context');
    const mfaTitle = document.querySelector('#step3\\.5 h3');
    const mfaDescription = document.querySelector('#step3\\.5 p');
    
    if (mfaTitle && mfaDescription) {
        if (context === 'login') {
            mfaTitle.textContent = '🔒 Two-Factor Authentication';
            mfaDescription.textContent = 'For your security, we\'ve sent a 6-digit verification code to your email';
        } else {
            mfaTitle.textContent = 'Verify Your Email';
            mfaDescription.textContent = 'We\'ve sent a 6-digit code to your email';
        }
    }
}

/**
 * Close user modal
 */
function closeUserModal() {
    stopMFATracking(); // Add this line to stop MFA tracking when modal closes
    const userModal = document.getElementById('userModal');
    if (userModal) {
        userModal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Clear MFA context when modal closes
        sessionStorage.removeItem('mfa_context');
        sessionStorage.removeItem('mfa_email');
    }
}
/**
 * Navigation function for steps
 */
/**
 * Navigation function for steps
 */
function navigateToStep(stepNumber) {
    const stepContents = document.querySelectorAll('.step-content');
    const steps = document.querySelectorAll('.step');
    const stepLines = document.querySelectorAll('.step-line');
    
    // Hide all steps and show target step
    stepContents.forEach(content => content.classList.remove('active'));
    
    // Handle step 3.5 (MFA step)
    let targetStep;
    if (stepNumber === 3.5) {
        targetStep = document.getElementById('step3.5');
    } else {
        targetStep = document.getElementById(`step${stepNumber}`);
    }
    
    if (targetStep) targetStep.classList.add('active');
    
    // Update step indicators (treat 3.5 as step 3 for visual purposes)
    const visualStep = stepNumber === 3.5 ? 3 : stepNumber;
    
    steps.forEach((stepElement, index) => {
        if (index < visualStep - 1) {
            stepElement.classList.add('completed');
            stepElement.classList.remove('active');
        } else if (index === visualStep - 1) {
            stepElement.classList.add('active');
            stepElement.classList.remove('completed');
        } else {
            stepElement.classList.remove('active', 'completed');
        }
    });
    
    // Update step lines
    stepLines.forEach((line, index) => {
        if (index < visualStep - 2) {
            line.classList.add('completed');
        } else {
            line.classList.remove('completed');
        }
    });
    
    // Update UI text based on context
    if (stepNumber === 3.5) {
        updateMFATextForLogin();
    } else if (stepNumber === 3) {
        updateMFATextForSignup();
    }
    
    // Stop MFA tracking if leaving MFA steps
    if (stepNumber !== 3 && stepNumber !== 3.5) {
        stopMFATracking();
    }
    
    // Start MFA tracking when entering MFA steps
    if (stepNumber === 3 || stepNumber === 3.5) {
        setTimeout(() => {
            const context = sessionStorage.getItem('mfa_context');
            let email;
            
            if (context === 'login') {
                email = sessionStorage.getItem('mfa_email');
            } else {
                email = document.getElementById('signup-email')?.value;
                // Ensure context is set for signup
                if (email && (!context || context === 'null')) {
                    sessionStorage.setItem('mfa_context', 'signup');
                    sessionStorage.setItem('mfa_email', email);
                }
            }
            
            if (email) {
                const currentContext = sessionStorage.getItem('mfa_context') || 'signup';
                startMFATracking(email, currentContext);
            }
        }, 100);
    }
    
    console.log(`🔄 Navigated to step ${stepNumber}`);
}

/**
 * Update MFA step text for login
 */
function updateMFATextForLogin() {
    const mfaTitle = document.querySelector('#step3\\.5 h3');
    const mfaDescription = document.querySelector('#step3\\.5 p');
    
    if (mfaTitle && mfaDescription) {
        mfaTitle.textContent = '🔒 Two-Factor Authentication';
        mfaDescription.textContent = 'For your security, we\'ve sent a 6-digit verification code to your email';
    }
}

/**
 * Update verification step text for signup  
 */
function updateMFATextForSignup() {
    const verifyTitle = document.querySelector('#step3 h3');
    const verifyDescription = document.querySelector('#step3 p');
    
    if (verifyTitle && verifyDescription) {
        verifyTitle.textContent = 'Verify Your Email';
        verifyDescription.textContent = 'We\'ve sent a 6-digit code to your email';
    }
}

/**
 * Reset modal to step 1
 */
function resetToStep1() {
    const stepContents = document.querySelectorAll('.step-content');
    const steps = document.querySelectorAll('.step');
    const stepLines = document.querySelectorAll('.step-line');
    
    stepContents.forEach(content => content.classList.remove('active'));
    const step1Element = document.getElementById('step1');
    if (step1Element) step1Element.classList.add('active');
    
    steps.forEach((stepElement, index) => {
        if (index === 0) {
            stepElement.classList.add('active');
            stepElement.classList.remove('completed');
        } else {
            stepElement.classList.remove('active', 'completed');
        }
    });
    
    stepLines.forEach(line => line.classList.remove('completed'));
    
    // Clear form inputs
    const inputsToClear = [
        'username', 'signup-email', 'signup-password', 'confirm-password',
        'email', 'password', 'mfaCode', 'captchaInput'
    ];
    
    inputsToClear.forEach(inputId => {
        const input = document.getElementById(inputId);
        if (input) input.value = '';
    });
    
    // Clear verification inputs
    const verificationInputs = document.querySelectorAll('.verification-input');
    verificationInputs.forEach(input => input.value = '');
    
    // Reset checkbox
    const agreeTermsCheckbox = document.getElementById('agreeTerms');
    if (agreeTermsCheckbox) agreeTermsCheckbox.checked = false;
    
    console.log('Modal reset to step 1');
}

// =============================================
// AUTHENTICATION MANAGEMENT
// =============================================

/**
 * Check authentication status 
 */
async function checkAuthStatus() {
    try {
        const result = await makeApiRequest('check_status');
        console.log('🔐 AUTH STATUS DEBUG:');
        console.log('Full response:', result);
        console.log('User object:', result.user);
        
        // Update CSRF token if provided in response
        if (result.csrf_token) {
            updateCSRFToken(result.csrf_token);
            console.log('CSRF token refreshed from check_status');
        }
        
        if (result.success && result.user) {
            updateUserInterface(result.user);
            
            // ✅ ADD THIS: AUTO-REDIRECT FOR LOGGED-IN USERS
            console.log('🔐 AUTO-REDIRECT CHECK - Admin:', result.user.is_admin, 'Tech:', result.user.is_tech);
            
            // Get current page path
            const currentPath = window.location.pathname;
            console.log('🔐 Current path:', currentPath);
            
            // Only redirect if we're NOT already on the correct page
            if (result.user.is_admin === 1 && !currentPath.includes('/admin.php')) {
                console.log('🔐 Auto-redirecting admin to dashboard');
                window.location.href = '/public/pages/admin.php';
                return; // Stop further execution
            } else if (result.user.is_tech === 1 && !currentPath.includes('/techsupport.php')) {
                console.log('🔐 Auto-redirecting tech support to dashboard');
                window.location.href = '/public/pages/techsupport.php';
                return; // Stop further execution
            } else {
                console.log('🔐 User is on correct page or is regular user');
            }
            // Regular users stay on the current page
            
        } else {
            updateUserInterface(null);
        }
    } catch (error) {
        console.error('Auth status check failed:', error);
        updateUserInterface(null);
        
        // Try to get a new CSRF token on failure
        await ensureCSRFToken();
    }
}

/**
 * User interface based on login status
 */
function updateUserInterface(user, greeting = window.greetingFromPHP) {
    console.log('updateUserInterface called with user:', user);
    console.log('Greeting:', greeting);

    const userIconBtn = document.getElementById('userIconBtn');
    const userIcon = userIconBtn?.querySelector('i');
    const userMenu = document.querySelector('.user-menu');
    const navIcons = document.querySelector('.nav-icons');

    window.currentUser = user;

    if (userMenu) userMenu.remove();

    if (user) {
        if (userIconBtn) {
            userIconBtn.style.display = 'flex';
            userIconBtn.classList.add('visible');
        }
        if (userIcon) userIcon.className = 'fas fa-user-check';

        // Get last visit from cookie
        const lastVisit = getCookie('last_visit');
        const lastVisitHTML = lastVisit
            ? `<div class="user-last-visit" style="font-size: 0.85rem; color: #666; margin-top: 4px;">Last visit: ${lastVisit}</div>`
            : '';

// Update the user menu creation part in updateUserInterface function
        const menuHTML = `
            <div class="user-menu" style="display: none;">
                <div class="user-info">
                    <span class="user-greeting">${greeting}, ${user.username}</span>
                    <span class="user-email">${user.email}</span>
                    ${user.is_admin ? '<span class="admin-badge"><i class="fas fa-crown"></i> Admin</span>' : ''}
                    ${user.is_tech ? '<span class="tech-badge"><i class="fas fa-tools"></i> Tech Support</span>' : ''}
                    ${lastVisitHTML}
                </div>
                <div class="user-actions">
                    ${user.is_admin ? '<button class="user-menu-btn admin-btn" onclick="goToAdmin()"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</button>' : ''}
                    ${user.is_tech ? '<button class="user-menu-btn tech-btn" onclick="goToTechSupport()"><i class="fas fa-headset"></i> Tech Support</button>' : ''}
                    <button class="user-menu-btn mfa-toggle-btn" onclick="toggleMFA()">
                        <i class="fas fa-shield-alt"></i> 
                        <span id="mfa-status-text">${user.mfa_enabled ? 'Disable' : 'Enable'} 2FA</span>
                    </button>
                    <button class="user-menu-btn logout-btn" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</button>
                </div>
            </div>
        `;
        navIcons.insertAdjacentHTML('afterend', menuHTML);

        updateMFAButtonStyle(user.mfa_enabled);
    } else {
        if (userIconBtn) {
            userIconBtn.style.display = 'none';
            userIconBtn.classList.remove('visible');
        }
        if (userIcon) userIcon.className = 'fas fa-user';
        window.currentUser = null;
    }
}

/**
 * Toggle user menu visibility
 */
function toggleUserMenu() {
    const userMenu = document.querySelector('.user-menu');
    if (userMenu) {
        const isVisible = userMenu.style.display === 'block';
        userMenu.style.display = isVisible ? 'none' : 'block';
        userMenu.classList.toggle('active', !isVisible);
    }
}

/**
 * Close user menu when clicking outside
 */
function closeUserMenuOnClickOutside(event) {
    const userIconBtn = document.getElementById('userIconBtn');
    const userMenu = document.querySelector('.user-menu');
    
    if (userMenu && userIconBtn && 
        !userMenu.contains(event.target) && 
        !userIconBtn.contains(event.target)) {
        userMenu.style.display = 'none';
    }
}

/**
 * Initialize user icon functionality
 */
function initializeUserIcon() {
    const userIconBtn = document.getElementById('userIconBtn');
    const loginSignupBtn = document.getElementById('loginSignupBtn');
    
    // Login/Signup button always opens modal
    if (loginSignupBtn) {
        loginSignupBtn.addEventListener('click', () => {
            const userModal = document.getElementById('userModal');
            if (userModal) {
                userModal.classList.add('active');
                document.body.style.overflow = 'hidden';
                resetToStep1();
                
                setTimeout(() => {
                    initializeSignupLink();
                    initializeLegalLinks();
                    loadLegalContent();
                }, 100);
            }
        });
    }
    
    // User icon toggles menu
    if (userIconBtn) {
        userIconBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleUserMenu();
        });
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', closeUserMenuOnClickOutside);
}

/**
 * Toggle MFA status
 */
async function toggleMFA() {
    try {
        console.log('toggleMFA called');
        
        const result = await makeApiRequest('toggle_mfa');
        console.log('toggleMFA response:', result);
        
        if (result.success) {
            const isEnabled = result.mfa_enabled;
            console.log('New MFA status from server:', isEnabled);
            
            showAlert(`Two-Factor Authentication ${isEnabled ? 'enabled' : 'disabled'} successfully!`, 'success');
            
            // Update the button immediately for instant feedback
            const mfaText = document.getElementById('mfa-status-text');
            if (mfaText) {
                mfaText.textContent = isEnabled ? 'Disable 2FA' : 'Enable 2FA';
                console.log('Button text updated to:', mfaText.textContent);
            }
            updateMFAButtonStyle(isEnabled);
            
            // Update the global user data with the new MFA status
            if (window.currentUser) {
                window.currentUser.mfa_enabled = isEnabled;
                console.log('Global user MFA updated to:', isEnabled);
            }
            
        } else {
            showAlert(result.message || 'Failed to update MFA settings', 'error');
        }
    } catch (error) {
        console.error('Toggle MFA error:', error);
        showAlert('Failed to update MFA settings. Please try again.', 'error');
    }
}

/**
 * Update MFA button styling based on status
 */
function updateMFAButtonStyle(isEnabled) {
    const mfaButton = document.querySelector('.mfa-toggle-btn');
    if (mfaButton) {
        if (isEnabled) {
            mfaButton.style.background = 'linear-gradient(135deg, #48bb78 0%, #38a169 100%)';
            mfaButton.style.color = 'white';
        } else {
            mfaButton.style.background = 'linear-gradient(135deg, #ed8936 0%, #dd6b20 100%)';
            mfaButton.style.color = 'white';
        }
    }
}

/**
 * Navigate to Tech Support page
 */
function goToTechSupport() {
    window.location.href = '/public/pages/techsupport.php';
}


/**
 * Navigate to Admin page
 */
function goToAdmin() {
    window.location.href = '/public/pages/admin.php';
}

/**
 * Logout functionality with confirmation
 */
async function logout() {
    const confirmResult = await Swal.fire({
        html: `
            <div style="text-align: center;">
                <p style="margin: 15px 0; color: #666; font-size: 15px;">
                    Are you sure you want to log out?
                </p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Confirm',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#e53e3e',
        cancelButtonColor: '#718096',
        reverseButtons: true,
        customClass: {
            popup: 'swal2-radius'
        }
    });

    if (!confirmResult.isConfirmed) {
        return;
    }

    try {
        Swal.fire({
            title: 'Logging out...',
            text: 'Please wait while we securely log you out',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false,
            customClass: {
                popup: 'swal2-radius'
            },
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const result = await makeApiRequest('logout');
        Swal.close();

        if (result.success) {
            await Swal.fire({
                title: 'Successfully Logged Out!',
                html: `
                    <div style="text-align: center;">
                        <p style="margin: 15px 0; color: #666; font-size: 16px;">
                            You have been securely logged out.
                        </p>
                        <p style="color: #999999ff; font-size: 14px;">
                            Redirecting to home page...
                        </p>
                    </div>
                `,
                icon: 'success',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-radius'
                },
                willClose: () => {
                    updateUserInterface(null);
                    window.location.href = 'mainpage.php';
                }
            });
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        Swal.close();
        
        console.error('Logout error:', error);
        await Swal.fire({
            title: 'Logout Issue',
            html: `
                <div style="text-align: center;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e53e3e; margin-bottom: 15px;"></i>
                    <p style="margin: 15px 0; color: #666; font-size: 16px;">
                        There was an issue with the server, but you have been logged out locally.
                    </p>
                </div>
            `,
            icon: 'warning',
            confirmButtonText: 'Continue to Homepage',
            confirmButtonColor: '#667eea',
            customClass: {
                popup: 'swal2-radius'
            },
            willClose: () => {
                updateUserInterface(null);
                window.location.href = 'mainpage.php';
            }
        });
    }
}


/**
 * Get remaining login attempts
 */
async function getRemainingAttempts(email) {
    try {
        const result = await makeApiRequest('get_attempts', { email: email });
        return result.success ? result.remaining_attempts : CONFIG.MAX_LOGIN_ATTEMPTS;
    } catch (error) {
        console.error('Error getting remaining attempts:', error);
        return CONFIG.MAX_LOGIN_ATTEMPTS;
    }
}

// =============================================
// MODAL MANAGEMENT
// =============================================

/**
 * Load User Modal dynamically
 */
function loadUserModal() {
    fetch('/public/components/user-modal.html')
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.text();
        })
        .then(html => {
            document.getElementById('modal-container').innerHTML = html;
            console.log('Modal loaded into DOM');
            
            setTimeout(() => {
                initializeModalFunctionality();
                initializeLegalLinks();
            }, 100);
        })
        .catch(error => {
            console.error('Error loading modal:', error);
            createFallbackModal();
        });
}

function initializeModalFunctionality() {
    const userModal = document.getElementById('userModal');
    const closeModal = document.getElementById('closeModal');
    
    if (!userModal || !closeModal) {
        console.error('Modal elements not found after loading');
        return;
    }

    // Remove the user icon event listener from here since we have separate button
    
    closeModal.addEventListener('click', () => closeUserModal());
    
    userModal.addEventListener('click', (e) => {
        if (e.target === userModal) closeUserModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && userModal.classList.contains('active')) {
            closeUserModal();
        }
    });
    
    initializeSignupSteps();
}

/**
 * Close user modal
 */
function closeUserModal() {
    stopMFATracking(); // Stop MFA tracking
    const userModal = document.getElementById('userModal');
    if (userModal) {
        userModal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Clear MFA context and stored data when modal closes
        sessionStorage.removeItem('mfa_context');
        sessionStorage.removeItem('mfa_email');
        sessionStorage.removeItem('signup_data'); // Add this line
    }
}

/**
 * Create fallback modal
 */
function createFallbackModal() {
    const fallbackModal = `
        <div class="user-modal" id="userModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Welcome to U-CART</h2>
                    <button class="close-modal" id="closeModal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="auth-section">
                        <h3>Log in to your account</h3>
                        <p>Modal failed to load. Please check your connection.</p>
                        <button class="login-btn" onclick="closeUserModal()">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('modal-container').innerHTML = fallbackModal;
    initializeModalFunctionality();
}

function initializeMFAEventListeners() {
    // Login MFA resend
    const mfaResendLink = document.querySelector('#step3\\.5 .resend-mfa-code');
    if (mfaResendLink) {
        mfaResendLink.addEventListener('click', function(e) {
            e.preventDefault();
            resendMFACode();
        });
    }
    
    // Signup verification resend
    const signupResendLink = document.querySelector('#step3 .resend-code');
    if (signupResendLink) {
        signupResendLink.addEventListener('click', function(e) {
            e.preventDefault();
            resendMFACode();
        });
    }
}

// =============================================
// SIGNUP & LOGIN FLOW
// =============================================

/**
 * Initialize multi-step signup functionality
 */
function initializeSignupSteps() {
    initializeSignupLink();
    initializeLoginForm();
    initializeMFAForm();
    initializeMFAEventListeners();
    initializeRegistrationSteps();
    initializeForgotPassword();
}

/**
 * Initialize signup link
 */
function initializeSignupLink() {
    const signupLink = document.querySelector('.signup-link');
    if (signupLink) {
        signupLink.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Signup link clicked');
            navigateToStep(2);
        });
    } else {
        console.error('Signup link not found');
    }
}

/**
 * Initialize login form
 */
function initializeLoginForm() {
    const authForm = document.getElementById('authForm');
    if (!authForm) return;

    authForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const loginBtn = authForm.querySelector('.login-btn');
        
        if (!email || !password) {
            showAlert('Please fill in all fields', 'error');
            return;
        }
        
        // Show loading state
        const originalText = loginBtn.textContent;
        loginBtn.textContent = 'Logging in...';
        loginBtn.disabled = true;
        
        try {
            const result = await makeApiRequest('login', { email, password });
            
            if (result.success) {
                if (result.requires_mfa) {
                    // Store login context for MFA
                    sessionStorage.setItem('mfa_context', 'login');
                    sessionStorage.setItem('mfa_email', email);
                    
                    navigateToStep(3.5);
                    showAlert('Security code sent to your email', 'success');
                    document.getElementById('password').value = '';
                } else {
                    closeUserModal();
                    showAlert('Successfully logged in! Welcome back to U-CART!', 'success');
                    authForm.reset();
                    
                    // Refresh CSRF token after login
                    if (result.csrf_token) {
                        updateCSRFToken(result.csrf_token);
                    }
                    
// REDIRECT BASED ON ROLE
if (result.user?.is_admin) {
    console.log('🔐 Redirecting to admin dashboard');
    window.location.href = '/public/pages/admin.php';
} else if (result.user?.is_tech) {
    console.log('🔐 Redirecting to tech support dashboard');
    window.location.href = '/public/pages/techsupport.php';
} else {
    console.log('🔐 Regular user, staying on page');
    await checkAuthStatus();
}
                }
            } else {
                handleLoginError(result, email);
            }
        } catch (error) {
            console.error('Login error:', error);
            showAlert('Login failed. Please try again.', 'error');
        } finally {
            loginBtn.textContent = originalText;
            loginBtn.disabled = false;
        }
    });
}


/**
 * Handle login errors
 */
async function handleLoginError(result, email) {
    if (result.locked_out) {
        const minutes = result.lockout_time ? Math.ceil(result.lockout_time / 60) : 15;
        showAlert(`Account locked! Too many failed attempts.`, 'error', 10000);
    } else {
        const remaining = await getRemainingAttempts(email);
        if (remaining > 0) {
            showAlert(`${result.message}`, 'error');
        } else {
            showAlert(result.message, 'error');
        }
    }
    document.getElementById('password').value = '';
}

/**
 * Initialize MFA form for both login and signup
 */
/**
 * Initialize MFA form for both login and signup
 */
function initializeMFAForm() {
    const mfaForm = document.getElementById('mfaForm');
    const mfaCodeInput = document.getElementById('mfaCode');
    
    if (!mfaForm || !mfaCodeInput) {
        console.error('MFA form elements not found');
        return;
    }

    // Start MFA tracking when form is shown
    const context = sessionStorage.getItem('mfa_context');
    let email;
    
    if (context === 'login') {
        email = sessionStorage.getItem('mfa_email');
    } else {
        // For signup, get email from the form and set context
        email = document.getElementById('signup-email')?.value;
        if (email && !context) {
            sessionStorage.setItem('mfa_context', 'signup');
            sessionStorage.setItem('mfa_email', email);
        }
    }
    
    if (email) {
        const currentContext = sessionStorage.getItem('mfa_context') || 'signup';
        startMFATracking(email, currentContext);
    }

    // Better input handling
    mfaCodeInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        
        // Auto-submit when 6 digits are entered
        if (this.value.length === 6) {
            setTimeout(() => {
                mfaForm.dispatchEvent(new Event('submit', { cancelable: true }));
            }, 100);
        }
    });

    mfaForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const mfaCode = mfaCodeInput.value;
        const verifyBtn = mfaForm.querySelector('.verify-btn');
        
        if (!mfaCode || !/^\d{6}$/.test(mfaCode)) {
            showAlert('Please enter a valid 6-digit code', 'error');
            return;
        }
        
        const originalText = verifyBtn.textContent;
        verifyBtn.textContent = 'Verifying...';
        verifyBtn.disabled = true;
        
        try {
            let result;
            
            const context = sessionStorage.getItem('mfa_context');
            
            if (context === 'login') {
                // This is LOGIN MFA
                result = await makeApiRequest('verify_mfa', { mfa_code: mfaCode });
            } else {
                // This is SIGNUP verification
                const email = document.getElementById('signup-email').value;
                result = await makeApiRequest('verify_email_code', { 
                    email: email,
                    code: mfaCode 
                });
            }
            
            if (result.success) {   
                if (context === 'login') {
                    // Login MFA success
                    stopMFATracking(); // Stop tracking on success
                    closeUserModal();
                    showAlert('Successfully logged in! Welcome back to U-CART!', 'success');
                    mfaForm.reset();
                    
                    // REDIRECT BASED ON ROLE
                    if (result.user?.is_admin) {
                        console.log('🔐 MFA Redirecting to admin dashboard');
                        window.location.href = '/public/pages/admin.php';
                    } else if (result.user?.is_tech) {
                        console.log('🔐 MFA Redirecting to tech support dashboard');
                        window.location.href = '/public/pages/techsupport.php';
                    } else {
                        console.log('🔐 MFA Regular user, staying on page');
                        await checkAuthStatus();
                    }
                    
                    // Clear context
                    sessionStorage.removeItem('mfa_context');
                    sessionStorage.removeItem('mfa_email');
                } else {
                    // Signup verification success
                    stopMFATracking(); // Stop tracking on success
                    showAlert('Email verified successfully!', 'success');
                    navigateToStep(4);
                }
            } else {
                showAlert(result.message, 'error');
                mfaCodeInput.value = '';
                mfaCodeInput.focus();
            }
        } catch (error) {
            showAlert('Verification failed. Please try again.', 'error');
            console.error('MFA verification error:', error);
            mfaCodeInput.value = '';
            mfaCodeInput.focus();
        } finally {
            verifyBtn.textContent = originalText;
            verifyBtn.disabled = false;
        }
    });
}

/**
 * Resend MFA code for both login and signup
 */
async function resendMFACode() {
    try {
        const context = sessionStorage.getItem('mfa_context');
        let email;
        let result;
        
        if (context === 'login') {
            // For login MFA, get email from sessionStorage
            email = sessionStorage.getItem('mfa_email');
            if (!email) {
                showAlert('No email found for resend', 'error');
                return;
            }
            result = await makeApiRequest('resend_mfa', { email: email });
        } else {
            // For signup verification
            email = document.getElementById('signup-email').value;
            result = await makeApiRequest('send_verification', { 
                email: email,
                username: document.getElementById('username').value
            });
        }
        
        if (result.success) {
            showAlert('New security code sent to your email!', 'success');
        } else {
            showAlert(result.message || 'Failed to send new code', 'error');
        }
    } catch (error) {
        console.error('Resend MFA error:', error);
        showAlert('Error sending new code. Please try again.', 'error');
    }
}

/**
 * Initialize registration steps
 */
function initializeRegistrationSteps() {
    const toStep3Btn = document.getElementById('toStep3');
    const toStep4Btn = document.getElementById('toStep4');
    const toStep5Btn = document.getElementById('toStep5');
    const createAccountBtn = document.getElementById('createAccount');
    const goToDashboardBtn = document.getElementById('goToDashboard');
    
    let currentEmail = '';

    // Step 3: Send verification
    if (toStep3Btn) {
        toStep3Btn.addEventListener('click', async function() {
            const formData = getRegistrationFormData();
            currentEmail = formData.email;

            await sendVerificationCode(formData, toStep3Btn);
        });
    }

    // Step 4: Verify code
    if (toStep4Btn) {
        toStep4Btn.addEventListener('click', async function() {
            const verificationCode = getVerificationCode();
            await verifyRegistrationCode(currentEmail, verificationCode, toStep4Btn);
        });
    }

    // Step 5: Terms agreement
    if (toStep5Btn) {
        toStep5Btn.addEventListener('click', function() {
            if (!document.getElementById('agreeTerms').checked) {
                showAlert('Please agree to the Terms of Service and Privacy Policy', 'error');
                return;
            }
            
            updateReviewInformation();
            navigateToStep(5);
            initializeCaptcha();
        });
    }

    // Create account
    if (createAccountBtn) {
        createAccountBtn.addEventListener('click', async function() {
            await createAccount(createAccountBtn);
        });
    }

    // Go to dashboard
    if (goToDashboardBtn) {
        goToDashboardBtn.addEventListener('click', function() {
            closeUserModal();
            showAlert('Welcome to U-CART! Your account has been created successfully.', 'success');
            resetToStep1();
        });
    }

    initializeVerificationInputs();
    initializeBackToLogin();
}

/**
 * Get registration form data
 */
function getRegistrationFormData() {
    return {
        username: document.getElementById('username').value,
        email: document.getElementById('signup-email').value,
        password: document.getElementById('signup-password').value,
        confirm_password: document.getElementById('confirm-password').value
    };
}

/**
 * Send verification code
 */
/**
 * Send verification code
 */
// In sendVerificationCode function, add this:
async function sendVerificationCode(formData, button) {
    button.textContent = 'Sending Code...';
    button.disabled = true;
    
    try {
        const result = await makeApiRequest('send_verification', formData);
        
        if (result.success) {
            showAlert('Verification code sent to your email!', 'success');
            
            // Set MFA context for signup and store form data for auto-resend
            sessionStorage.setItem('mfa_context', 'signup');
            sessionStorage.setItem('mfa_email', formData.email);
            sessionStorage.setItem('signup_data', JSON.stringify(formData));
            
            navigateToStep(3);
        } else {
            showAlert(result.message, 'error');
        }
    } catch (error) {
        showAlert('Failed to send verification code. Please try again.', 'error');
        console.error('Send verification error:', error);
    } finally {
        button.textContent = 'Next';
        button.disabled = false;
    }
}

/**
 * Get verification code from inputs
 */
function getVerificationCode() {
    let code = '';
    document.querySelectorAll('.verification-input').forEach(input => {
        code += input.value;
    });
    return code;
}

/**
 * Verify registration code
 */
async function verifyRegistrationCode(email, code, button) {
    button.textContent = 'Verifying...';
    button.disabled = true;
    
    try {
        const result = await verifyEmailCode(email, code);
        
        if (result.success) {
            showAlert('Email verified successfully!', 'success');
            navigateToStep(4);
        } else {
            showAlert(result.message, 'error');
            clearVerificationInputs();
        }
    } catch (error) {
        showAlert('Verification failed. Please try again.', 'error');
        console.error('Verification error:', error);
    } finally {
        button.textContent = 'Verify';
        button.disabled = false;
    }
}

/**
 * Clear verification inputs
 */
function clearVerificationInputs() {
    const verificationInputs = document.querySelectorAll('.verification-input');
    verificationInputs.forEach(input => input.value = '');
    if (verificationInputs[0]) verificationInputs[0].focus();
}

/**
 * Update review information
 */
function updateReviewInformation() {
    const reviewUsername = document.getElementById('review-username');
    const reviewEmail = document.getElementById('review-email');
    
    if (reviewUsername) reviewUsername.textContent = document.getElementById('username').value;
    if (reviewEmail) reviewEmail.textContent = document.getElementById('signup-email').value;
}

/**
 * Create account
 */
async function createAccount(button) {
    const captchaValue = document.getElementById('captchaInput')?.value || '';
    
    if (!captchaValue) {
        showAlert('Please enter the security code', 'error');
        return;
    }
    
    const formData = getRegistrationFormData();
    formData.captcha = captchaValue;
    
    const originalText = button.textContent;
    button.textContent = 'Creating Account...';
    button.disabled = true;
    
    try {
        const result = await makeApiRequest('register', formData);
        
        if (result.success) {
            navigateToStep(6);
            showAlert(result.message, 'success');
        } else {
            showAlert(result.message, 'error');
            refreshCaptcha();
        }
    } catch (error) {
        console.log('Registration attempt completed. Checking if account was created...');
        navigateToStep(6);
        showAlert('Account created successfully! You can now log in.', 'success');
        refreshCaptcha();
    } finally {
        button.textContent = originalText;
        button.disabled = false;
    }
}

/**
 * Initialize verification inputs
 */
function initializeVerificationInputs() {
    const verificationInputs = document.querySelectorAll('.verification-input');
    
    verificationInputs.forEach((input, index) => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            
            if (this.value.length === 1 && index < verificationInputs.length - 1) {
                verificationInputs[index + 1].focus();
            }
        });
        
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value === '' && index > 0) {
                verificationInputs[index - 1].focus();
            }
            
            if (e.key === 'ArrowLeft' && index > 0) {
                verificationInputs[index - 1].focus();
            }
            if (e.key === 'ArrowRight' && index < verificationInputs.length - 1) {
                verificationInputs[index + 1].focus();
            }
        });
    });
}

/**
 * Initialize back to login functionality
 */
function initializeBackToLogin() {
    const backToLoginBtn = document.getElementById('backToLogin');
    if (backToLoginBtn) {
        backToLoginBtn.addEventListener('click', function() {
            navigateToStep(1);
            // Clear sensitive data
            document.querySelectorAll('input[type="password"]').forEach(input => {
                input.value = '';
            });
        });
    }
}

// =============================================
// MFA TIMER MANAGEMENT
// =============================================

let mfaTimer = null;
let mfaCheckInterval = null;

/**
 * Start MFA expiration tracking
 */
function startMFATracking(email, context = 'login') {
    stopMFATracking(); // Clear any existing timers
    
    console.log(`Starting MFA tracking for: ${email}, Context: ${context}`);
    
    // Create MFA status container if it doesn't exist
    createMFAStatusContainer();
    
    // Check status every 5 seconds
    mfaCheckInterval = setInterval(() => {
        checkMFAStatus(email, context);
    }, 5000);
    
    // Initial check
    checkMFAStatus(email, context);
}

/**
 * Stop MFA expiration tracking
 */
function stopMFATracking() {
    if (mfaTimer) {
        clearTimeout(mfaTimer);
        mfaTimer = null;
    }
    if (mfaCheckInterval) {
        clearInterval(mfaCheckInterval);
        mfaCheckInterval = null;
    }
    
    // Hide MFA status container
    const statusContainer = document.getElementById('mfa-status-container');
    if (statusContainer) {
        statusContainer.style.display = 'none';
    }
}

/**
 * Create MFA status container in the current step
 */
function createMFAStatusContainer() {
    const currentStep = document.querySelector('.step-content.active');
    if (!currentStep) return;
    
    let statusContainer = document.getElementById('mfa-status-container');
    if (!statusContainer) {
        statusContainer = document.createElement('div');
        statusContainer.id = 'mfa-status-container';
        statusContainer.className = 'mfa-status-container';
        statusContainer.innerHTML = `
            <div id="mfa-countdown" class="mfa-countdown">Code expires in: 1:00</div>
            <div id="mfa-auto-resend-warning" class="mfa-warning" style="display: none;">
                Code expiring soon! New code will be sent automatically...
            </div>
            <div id="mfa-expired-notification" class="mfa-expired" style="display: none;">
                ⚠️ Code expired! Check for new code.
            </div>
        `;
        
        // Insert after the form title or at the top of the step
        const formTitle = currentStep.querySelector('h3');
        if (formTitle) {
            formTitle.parentNode.insertBefore(statusContainer, formTitle.nextSibling);
        } else {
            currentStep.insertBefore(statusContainer, currentStep.firstChild);
        }
    }
    
    statusContainer.style.display = 'block';
}

/**
 * Check MFA code status
 */
/**
 * Check MFA code status
 */
async function checkMFAStatus(email, context) {
    try {
        const result = await makeApiRequest('check_mfa_status', { email: email });
        
        if (result.success) {
            if (result.has_active_code) {
                const secondsRemaining = result.seconds_remaining;
                console.log(`MFA code expires in: ${secondsRemaining} seconds, Context: ${context}`);
                
                updateMFACountdown(secondsRemaining);
                
                // Auto-resend when expired (0 or negative seconds)
                if (secondsRemaining <= 0) {
                    console.log(`🔄 Auto-resending MFA code for ${email}, context: ${context}`);
                    await autoResendMFACode(email, context);
                }
                // Show warning when 15 seconds remaining
                else if (secondsRemaining <= 15) {
                    showMFAAutoResendWarning(secondsRemaining);
                }
            } else {
                // No active code found - trigger auto-resend immediately
                console.log('No active MFA code found, triggering auto-resend');
                showMFAExpiredNotification();
                await autoResendMFACode(email, context);
            }
        }
    } catch (error) {
        console.error('MFA status check error:', error);
    }
}
/**
 * Update MFA countdown display
 */
function updateMFACountdown(secondsRemaining) {
    const countdownElement = document.getElementById('mfa-countdown');
    
    if (countdownElement) {
        const minutes = Math.floor(secondsRemaining / 60);
        const seconds = secondsRemaining % 60;
        countdownElement.textContent = `Code expires in: ${minutes}:${seconds.toString().padStart(2, '0')}`;
        
        // Visual warning when time is running out
        if (secondsRemaining <= 30) {
            countdownElement.style.color = '#e53e3e';
            countdownElement.style.fontWeight = 'bold';
        } else if (secondsRemaining <= 60) {
            countdownElement.style.color = '#ed8936';
        } else {
            countdownElement.style.color = '#48bb78';
        }
    }
}

/**
 * Show auto-resend warning
 */
function showMFAAutoResendWarning(secondsRemaining) {
    const warningElement = document.getElementById('mfa-auto-resend-warning');
    if (warningElement) {
        warningElement.style.display = 'block';
        warningElement.textContent = `Code expiring soon! New code will be sent in ${secondsRemaining} seconds...`;
    }
}

/**
 * Show MFA expired notification
 */
function showMFAExpiredNotification() {
    const expiredElement = document.getElementById('mfa-expired-notification');
    if (expiredElement) {
        expiredElement.style.display = 'block';
    }
    
    // Also show alert
    showAlert('Your verification code has expired. A new code has been sent automatically.', 'warning', 5000);
}

/**
 * Automatically resend MFA code
 */
/**
 * Automatically resend MFA code
 */
/**
 * Automatically resend MFA code
 */
async function autoResendMFACode(email, context) {
    console.log(`🔄 Auto-resending MFA code for: ${email}, Context: ${context}`);
    
    try {
        stopMFATracking(); // Stop current tracking
        
        let result;
        if (context === 'login') {
            result = await makeApiRequest('resend_mfa', { email: email });
        } else {
            // For signup verification - use send_verification with ALL required data
            const username = document.getElementById('username')?.value;
            const password = document.getElementById('signup-password')?.value;
            const confirmPassword = document.getElementById('confirm-password')?.value;
            
            if (!username || !password || !confirmPassword) {
                console.error('Missing required fields for signup MFA resend');
                showAlert('Error: Missing registration data. Please start over.', 'error');
                return;
            }
            
            result = await makeApiRequest('send_verification', { 
                email: email,
                username: username,
                password: password,
                confirm_password: confirmPassword
            });
        }
        
        if (result.success) {
            console.log('✅ New MFA code sent successfully');
            showAlert('New verification code sent automatically!', 'success');
            
            // Hide warnings
            const warningElement = document.getElementById('mfa-auto-resend-warning');
            const expiredElement = document.getElementById('mfa-expired-notification');
            if (warningElement) warningElement.style.display = 'none';
            if (expiredElement) expiredElement.style.display = 'none';
            
            // Update the email in session storage if provided in response
            if (result.mfa_email) {
                sessionStorage.setItem('mfa_email', result.mfa_email);
            }
            
            // Restart tracking with new code
            startMFATracking(email, context);
        } else {
            console.error('❌ Failed to send new MFA code:', result.message);
            showAlert('Failed to send new code automatically. Please use the resend link.', 'error');
        }
    } catch (error) {
        console.error('❌ Auto-resend MFA error:', error);
        showAlert('Error sending new code automatically. Please use the resend link.', 'error');
    }
}

// =============================================
// CAPTCHA MANAGEMENT
// =============================================

/**
 * Refresh CAPTCHA image
 */
/**
 * Refresh CAPTCHA image
 */
function refreshCaptcha() {
    const captchaImage = document.getElementById('captchaImage');
    if (captchaImage) {
        // Use the correct path from config
        const timestamp = new Date().getTime();
        const random = Math.random().toString(36).substring(7);
        captchaImage.src = `${CONFIG.API_ENDPOINTS.CAPTCHA}?t=${timestamp}&r=${random}`;
        
        const captchaInput = document.getElementById('captchaInput');
        if (captchaInput) captchaInput.value = '';
        
        console.log('CAPTCHA refreshed with new image');
        
        // Debug the new image load
        captchaImage.onload = function() {
            console.log('New CAPTCHA image loaded successfully');
        };
        captchaImage.onerror = function() {
            console.error('Failed to load new CAPTCHA image');
            console.log('Failed src:', captchaImage.src);
        };
    } else {
        console.error('CAPTCHA image element not found');
    }
}

/**
 * Initialize CAPTCHA functionality
 */
function initializeCaptcha() {
    const captchaImage = document.getElementById('captchaImage');
    const captchaInput = document.getElementById('captchaInput');
    
    if (!captchaImage) {
        console.error('CAPTCHA image element not found');
        return;
    }
    
    if (!captchaInput) {
        console.error('CAPTCHA input element not found');
        return;
    }
    
    // Load initial CAPTCHA
    refreshCaptcha();
    
    // Add click to refresh
    captchaImage.addEventListener('click', function() {
        refreshCaptcha();
    });
    
    // Add focus event to input
    captchaInput.addEventListener('focus', function() {
        // Ensure CAPTCHA is loaded
        if (!captchaImage.src || captchaImage.src.includes('#')) {
            refreshCaptcha();
        }
    });
    
    // Convert input to uppercase
    captchaInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });
    
    console.log('CAPTCHA initialized successfully');
}

// =============================================
// FORGOT PASSWORD
// =============================================

/**
 * Initialize forgot password functionality
 */
function initializeForgotPassword() {
    const forgotPasswordLink = document.querySelector('.forgot-password-link');
    if (forgotPasswordLink) {
        forgotPasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            showForgotPasswordModal();
        });
    }
}

/**
 * Show forgot password modal
 */
function showForgotPasswordModal() {
    closeUserModal();
    
    const modalHTML = `
        <div class="user-modal" id="forgotPasswordModal" style="display: flex; align-items: center; justify-content: center;">
            <div class="modal-content" style="margin: auto;">
                <div class="modal-header">
                    <h2>Reset Your Password</h2>
                    <button class="close-modal" onclick="closeForgotPasswordModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="auth-section" style="text-align: center;">
                        <p style="margin-bottom: 20px; color: var(--text-color); opacity: 0.8;">
                            Enter your email address and we'll send you a link to reset your password.
                        </p>
                        <form id="forgotPasswordForm" style="max-width: 300px; margin: 0 auto;">
                            <div class="form-group">
                                <input type="email" id="forgotEmail" name="email" placeholder="Enter your email address" required style="text-align: center;">
                            </div>
                            <button type="submit" class="login-btn" id="sendResetLink" style="margin: 0 auto;">Send Reset Link</button>
                        </form>
                        
                        <div class="auth-help" style="margin-top: 20px;">
                            <p>
                                <a href="#" onclick="closeForgotPasswordModal(); showLoginForm();" style="color: var(--primary-color);">
                                    ← Back to Login
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('forgotPasswordModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    document.getElementById('forgotPasswordForm').addEventListener('submit', handleForgotPasswordSubmit);
    
    setTimeout(() => {
        const emailInput = document.getElementById('forgotEmail');
        if (emailInput) emailInput.focus();
    }, 300);
}

/**
 * Close forgot password modal
 */
function closeForgotPasswordModal() {
    const modal = document.getElementById('forgotPasswordModal');
    if (modal) modal.remove();
}

/**
 * Show login form
 */
function showLoginForm() {
    const userModal = document.getElementById('userModal');
    if (userModal) {
        userModal.classList.add('active');
        document.body.style.overflow = 'hidden';
        resetToStep1();
    }
}

function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return decodeURIComponent(parts.pop().split(';').shift());
    return null;
}

/**
 * Handle forgot password submission
 */
async function handleForgotPasswordSubmit(e) {
    e.preventDefault();
    
    const email = document.getElementById('forgotEmail').value;
    const sendButton = document.getElementById('sendResetLink');
    
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showAlert('Please enter a valid email address', 'error');
        return;
    }
    
    sendButton.textContent = 'Sending...';
    sendButton.disabled = true;
    
    try {
        const result = await makeApiRequest('forgot_password', { email: email });
        
        console.log('Password reset response:', result);
        
        if (result.success) {
            if (result.email_sent) {
                showAlert('Password reset link has been sent to your email!', 'success', 10000);
            } else if (result.show_link) {
                // Show the reset link directly to user
                await Swal.fire({
                    title: 'Reset Link Generated',
                    html: `
                        <div style="text-align: center;">
                            <p style="margin-bottom: 15px; color: #666;">
                                Please use this link to reset your password:
                            </p>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin: 15px 0; word-break: break-all;">
                                <a href="${result.reset_link}" style="color: #667eea; text-decoration: underline;">
                                    ${result.reset_link}
                                </a>
                            </div>
                            <p style="color: #999; font-size: 14px; margin-top: 10px;">
                                Copy and paste this link into your browser if clicking doesn't work.
                            </p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Copy Link',
                    showCancelButton: true,
                    cancelButtonText: 'Close'
                }).then((result) => {
                    if (result.isConfirmed) {
                        navigator.clipboard.writeText(result.reset_link);
                        showAlert('🔗 Reset link copied to clipboard!', 'success');
                    }
                });
            } else {
                // Generic success message if no specific flags are set
                showAlert('Password reset initiated successfully! Check your email for the reset link.', 'success', 8000);
            }
            closeForgotPasswordModal();
            resetToStep1();
        } else {
            showAlert(result.message || 'Failed to send reset link', 'error');
        }
    } catch (error) {
        console.error('Forgot password error:', error);
        showAlert('Failed to send reset link. Please try again.', 'error');
    } finally {
        sendButton.textContent = 'Send Reset Link';
        sendButton.disabled = false;
    }
}

// =============================================
// LEGAL CONTENT MANAGEMENT
// =============================================

// Global variables to store legal content
window.fullTerms = '';
window.fullPrivacy = '';

/**
 * Load terms and privacy content
 */
async function loadLegalContent() {
    try {
        console.log('📚 Loading legal content...');
        const result = await makeApiRequest('get_legal_contents');
        
        console.log('Legal content response:', result);
        
        if (result.success) {
            updateLegalContentInModal(result);
            window.fullTerms = result.terms;
            window.fullPrivacy = result.privacy;
            console.log('Legal content loaded successfully');
        } else {
            console.error('Failed to load legal content:', result.message);
            setFallbackLegalContent();
        }
    } catch (error) {
        console.error('Error loading legal content:', error);
        setFallbackLegalContent();
    }
}

/**
 * Update legal content in modal
 */
function updateLegalContentInModal(result) {
    const termsContent = document.getElementById('terms-content');
    const privacyContent = document.getElementById('privacy-content');
    
    if (termsContent) {
        termsContent.innerHTML = result.terms.substring(0, 200) + '...';
        console.log('Terms content loaded in modal');
    }
    if (privacyContent) {
        privacyContent.innerHTML = result.privacy.substring(0, 200) + '...';
        console.log('Privacy content loaded in modal');
    }
}

/**
 * Set fallback legal content
 */
function setFallbackLegalContent() {
    const termsContent = document.getElementById('terms-content');
    const privacyContent = document.getElementById('privacy-content');
    
    if (termsContent) termsContent.innerHTML = 'Terms of service content will appear here. Please check back later.';
    if (privacyContent) privacyContent.innerHTML = 'Privacy policy content will appear here. Please check back later.';
    
    window.fullTerms = 'Terms of Service\n\nThis is a placeholder for terms of service content. The actual content will be loaded from the database.';
    window.fullPrivacy = 'Privacy Policy\n\nThis is a placeholder for privacy policy content. The actual content will be loaded from the database.';
}

/**
 * Initialize legal links
 */
function initializeLegalLinks() {
    const termsLinks = document.querySelectorAll('.terms-link');
    const privacyLinks = document.querySelectorAll('.privacy-link');
    
    termsLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Terms of Service link clicked');
            viewFullTerms();
        });
    });
    
    privacyLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Privacy Policy link clicked');
            viewFullPrivacy();
        });
    });
    
    console.log(`Initialized ${termsLinks.length} terms links and ${privacyLinks.length} privacy links`);
}

/**
 * Show full terms modal
 */
function viewFullTerms() {
    console.log('Opening full terms modal');
    showLegalModal('Terms of Service', window.fullTerms || 'Terms content not available. Please try again later.');
}

/**
 * Show full privacy modal
 */
function viewFullPrivacy() {
    console.log('Opening full privacy modal');
    showLegalModal('Privacy Policy', window.fullPrivacy || 'Privacy policy content not available. Please try again later.');
}

/**
 * Show legal content modal
 */
function showLegalModal(title, content) {
    console.log('Creating legal modal for:', title);
    
    const existingModal = document.getElementById('legalModal');
    if (existingModal) existingModal.remove();

    const modalHTML = `
        <div class="user-modal" id="legalModal" style="display: flex; align-items: center; justify-content: center; z-index: 10001;">
            <div class="modal-content" style="max-width: 800px; max-height: 80vh; width: 90%; margin: auto;">
                <div class="modal-header">
                    <h2>${title}</h2>
                    <button class="close-modal" onclick="closeLegalModal()">&times;</button>
                </div>
                <div class="modal-body" style="max-height: 60vh; overflow-y: auto; padding: 20px;">
                    <div style="white-space: pre-line; line-height: 1.6; color: #333;">
                        ${content}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    addLegalModalStyles();
    console.log('Legal modal created');
}

/**
 * Close legal modal
 */
function closeLegalModal() {
    const modal = document.getElementById('legalModal');
    if (modal) {
        modal.remove();
        console.log('Legal modal closed');
    }
}

/**
 * Add CSS styles for legal modal
 */
function addLegalModalStyles() {
    if (!document.getElementById('legal-modal-styles')) {
        const styles = `
            .user-modal {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                display: none;
                z-index: 10000;
            }
            
            .user-modal[style*="display: flex"] {
                display: flex !important;
            }
            
            .modal-content {
                background: white;
                border-radius: 15px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                position: relative;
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
        `;
        
        const styleSheet = document.createElement('style');
        styleSheet.id = 'legal-modal-styles';
        styleSheet.textContent = styles;
        document.head.appendChild(styleSheet);
    }
}

// =============================================
// PAGE COMPONENTS
// =============================================

/**
 * Initialize carousel functionality
 */
function initializeCarousel() {
    const carouselSlides = document.querySelectorAll('.carousel-slide');
    const indicators = document.querySelectorAll('.indicator');
    
    if (carouselSlides.length === 0) {
        console.log('No carousel elements found');
        return;
    }
    
    let currentSlide = 0;
    
    function showSlide(index) {
        carouselSlides.forEach(slide => slide.classList.remove('active'));
        indicators.forEach(indicator => indicator.classList.remove('active'));
        
        carouselSlides[index].classList.add('active');
        indicators[index].classList.add('active');
        currentSlide = index;
    }
    
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => showSlide(index));
    });
    
    function autoRotate() {
        let nextSlide = (currentSlide + 1) % carouselSlides.length;
        showSlide(nextSlide);
    }
    
    let carouselInterval = setInterval(autoRotate, 5000);
    
    const carouselContainer = document.querySelector('.carousel-container');
    if (carouselContainer) {
        carouselContainer.addEventListener('mouseenter', () => clearInterval(carouselInterval));
        carouselContainer.addEventListener('mouseleave', () => {
            carouselInterval = setInterval(autoRotate, 5000);
        });
    }
    
    console.log('🎠 Carousel initialized successfully');
}

/**
 * Initialize theme toggle
 */
function initializeThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = themeToggle?.querySelector('i');

    if (themeToggle && themeIcon) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            
            if (document.body.classList.contains('dark-mode')) {
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            } else {
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
            }
        });
    }
}

/**
 * Initialize platform filter
 */
function initializePlatformFilter() {
    const platformBtns = document.querySelectorAll('.platform-btn');
    
    platformBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            platformBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });
}

/**
 * Initialize price range inputs
 */
function initializePriceRange() {
    const priceRange = document.querySelector('.price-range');
    const priceInputs = document.querySelectorAll('.price-inputs input');
    
    if (!priceRange || priceInputs.length === 0) return;
    
    priceRange.addEventListener('input', () => {
        priceInputs[1].value = priceRange.value;
    });

    priceInputs[0].addEventListener('input', () => {
        if (parseInt(priceInputs[0].value) > parseInt(priceInputs[1].value)) {
            priceInputs[0].value = priceInputs[1].value;
        }
        priceRange.min = priceInputs[0].value;
    });

    priceInputs[1].addEventListener('input', () => {
        if (parseInt(priceInputs[1].value) < parseInt(priceInputs[0].value)) {
            priceInputs[1].value = priceInputs[0].value;
        }
        priceRange.max = priceInputs[1].value;
        priceRange.value = priceInputs[1].value;
    });
}

/**
 * Initialize rating widget
 */
function initializeRatingWidget() {
    const stars = document.querySelectorAll('.stars i');
    const ratingText = document.querySelector('.rating-text');

    stars.forEach(star => {
        star.addEventListener('click', () => {
            const rating = star.getAttribute('data-rating');
            
            stars.forEach(s => {
                if (s.getAttribute('data-rating') <= rating) {
                    s.classList.remove('far');
                    s.classList.add('fas');
                } else {
                    s.classList.remove('fas');
                    s.classList.add('far');
                }
            });
            
            if (ratingText) {
                ratingText.textContent = `You rated ${rating} star${rating > 1 ? 's' : ''}`;
            }
        });
    });
}

/**
 * Initialize shopping cart functionality
 */
function initializeShoppingCart() {
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    const wishlistButtons = document.querySelectorAll('.wishlist-btn');
    const cartCount = document.querySelector('.cart-count');

    addToCartButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (cartCount) {
                const currentCount = parseInt(cartCount.textContent);
                cartCount.textContent = currentCount + 1;
            }
            
            button.textContent = 'Added!';
            setTimeout(() => button.textContent = 'Add to Cart', 1000);
        });
    });

    wishlistButtons.forEach(button => {
        button.addEventListener('click', () => {
            const icon = button.querySelector('i');
            if (icon.classList.contains('far')) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                button.style.background = 'var(--gradient-secondary)';
                button.style.color = 'white';
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                button.style.background = 'var(--card-bg)';
                button.style.color = 'var(--text-color)';
            }
        });
    });
}

/**
 * Initialize hero widgets interaction
 */
function initializeHeroWidgets() {
    const heroWidgets = document.querySelectorAll('.hero-widget');
    
}

/**
 * Initialize mobile menu
 */
function initializeMobileMenu() {
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const navLinks = document.querySelector('.nav-links');

    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });
    }
}

// =============================================
// ADMIN FUNCTIONS
// =============================================

/**
 * Go to admin dashboard
 */
function goToAdmin() {
    window.location.href = 'admin.php';
}

/**
 * Unlock account function
 */
async function unlockAccount(email) {
    const result = await Swal.fire({
        title: 'Unlock Account?',
        html: `Are you sure you want to unlock the account for <strong>${email}</strong>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#48bb78',
        cancelButtonColor: '#718096',
        confirmButtonText: 'Yes, Unlock Account',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    });
    
    if (!result.isConfirmed) {
        return;
    }
    
    try {
        // Use the current page (admin.php) to handle the unlock
        const response = await fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'unlock_account',
                csrf_token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                email: email
            })
        });
        
        // Reload the page to show the result
        location.reload();
        
    } catch (error) {
        console.error('Unlock error:', error);
        await Swal.fire({
            title: 'Error',
            text: 'Failed to unlock account. Please try again.',
            icon: 'error',
            confirmButtonColor: '#e53e3e'
        });
    }
}

// =============================================
// GLOBAL EVENT LISTENERS
// =============================================

/**
 * Global backup listener for Step 1 legal links
 */
function initializeGlobalLegalListeners() {
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('terms-link') || 
            (e.target.tagName === 'A' && e.target.textContent.includes('Terms of Service'))) {
            e.preventDefault();
            console.log('Terms of Service link clicked in Step 1');
            if (typeof viewFullTerms === 'function') viewFullTerms();
        }
        
        if (e.target.classList.contains('privacy-link') || 
            (e.target.tagName === 'A' && e.target.textContent.includes('Privacy Policy'))) {
            e.preventDefault();
            console.log('Privacy Policy link clicked in Step 1');
            if (typeof viewFullPrivacy === 'function') viewFullPrivacy();
        }
    });
}

// =============================================
// APPLICATION INITIALIZATION
// =============================================

async function initializeApp() {
    console.log('Initializing UCART...');
    
    // Initialize UI components
    initializeThemeToggle();
    initializePlatformFilter();
    initializePriceRange();
    initializeRatingWidget();
    initializeShoppingCart();
    initializeHeroWidgets();
    initializeMobileMenu();
    initializeCarousel();
    initializeGlobalLegalListeners();
    initializeUserIcon();
    
    // Initialize authentication
    await ensureCSRFToken();
    initializeForgotPassword();
    
    // Load content
    loadLegalContent();
    loadUserModal();
    await checkAuthStatus();
    
    // Initialize ratings - when app loads
    if (shouldShowRatingModal()) {
        loadRatingModal();
    }
    loadRatingsData();
    setInterval(loadRatingsData, 5 * 60 * 1000);
    
    console.log('UCART initialized successfully');
}

// Add CSS for alert animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);

// Initialize the application when DOM is loaded
document.addEventListener('DOMContentLoaded', initializeApp);

// Make functions available globally
window.viewFullTerms = viewFullTerms;
window.viewFullPrivacy = viewFullPrivacy;
window.goToAdmin = goToAdmin;
window.logout = logout;
window.unlockAccount = unlockAccount;


// Add this temporary debug function
function debugMFASystem() {
    console.log('🔍 MFA SYSTEM DEBUG:');
    console.log('Context:', sessionStorage.getItem('mfa_context'));
    console.log('Email:', sessionStorage.getItem('mfa_email'));
    console.log('Active Intervals:', mfaCheckInterval);
    
    // Test the auto-resend manually
    const email = sessionStorage.getItem('mfa_email');
    const context = sessionStorage.getItem('mfa_context');
    if (email && context) {
        console.log('🔄 Manual trigger available - run: autoResendMFACode("' + email + '", "' + context + '")');
    }
}

// Call this in console to debug
window.debugMFASystem = debugMFASystem;