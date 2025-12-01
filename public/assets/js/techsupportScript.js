/**
 * Initialize tech support user menu using existing functions
 */
function initializeTechUserMenu() {
    const techUserBtn = document.getElementById('techUserBtn');
    
    if (techUserBtn) {
        techUserBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            // Use the existing toggleUserMenu function from script.js
            if (typeof toggleUserMenu === 'function') {
                toggleUserMenu();
            }
        });
    }
    
    // Make sure user menu is created for tech support
    setTimeout(() => {
        if (window.currentUser && typeof updateUserInterface === 'function') {
            updateUserInterface(window.currentUser);
        }
    }, 100);
}

/**
 * Initialize the tech support page
 */
function initializeTechSupportPage() {
    initializeTechUserMenu();
    // Other tech support page initializations...
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', initializeTechSupportPage);