<?php
// public/pages/help.php

// =============================================
// SECURITY - AT THE VERY TOP
// =============================================

// Define the root path correctly
$rootPath = realpath(__DIR__ . '/../../server');

// Include required files with correct paths
require_once $rootPath . '/core/Config.php';
require_once $rootPath . '/models/Session.php';
require_once $rootPath . '/core/Security.php';

// Now use Security class
Security::forceSSL();
Security::setSecurityHeaders();

// Generate CSRF token for the page
$csrf_token = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $csrf_token; ?>">
    <title>Help Center - UCART</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/helpStyle.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/chatStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <a href="mainpage.php" class="logo">UCART</a>
            <nav class="nav-links">
                <a href="mainpage.php" class="nav-link"><i ></i> Home</a>
                <a href="help.php" class="nav-link active"><i ></i> Help</a>
                <?php if (Session::isLoggedIn()): ?>
                    <div class="nav-icons">
                        <span style="color: white; margin-right: 15px;">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
                        </span>
                        <button class="nav-icon user-icon" onclick="logout()" title="Logout">
                            <i class="fas fa-sign-out-alt"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="help-container">
        <!-- Hero Section -->
        <div class="help-hero">
            <div class="hero-content">
                <h1><i class="fas fa-hands-helping"></i> How can we help you?</h1>
                <p>Find answers to common questions or contact our support team</p>
            </div>
        </div>


        <!-- Quick Help Grid -->
        <div class="quick-help-grid">
            <div class="help-card" onclick="scrollToSection('account')">
                <div class="help-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>Account Help</h3>
                <p>Registration, login, password, and profile issues</p>
            </div>

            <div class="help-card" onclick="scrollToSection('shopping')">
                <div class="help-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Shopping Guide</h3>
                <p>How to browse, search, and purchase products</p>
            </div>

            <div class="help-card" onclick="scrollToSection('payments')">
                <div class="help-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3>Payments & Billing</h3>
                <p>Payment methods, refunds, and billing questions</p>
            </div>

            <div class="help-card" onclick="scrollToSection('shipping')">
                <div class="help-icon">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <h3>Subscription Guide</h3>
                    <p>Learn how to choose the best subscription plan and manage your account efficiently.</p>
            </div>

            <div class="help-card" onclick="scrollToSection('returns')">
                <div class="help-icon">
                    <i class="fas fa-undo-alt"></i>
                </div>
                <h3>Refunds</h3>
                    <p>Guidelines for subscription refunds and eligibility criteria.</p>
            </div>

            <div class="help-card" onclick="scrollToSection('technical')">
                <div class="help-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <h3>Technical Support</h3>
                <p>Website issues, bugs, and technical problems</p>
            </div>
        </div>

        <!-- Facts Section -->
        <section id="shopping" class="faq-section">
            <h2 class="section-title">
                <i class="fas fa-lightbulb"></i> UCART Insights
            </h2>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>What is UCART?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>UCART is your one-stop destination for all your shopping needs. We aggregate products from multiple platforms to give you the best deals in one convenient location.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>How does UCART find the best deals?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">    
                    <p>We compare products and prices across multiple online stores so you get the best value for your money without having to browse multiple sites yourself.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>Does UCART sell products directly?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>No, UCART does not sell products directly. It connects you with verified sellers and provides links to purchase from the original online stores safely.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>Is shopping on UCART safe?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes, UCART ensures a secure shopping experience by directing users to trusted sellers. All transactions are processed through secure third-party platforms.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <span>How can I get help or support?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>You can contact U-CART support via the help center, live chat, or email. The support team can assist with platform-related questions and guide you to the right seller when needed.</p>
                </div>
            </div>
        </section>


        <!-- FAQ Sections -->
        <div class="faq-sections">
            <!-- Account Help Section -->
            <section id="account" class="faq-section">
                <h2 class="section-title">
                    <i class="fas fa-user-circle"></i> Account & Registration
                </h2>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I create an account?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>To create an account:</p>
                        <ol>
                            <li>Click the "User" icon in the top navigation</li>
                            <li>Select "Create Account"</li>
                            <li>Fill in your details (username, email, password)</li>
                            <li>Verify your email address through the link sent to your inbox</li>
                            <li>Start shopping!</li>
                        </ol>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>I forgot my password. What should I do?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>If you've forgotten your password:</p>
                        <ol>
                            <li>Click the "User" icon</li>
                            <li>Click "Forgot Password?"</li>
                            <li>Enter your email address</li>
                            <li>Check your email for a password reset link</li>
                            <li>Create a new password</li>
                        </ol>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Why haven't I received my verification email?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>If you've forgotten your password:</p>
                        <ol>
                            <li>Check your spam or junk folder</li>
                            <li>Verify you entered the correct email address</li>
                            <li>Wait a few minutes - emails can take up to 5 minutes due to signal problem</li>
                            <li>Try resending the verification email from your account page</li>
                            <li>Contact support if the issue persists</li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- Shopping Guide Section -->
            <section id="shopping" class="faq-section">
                <h2 class="section-title">
                    <i class="fas fa-shopping-cart"></i> Shopping Guide
                </h2>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I search for products?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>You can search for products in several ways:</p>
                        <ul>
                            <li>Use the search bar at the top of any page</li>
                            <li>Browse by categories on the homepage</li>
                            <li>Use filters to narrow down search results</li>
                            <li>Check "Steal Deals" and "Trending" sections</li>
                        </ul>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I add items to my wishlist?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>To add items to your wishlist:</p>
                        <ol>
                            <li>Browse products and click on any item to view details</li>
                            <li>Click the "Heart" button</li>
                            <li>You can view your wishlist by clicking the heart icon on top</li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- Payments Section -->
            <section id="payments" class="faq-section">
                <h2 class="section-title">
                    <i class="fas fa-credit-card"></i> Payments & Billing
                </h2>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>What payment methods do you accept?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We accept the following payment methods:</p>
                        <ul>
                            <li>Credit/Debit Cards (Visa, MasterCard, American Express)</li>
                            <li>Digital Wallets (GCash, Maya, GrabPay)</li>
                            <li>Bank Transfers</li>
                            <li>Cash on Delivery (selected areas)</li>
                        </ul>
                    </div>
                </div>
            </section>


        <!-- Contact Support Section -->
        <div class="contact-section">
            <div class="contact-card">
                <div class="contact-header">
                    <h2><i class="fas fa-headset"></i> Still need help?</h2>
                    <p>Our support team is here to assist you</p>
                </div>
                
                <div class="contact-methods">
                    <div class="contact-method">
                        <div class="method-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="method-info">
                            <h3>Email Support</h3>
                            <p>support@ucart.com</p>
                            <small>Response time: 24 hours</small>
                        </div>
                    </div>

                    <div class="contact-method">
                        <div class="method-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="method-info">
                            <h3>Live Chat</h3>
                            <p>Available 9AM-6PM PST</p>
                            <small>Click the chat icon in the bottom right</small>
                        </div>
                    </div>

                    <div class="contact-method">
                        <div class="method-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="method-info">
                            <h3>Phone Support</h3>
                            <p>+1 (800) UCART-00</p>
                            <small>Mon-Fri, 8AM-5PM PST</small>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <form class="contact-form" id="supportForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactName">Your Name *</label>
                            <input type="text" id="contactName" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="contactEmail">Email Address *</label>
                            <input type="email" id="contactEmail" name="email" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="contactSubject">Subject *</label>
                        <select id="contactSubject" name="subject" required>
                            <option value="">Select a topic</option>
                            <option value="account">Account Issues</option>
                            <option value="shopping">Shopping Help</option>
                            <option value="payment">Payment Problems</option>
                            <option value="technical">Technical Support</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="contactMessage">Message *</label>
                        <textarea id="contactMessage" name="message" placeholder="Please describe your issue in detail..." rows="6" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>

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

<script src="../assets/js/helpScript.js"></script>

</body>
</html>