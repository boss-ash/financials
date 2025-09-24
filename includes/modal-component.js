/**
 * Reusable Modal Component
 * Provides consistent modal functionality across all modules
 */

class ModalComponent {
    constructor(modalId, options = {}) {
        this.modalId = modalId;
        this.options = {
            autoClose: true,
            closeOnEscape: true,
            closeOnBackdrop: true,
            animation: 'fade',
            ...options
        };
        
        this.isOpen = false;
        this.init();
    }
    
    init() {
        this.modal = document.getElementById(this.modalId);
        if (!this.modal) {
            console.error(`Modal with ID '${this.modalId}' not found`);
            return;
        }
        
        this.setupEventListeners();
    }
    
    setupEventListeners() {
        // Close button
        const closeBtn = this.modal.querySelector('.close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.close());
        }
        
        // Backdrop click
        if (this.options.closeOnBackdrop) {
            this.modal.addEventListener('click', (e) => {
                if (e.target === this.modal) {
                    this.close();
                }
            });
        }
        
        // Escape key
        if (this.options.closeOnEscape) {
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.close();
                }
            });
        }
    }
    
    open() {
        if (!this.modal) return;
        
        this.modal.style.display = 'block';
        this.isOpen = true;
        
        // Add animation class
        if (this.options.animation) {
            this.modal.classList.add(`modal-${this.options.animation}`);
        }
        
        // Focus first input
        const firstInput = this.modal.querySelector('input, textarea, select');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
        
        // Trigger custom event
        this.modal.dispatchEvent(new CustomEvent('modal:opened', { detail: { modalId: this.modalId } }));
    }
    
    close() {
        if (!this.modal || !this.isOpen) return;
        
        // Remove animation class
        if (this.options.animation) {
            this.modal.classList.remove(`modal-${this.options.animation}`);
        }
        
        this.modal.style.display = 'none';
        this.isOpen = false;
        
        // Trigger custom event
        this.modal.dispatchEvent(new CustomEvent('modal:closed', { detail: { modalId: this.modalId } }));
    }
    
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }
    
    reset() {
        const form = this.modal.querySelector('form');
        if (form) {
            form.reset();
        }
        
        // Clear any validation errors
        const errorElements = this.modal.querySelectorAll('.error-message');
        errorElements.forEach(el => el.remove());
        
        // Trigger custom event
        this.modal.dispatchEvent(new CustomEvent('modal:reset', { detail: { modalId: this.modalId } }));
    }
    
    setTitle(title) {
        const titleElement = this.modal.querySelector('.modal-header h3');
        if (titleElement) {
            titleElement.textContent = title;
        }
    }
    
    setSubmitButton(text, onClick) {
        const submitBtn = this.modal.querySelector('.btn-primary');
        if (submitBtn) {
            submitBtn.textContent = text;
            submitBtn.onclick = onClick;
        }
    }
    
    showLoading(show = true) {
        const submitBtn = this.modal.querySelector('.btn-primary');
        if (submitBtn) {
            if (show) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = 'Loading...';
            } else {
                submitBtn.disabled = false;
                submitBtn.textContent = submitBtn.dataset.originalText || 'Submit';
            }
        }
    }
    
    showError(message) {
        this.clearErrors();
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.style.color = '#dc2626';
        errorDiv.style.marginTop = '10px';
        errorDiv.style.padding = '8px';
        errorDiv.style.backgroundColor = '#fef2f2';
        errorDiv.style.border = '1px solid #fecaca';
        errorDiv.style.borderRadius = '4px';
        errorDiv.textContent = message;
        
        const modalBody = this.modal.querySelector('.modal-body');
        if (modalBody) {
            modalBody.appendChild(errorDiv);
        }
    }
    
    clearErrors() {
        const errorElements = this.modal.querySelectorAll('.error-message');
        errorElements.forEach(el => el.remove());
    }
}

// Global modal management
window.ModalManager = {
    modals: new Map(),
    
    create(modalId, options = {}) {
        const modal = new ModalComponent(modalId, options);
        this.modals.set(modalId, modal);
        return modal;
    },
    
    get(modalId) {
        return this.modals.get(modalId);
    },
    
    open(modalId) {
        const modal = this.get(modalId);
        if (modal) modal.open();
    },
    
    close(modalId) {
        const modal = this.get(modalId);
        if (modal) modal.close();
    },
    
    closeAll() {
        this.modals.forEach(modal => modal.close());
    }
};

// Auto-initialize existing modals
document.addEventListener('DOMContentLoaded', function() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        const modalId = modal.id;
        if (modalId && !window.ModalManager.get(modalId)) {
            window.ModalManager.create(modalId);
        }
    });
});

