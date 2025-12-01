// =============================================
// HELP PAGE SPECIFIC FUNCTIONS
// =============================================

function toggleFAQ(element) {
    const answer = element.nextElementSibling;
    const icon = element.querySelector('i');
    
    // Close all other FAQs
    document.querySelectorAll('.faq-answer').forEach(item => {
        if (item !== answer) {
            item.classList.remove('active');
        }
    });
    
    document.querySelectorAll('.faq-question i').forEach(item => {
        if (item !== icon) {
            item.style.transform = 'rotate(0deg)';
        }
    });
    
    // Toggle current FAQ
    answer.classList.toggle('active');
    icon.style.transform = answer.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
}

function scrollToSection(sectionId) {
    const element = document.getElementById(sectionId);
    if (element) {
        element.scrollIntoView({ behavior: 'smooth' });
    }
}

// Search functionality (only for help page)
function initializeHelpSearch() {
    const helpSearch = document.getElementById('helpSearch');
    if (helpSearch) {
        helpSearch.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            
            if (searchTerm.length > 2) {
                document.querySelectorAll('.faq-item').forEach(item => {
                    const question = item.querySelector('.faq-question span').textContent.toLowerCase();
                    const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
                    
                    if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                        item.style.display = 'block';
                        // Open the FAQ if it contains the search term
                        item.querySelector('.faq-answer').classList.add('active');
                        item.querySelector('.faq-question i').style.transform = 'rotate(180deg)';
                    } else {
                        item.style.display = 'none';
                    }
                });
            } else {
                document.querySelectorAll('.faq-item').forEach(item => {
                    item.style.display = 'block';
                });
            }
        });
    }
}

// Contact form handling (only for help page)
function initializeSupportForm() {
    const supportForm = document.getElementById('supportForm');
    if (supportForm) {
        supportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Simulate form submission
            Swal.fire({
                title: 'Message Sent!',
                text: 'Thank you for contacting us. We\'ll get back to you within 24 hours.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
            
            this.reset();
        });
    }
}

/**
 * Initialize help page specific functionality
 */
function initializeHelpPage() {
    console.log('Initializing help page...');
    initializeHelpSearch();
    initializeSupportForm();
}

/**
 * Universal initialization for all pages
 */
function initializePage() {
    console.log('Initializing page...');
    
    // Initialize help page if we're on help.php
    if (window.location.pathname.includes('help.php')) {
        initializeHelpPage();
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', initializePage);