// unified-chat.js - COMPLETE FIXED VERSION
class UnifiedChat {
    constructor(role = 'user') {
        console.log('UnifiedChat initialized with role:', role);
        this.role = this.detectUserRole();
        this.isOpen = false;
        this.conversationId = null;
        this.currentConversation = null;
        this.pollingInterval = null;
        this.availabilityInterval = null;
        this.unreadCount = 0;
        this.initializeChat();
    }

    detectUserRole() {
        // Check if user is tech support or admin
        const userElement = document.querySelector('[data-user-role]');
        if (userElement) {
            return userElement.dataset.userRole;
        }
        
        if (window.location.pathname.includes('techsupport.php')) {
            return 'tech';
        }
        return 'user';
    }

initializeChat() {
    this.setupEventListeners();
    this.setupUIForRole();
    
    if (this.role === 'user') {
        this.loadConversation();
        //this.startAvailabilityPolling(); // Check tech availability
        this.loadCurrentAvailability(); // Load initial status for user
    } else {
        this.loadTechDashboard();
        this.loadCurrentAvailability(); // Load initial status for tech
    }
   // this.startPolling();
}

    setupUIForRole() {
        const chatHeader = document.querySelector('.chat-header h4');
        const chatToggle = document.querySelector('.chat-toggle');
        
        if (this.role === 'tech' || this.role === 'admin') {
            if (chatHeader) chatHeader.textContent = 'Tech Support Console';
            if (chatToggle) chatToggle.innerHTML = '<i class="fas fa-headset"></i><span class="chat-badge">Tech</span>';
            this.addTechControls();
        }
    }

addTechControls() {
    const chatHeader = document.querySelector('.chat-header');
    if (!chatHeader || document.getElementById('techControls')) return;

    // Start with unchecked (offline) by default - will be updated by loadCurrentAvailability()
    const techControls = `
        <div class="tech-controls" id="techControls">
            <label class="availability-toggle">
                <input type="checkbox" id="techAvailabilityToggle">
                <span class="toggle-slider"></span>
                <span class="toggle-label">Available</span>
            </label>
        </div>
    `;
    
    chatHeader.insertAdjacentHTML('beforeend', techControls);
}

    setupEventListeners() {
        console.log('Setting up event listeners for role:', this.role);
        
        // Delegate events since elements might be added later
        document.addEventListener('click', (e) => {
            // Chat toggle
            if (e.target.closest('#chatToggle')) {
                this.toggleChat();
            }
            // Chat close
            if (e.target.closest('#chatClose')) {
                this.closeChat();
            }
            // Send message
            if (e.target.closest('#chatSend')) {
                this.sendMessage();
            }
            // Tech reply send
            if (e.target.closest('#techReplySend')) {
                this.sendTechReply();
            }
            // Close conversation (tech)
            if (e.target.closest('.btn-close-conversation')) {
                this.closeCurrentConversation();
            }
        });

        // Enter key for message input
        document.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                const activeInput = document.getElementById('chatInput') || document.getElementById('techReplyInput');
                if (document.activeElement === activeInput) {
                    e.preventDefault();
                    if (this.role === 'user') {
                        this.sendMessage();
                    } else {
                        this.sendTechReply();
                    }
                }
            }
        });

        // Tech-specific listeners
        if (this.role === 'tech' || this.role === 'admin') {
            this.setupTechListeners();
        }
    }

setupTechListeners() {
    console.log('Setting up tech listeners...');
    
    // Use event delegation for dynamically added elements
    document.addEventListener('change', (e) => {
        if (e.target.id === 'techAvailabilityToggle') {
            console.log('Availability toggle changed:', e.target.checked);
            this.setAvailability(e.target.checked);
        }
    });

    // Refresh conversations
    document.addEventListener('click', (e) => {
        if (e.target.closest('#refreshConversations')) {
            console.log('Refreshing conversations...');
            this.loadTechDashboard();
        }
    });
    
    // MANUALLY set up the toggle if it exists
    setTimeout(() => {
        const availabilityToggle = document.getElementById('techAvailabilityToggle');
        if (availabilityToggle) {
            console.log('Manually setting up availability toggle');
            availabilityToggle.addEventListener('change', (e) => {
                console.log('Manual listener - Availability changed:', e.target.checked);
                this.setAvailability(e.target.checked);
            });
        } else {
            console.error('Availability toggle not found in DOM');
        }
    }, 1000);
}
async loadCurrentAvailability() {
    try {
        // Get current availability from server
        const response = await this.makeChatRequest('get_tech_availability');
        if (response.success) {
            const isOnline = response.online;
            
            // Update toggle to match current status (tech only)
            if (this.role === 'tech' || this.role === 'admin') {
                const toggle = document.getElementById('techAvailabilityToggle');
                if (toggle) {
                    toggle.checked = isOnline;
                }
            }
            
            // Update status display for both tech and users
            const statusElement = document.querySelector('.chat-status');
            if (statusElement) {
                if (isOnline) {
                    statusElement.innerHTML = '<i class="fas fa-circle online" style="color: #48bb78;"></i> Online';
                    statusElement.style.color = 'white'; 
                } else {
                    statusElement.innerHTML = '<i class="fas fa-circle offline" style="color: #e53e3e;"></i> Offline';
                    statusElement.style.color = 'white'; 
                }
            }
            
            console.log('Loaded current availability:', isOnline ? 'Online' : 'Offline');
        }
    } catch (error) {
        console.error('Error loading current availability:', error);
        // Default to online if we can't load the status
        if (this.role === 'tech' || this.role === 'admin') {
            this.setAvailability(true);
        }
    }
}

    // TECH SUPPORT FEATURES
    async loadTechDashboard() {
        try {
            const response = await this.makeChatRequest('get_tech_conversations');
            if (response.success) {
                this.displayConversations(response.conversations);
                this.updateTechStats(response.stats);
            }
        } catch (error) {
            console.error('Error loading tech dashboard:', error);
        }
    }

    displayConversations(conversations) {
        const chatMessages = document.getElementById('chatMessages');
        if (!chatMessages) return;

        if (conversations.length === 0) {
            chatMessages.innerHTML = `
                <div class="no-conversations">
                    <i class="fas fa-inbox"></i>
                    <p>No active conversations</p>
                </div>
            `;
            return;
        }

        chatMessages.innerHTML = conversations.map(conv => `
            <div class="conversation-item" data-conversation-id="${conv.id}">
                <div class="conversation-header">
                    <span class="user-name">${this.escapeHtml(conv.user_name || 'Guest')}</span>
                    <div class="conversation-badges">
                        ${conv.unread_count > 0 ? `<span class="unread-badge">${conv.unread_count}</span>` : ''}
                        <span class="message-count">${conv.message_count} messages</span>
                    </div>
                </div>
                <div class="conversation-preview">
                    ${this.escapeHtml(conv.last_message || 'No messages yet')}
                </div>
                <div class="conversation-meta">
                    <span class="conversation-time">${new Date(conv.updated_at).toLocaleTimeString()}</span>
                    <button class="btn-reply" onclick="window.unifiedChat.openConversation(${conv.id})">
                        Open
                    </button>
                </div>
            </div>
        `).join('');
    }

    async openConversation(conversationId) {
        this.conversationId = conversationId;
        await this.loadMessages();
        this.showTechReplyArea();
        
        // Mark messages as read
        await this.markMessagesAsRead();
    }

    showTechReplyArea() {
        const chatMessages = document.getElementById('chatMessages');
        if (!chatMessages) return;

        // Add close conversation button
        if (!document.querySelector('.conversation-header-actions')) {
            const headerActions = `
                <div class="conversation-header-actions">
                    <button class="btn-close-conversation">
                        <i class="fas fa-arrow-left"></i> Back to Conversations
                    </button>
                </div>
            `;
            chatMessages.insertAdjacentHTML('afterbegin', headerActions);
        }

        // Show reply area
        const chatInputContainer = document.querySelector('.chat-input-container');
        if (!chatInputContainer) return;

        chatInputContainer.innerHTML = `
            <div class="tech-reply-area" id="techReplyArea">
                <div class="tech-reply-header">
                    <h4>Reply to User</h4>
                </div>
                <div class="chat-input-wrapper">
                    <textarea id="techReplyInput" placeholder="Type your response..." rows="3"></textarea>
                    <button class="chat-send-btn" id="techReplySend">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `;
    }

    async closeCurrentConversation() {
        if (this.conversationId) {
            try {
                await this.makeChatRequest('close_conversation', {
                    conversation_id: this.conversationId
                });
            } catch (error) {
                console.error('Error closing conversation:', error);
            }
        }
        
        this.conversationId = null;
        this.loadTechDashboard();
    }

    async sendTechReply() {
        if (this.role !== 'tech' && this.role !== 'admin') return;
        
        const replyInput = document.getElementById('techReplyInput');
        const message = replyInput.value.trim();

        if (!message || !this.conversationId) return;

        try {
            const response = await this.makeChatRequest('send_tech_reply', {
                conversation_id: this.conversationId,
                message: message
            });

            if (response.success) {
                replyInput.value = '';
                this.loadMessages();
                this.showNotification('Message sent to user', 'success');
            }
        } catch (error) {
            console.error('Error sending tech reply:', error);
            this.showNotification('Failed to send message', 'error');
        }
    }

    async markMessagesAsRead() {
        if (!this.conversationId) return;
        
        try {
            await this.makeChatRequest('get_new_messages', {
                conversation_id: this.conversationId
            });
            this.updateUnreadCount(0);
        } catch (error) {
            console.error('Error marking messages as read:', error);
        }
    }

    // USER FEATURES
    async loadConversation() {
        try {
            const response = await this.makeChatRequest('get_conversation');
            if (response.success && response.conversation_id) {
                this.conversationId = response.conversation_id;
                this.loadMessages();
            }
        } catch (error) {
            console.error('Error loading conversation:', error);
        }
    }

    async loadMessages() {
        if (!this.conversationId) return;
        
        try {
            const response = await this.makeChatRequest('get_messages', {
                conversation_id: this.conversationId
            });
            
            if (response.success) {
                this.displayMessages(response.messages);
                this.updateUnreadCount(0);
            }
        } catch (error) {
            console.error('Error loading messages:', error);
        }
    }

    displayMessages(messages) {
        const chatMessages = document.getElementById('chatMessages');
        if (!chatMessages) return;

        // Clear only message content, keep header actions if present
        const headerActions = document.querySelector('.conversation-header-actions');
        chatMessages.innerHTML = '';
        if (headerActions) {
            chatMessages.appendChild(headerActions);
        }

        if (messages.length === 0) {
            const noMessages = document.createElement('div');
            noMessages.className = 'no-messages';
            noMessages.innerHTML = '<p>No messages yet. Start the conversation!</p>';
            chatMessages.appendChild(noMessages);
            return;
        }

        messages.forEach(msg => {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${msg.sender_type}-message`;
            
            // Different labels based on role and perspective
            let senderName, senderIcon;
            
            if (this.role === 'tech' || this.role === 'admin') {
                // Tech view: Show "Tech Support" for tech messages, "User" for user messages
                senderName = msg.sender_type === 'tech' ? 'Tech Support' : (msg.user_name || 'User');
                senderIcon = msg.sender_type === 'tech' ? 'fa-headset' : 'fa-user';
            } else {
                // User view: Show "You" for user messages, "Tech Support" for tech messages
                senderName = msg.sender_type === 'user' ? 'You' : 'Tech Support';
                senderIcon = msg.sender_type === 'user' ? 'fa-user' : 'fa-headset';
            }
            
            messageDiv.innerHTML = `
                <div class="message-avatar">
                    <i class="fas ${senderIcon}"></i>
                </div>
                <div class="message-content">
                    <div class="message-sender">${senderName}</div>
                    <div class="message-text">${this.escapeHtml(msg.message)}</div>
                    <div class="message-time">${new Date(msg.created_at).toLocaleTimeString()}</div>
                </div>
            `;
            
            chatMessages.appendChild(messageDiv);
        });
        
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    async sendMessage() {
        const chatInput = document.getElementById('chatInput');
        const message = chatInput.value.trim();

        if (!message || !this.conversationId) return;

        try {
            const response = await this.makeChatRequest('send_message', {
                conversation_id: this.conversationId,
                message: message
            });

            if (response.success) {
                chatInput.value = '';
                this.loadMessages();
            }
        } catch (error) {
            console.error('Error sending message:', error);
            this.showNotification('Failed to send message', 'error');
        }
    }

async setAvailability(online) {
    if (this.role !== 'tech' && this.role !== 'admin') {
        console.log('Cannot set availability - not tech/admin');
        return;
    }
    
    console.log('Setting availability to:', online);
    
    try {
        const response = await this.makeChatRequest('set_availability', { online: online });
        console.log('Availability response:', response);
        
        if (response.success) {
            const statusElement = document.querySelector('.chat-status');
            if (statusElement) {
                if (online) {
                    statusElement.innerHTML = '<i class="fas fa-circle online" style="color: #48bb78;"></i> Online';
                    statusElement.style.color = 'white';
                } else {
                    statusElement.innerHTML = '<i class="fas fa-circle offline" style="color: #e53e3e;"></i> Offline';
                    statusElement.style.color = 'white';
                }
            }
            
            this.showNotification(`You are now ${online ? 'online' : 'offline'}`, 'success');
            
            // Force update the toggle to match
            const toggle = document.getElementById('techAvailabilityToggle');
            if (toggle) {
                toggle.checked = online;
            }
        }
    } catch (error) {
        console.error('Error setting availability:', error);
        this.showNotification('Failed to update availability', 'error');
        
        // Revert the toggle on error
        const toggle = document.getElementById('techAvailabilityToggle');
        if (toggle) {
            toggle.checked = !online;
        }
    }
}

startAvailabilityPolling() {
    // Check tech availability every 10 seconds
    this.availabilityInterval = setInterval(async () => {
        try {
            const response = await this.makeChatRequest('get_tech_availability');
            if (response.success) {
                const statusElement = document.querySelector('.chat-status');
                if (statusElement) {
                    if (response.online) {
                        statusElement.innerHTML = '<i class="fas fa-circle online" style="color: #48bb78;"></i> Online';
                        statusElement.style.color = 'white';
                    } else {
                        statusElement.innerHTML = '<i class="fas fa-circle offline" style="color: #e53e3e;"></i> Offline';
                        statusElement.style.color = 'white';
                    }
                }
            }
        } catch (error) {
            console.error('Error checking availability:', error);
        }
    }, 10000);
}

    // NOTIFICATION SYSTEM
    async checkNewMessages() {
        if (!this.conversationId) return;

        try {
            const response = await this.makeChatRequest('get_new_messages', {
                conversation_id: this.conversationId
            });

            if (response.success && response.new_messages > 0) {
                this.unreadCount += response.new_messages;
                this.updateUnreadCount(this.unreadCount);
                
                // Show notification if chat is closed
                if (!this.isOpen) {
                    this.showNotification(`You have ${response.new_messages} new message(s)`);
                } else {
                    // Reload messages if chat is open
                    this.loadMessages();
                }
            }
        } catch (error) {
            console.error('Error checking messages:', error);
        }
    }

    updateUnreadCount(count) {
        this.unreadCount = count;
        const badge = document.getElementById('chatBadge');
        if (badge) {
            badge.textContent = count > 0 ? count : '';
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
    }

    showNotification(message, type = 'info') {
        console.log('Notification:', message);
        
        // Simple browser notification
        if (!this.isOpen && "Notification" in window && Notification.permission === "granted") {
            new Notification("UCART Support", { body: message, icon: '/favicon.ico' });
        }
        
        // Optional: Add toast notifications
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            
            Toast.fire({
                icon: type,
                title: message
            });
        }
    }

    // POLLING SYSTEM
    startPolling() {
        this.pollingInterval = setInterval(() => {
            if (this.role === 'user') {
                this.checkNewMessages();
            } else if (this.conversationId) {
                this.loadMessages();
            } else {
                this.loadTechDashboard();
            }
        }, 3000);
    }

    // CHAT UI CONTROLS
    toggleChat() {
        if (this.isOpen) {
            this.closeChat();
        } else {
            this.openChat();
        }
    }

    openChat() {
        const chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            chatContainer.classList.add('active');
            this.isOpen = true;
            this.updateUnreadCount(0);
            
            setTimeout(() => {
                const chatInput = document.getElementById('chatInput') || document.getElementById('techReplyInput');
                if (chatInput) chatInput.focus();
            }, 300);
        }
    }

    closeChat() {
        const chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            chatContainer.classList.remove('active');
            this.isOpen = false;
        }
    }

    // UTILITIES
    async makeChatRequest(action, data = {}) {
        const apiUrl = window.location.pathname.includes('techsupport.php') 
            ? '../../server/api/chat.php'
            : '../../../server/api/chat.php';
            
        const response = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: action,
                csrf_token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                ...data
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // CLEANUP
    destroy() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
        if (this.availabilityInterval) {
            clearInterval(this.availabilityInterval);
        }
    }
}

// Auto-initialize
document.addEventListener('DOMContentLoaded', function() {
    // Chat will be initialized after HTML loads in the fetch callback
    console.log('UnifiedChat system ready');
});