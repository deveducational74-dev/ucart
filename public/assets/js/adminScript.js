// =============================================
// ADMIN DASHBOARD FUNCTIONS
// =============================================

// Quick Actions Functions
function viewAllUsers() {
    alert('User management page would open here');
    // window.location.href = 'admin-users.php';
}

function viewLoginActivity() {
    alert('Login analytics page would open here');
    // window.location.href = 'admin-analytics.php';
}

function manageUsers() {
    alert('User management system would open here');
    // window.location.href = 'admin-users.php';
}

function viewAnalytics() {
    alert('Analytics dashboard would open here');
    // window.location.href = 'admin-analytics.php';
}

function editTerms() {
    document.getElementById('termsModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function editPrivacy() {
    document.getElementById('privacyModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    document.body.style.overflow = '';
}

function backupData() {
    if (confirm('Are you sure you want to create a system backup?')) {
        alert('Backup process would start here');
        // Perform backup operation
    }
}

// PAYMENT SECTION FUNCTIONS - ADD THIS NEW SECTION
function showPaymentSection() {
    console.log('💳 Showing payment section');
    const paymentSection = document.querySelector('.payment-section');
    if (paymentSection) {
        // Show the section if it's hidden
        paymentSection.style.display = 'block';
        
        // Smooth scroll to the section
        paymentSection.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start' 
        });
        
        // Clear form when showing
        const form = paymentSection.querySelector('.payment-form');
        if (form) {
            form.reset();
        }
        
        // Update navigation active state
        updateNavigationActiveState('payment');
    } else {
        console.error('❌ Payment section not found');
    }
}

function hidePaymentSection() {
    console.log('💳 Hiding payment section');
    const paymentSection = document.querySelector('.payment-section');
    if (paymentSection) {
        paymentSection.style.display = 'none';
    }
}

function refreshPaymentSection() {
    console.log('🔄 Refreshing payment section');
    location.reload();
}

// Initialize payment form submission
function initializePaymentForm() {
    const paymentForm = document.querySelector('.payment-form');
    
    if (paymentForm) {
        paymentForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            await submitPaymentForm(this);
        });
    }
}

async function submitPaymentForm(form) {
    const formData = new FormData(form);
    
    try {
        // Show loading state
        Swal.fire({
            title: 'Sending Payment Link...',
            text: 'Please wait while we process your request',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        // Reload the page to show success/error message
        location.reload();
        
    } catch (error) {
        console.error('Payment form submission error:', error);
        Swal.close();
        await Swal.fire({
            title: 'Error',
            text: 'Failed to send payment link. Please try again.',
            icon: 'error',
            confirmButtonColor: '#e53e3e'
        });
    }
}

// Function to update navigation active states
function updateNavigationActiveState(activePage) {
    // Remove active class from all nav links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    
    // Add active class to the clicked link
    if (activePage === 'payment') {
        const paymentLink = document.querySelector('.nav-link[onclick="showPaymentSection()"]');
        if (paymentLink) {
            paymentLink.classList.add('active');
        }
    } else if (activePage === 'dashboard') {
        const dashboardLink = document.querySelector('.nav-link[href="admin.php"]');
        if (dashboardLink) {
            dashboardLink.classList.add('active');
        }
    }
}

// Initialize navigation
function initializeNavigation() {
    const dashboardLink = document.querySelector('.nav-link[href="admin.php"]');
    if (dashboardLink) {
        dashboardLink.addEventListener('click', function() {
            updateNavigationActiveState('dashboard');
        });
    }
}

// LOCKED ACCOUNTS FUNCTIONS
function showLockedAccounts() {
    console.log('🔓 Showing locked accounts section');
    const lockedSection = document.querySelector('.locked-accounts-section');
    if (lockedSection) {
        lockedSection.style.display = 'block';
        
        // Smooth scroll to the section
        lockedSection.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start' 
        });
    } else {
        console.error('❌ Locked accounts section not found');
    }
}

function hideLockedAccounts() {
    console.log('🔒 Hiding locked accounts section');
    const lockedSection = document.querySelector('.locked-accounts-section');
    if (lockedSection) {
        lockedSection.style.display = 'none';
    }
}

function refreshLockedAccounts() {
    console.log('🔄 Refreshing locked accounts');
    location.reload();
}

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
        // Show loading state
        Swal.fire({
            title: 'Unlocking Account...',
            text: 'Please wait while we unlock the account',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Create a form and submit it instead of using fetch
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = ''; // Submit to current page
        
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'unlock_account';
        
        const emailInput = document.createElement('input');
        emailInput.type = 'hidden';
        emailInput.name = 'email';
        emailInput.value = email;
        
        form.appendChild(csrfInput);
        form.appendChild(actionInput);
        form.appendChild(emailInput);
        
        document.body.appendChild(form);
        form.submit();
        
    } catch (error) {
        console.error('Unlock error:', error);
        Swal.close();
        await Swal.fire({
            title: 'Error',
            text: 'Failed to unlock account. Please try again.',
            icon: 'error',
            confirmButtonColor: '#e53e3e'
        });
    }
}

// Settings Form Handling
async function submitSettingsForm(form, modalId) {
    const formData = new FormData(form);
    
    try {
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        // Reload the page to show success/error message
        location.reload();
        
    } catch (error) {
        console.error('Form submission error:', error);
        alert('Error saving settings. Please try again.');
    }
}

// Admin User Menu
function initializeAdminUserMenu() {
    const adminUserBtn = document.getElementById('adminUserBtn');
    
    if (adminUserBtn) {
        adminUserBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            // Use the existing toggleUserMenu function from script.js
            if (typeof toggleUserMenu === 'function') {
                toggleUserMenu();
            }
        });
    }
    
    // Make sure user menu is created for admin
    setTimeout(() => {
        if (window.currentUser && typeof updateUserInterface === 'function') {
            updateUserInterface(window.currentUser);
        }
    }, 100);
}

// =============================================
// EVENT LISTENERS & INITIALIZATION
// =============================================

function initializeAdminPage() {
    initializeAdminUserMenu();
    initializePaymentForm(); // ADD THIS
    initializeNavigation(); // ADD THIS
    
    // Modal event listeners
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('settings-modal')) {
            e.target.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.settings-modal').forEach(modal => {
                modal.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });

    // Settings form submissions
    const termsForm = document.getElementById('termsForm');
    const privacyForm = document.getElementById('privacyForm');
    
    if (termsForm) {
        termsForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            await submitSettingsForm(this, 'termsModal');
        });
    }
    
    if (privacyForm) {
        privacyForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            await submitSettingsForm(this, 'privacyModal');
        });
    }

    // Auto-refresh dashboard every 30 seconds
    setInterval(() => {
        console.log('Refreshing dashboard data...');
        // You can implement partial page refresh here
    }, 30000);

    console.log('✅ Admin dashboard initialized');
}

function refreshAdminLogs() {
    location.reload();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', initializeAdminPage);