// Recipe Sharing Website - Custom JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all interactive features
    initializeImagePreview();
    initializeFormValidation();
    initializeSearchEnhancements();
    initializeTooltips();
    initializeScrollEffects();
    initializeLoadingStates();
});

// Image Preview for File Uploads
function initializeImagePreview() {
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    
    imageInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    showImagePreview(input, e.target.result);
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

function showImagePreview(input, imageSrc) {
    // Remove existing preview
    const existingPreview = input.parentNode.querySelector('.image-preview');
    if (existingPreview) {
        existingPreview.remove();
    }
    
    // Create preview container
    const previewContainer = document.createElement('div');
    previewContainer.className = 'image-preview mt-3';
    previewContainer.innerHTML = `
        <div class="card" style="max-width: 300px;">
            <img src="${imageSrc}" class="card-img-top" alt="Preview" style="height: 200px; object-fit: cover;">
            <div class="card-body p-2">
                <small class="text-muted">Image preview</small>
                <button type="button" class="btn btn-sm btn-outline-danger float-end" onclick="removeImagePreview(this)">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>
    `;
    
    // Insert after the input
    input.parentNode.insertBefore(previewContainer, input.nextSibling);
}

function removeImagePreview(button) {
    const preview = button.closest('.image-preview');
    const input = preview.previousElementSibling;
    input.value = '';
    preview.remove();
}

// Enhanced Form Validation
function initializeFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(form)) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(input);
            });
            
            input.addEventListener('input', function() {
                if (input.classList.contains('is-invalid')) {
                    validateField(input);
                }
            });
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    let isValid = true;
    let message = '';
    
    // Required field validation
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        message = 'This field is required.';
    }
    
    // Email validation
    if (field.type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            message = 'Please enter a valid email address.';
        }
    }
    
    // Password validation
    if (field.type === 'password' && value) {
        if (value.length < 6) {
            isValid = false;
            message = 'Password must be at least 6 characters long.';
        }
    }
    
    // Username validation
    if (field.name === 'username' && value) {
        const usernameRegex = /^[a-zA-Z0-9_]+$/;
        if (!usernameRegex.test(value) || value.length < 3) {
            isValid = false;
            message = 'Username must be at least 3 characters and contain only letters, numbers, and underscores.';
        }
    }
    
    // Confirm password validation
    if (field.name === 'confirm_password' && value) {
        const passwordField = document.querySelector('input[name="password"]');
        if (passwordField && value !== passwordField.value) {
            isValid = false;
            message = 'Passwords do not match.';
        }
    }
    
    // Update field appearance
    field.classList.remove('is-valid', 'is-invalid');
    field.classList.add(isValid ? 'is-valid' : 'is-invalid');
    
    // Show/hide feedback
    let feedback = field.parentNode.querySelector('.invalid-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        field.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
    
    return isValid;
}

// Search Enhancements
function initializeSearchEnhancements() {
    const searchInputs = document.querySelectorAll('input[name="search"]');
    
    searchInputs.forEach(input => {
        // Add search suggestions (if we had an API endpoint)
        input.addEventListener('input', debounce(function() {
            const query = input.value.trim();
            if (query.length >= 2) {
                // Here we could add search suggestions
                console.log('Searching for:', query);
            }
        }, 300));
        
        // Clear search functionality
        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'btn btn-outline-secondary position-absolute';
        clearBtn.style.cssText = 'right: 10px; top: 50%; transform: translateY(-50%); z-index: 10; border: none; background: none;';
        clearBtn.innerHTML = '<i class="bi bi-x"></i>';
        clearBtn.addEventListener('click', function() {
            input.value = '';
            input.focus();
        });
        
        // Add clear button if input has value
        input.addEventListener('input', function() {
            const existingBtn = input.parentNode.querySelector('.btn');
            if (input.value.trim() && !existingBtn) {
                input.parentNode.style.position = 'relative';
                input.parentNode.appendChild(clearBtn);
            } else if (!input.value.trim() && existingBtn) {
                existingBtn.remove();
            }
        });
    });
}

// Initialize Bootstrap Tooltips
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Scroll Effects
function initializeScrollEffects() {
    // Navbar scroll effect
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.style.backgroundColor = 'rgba(13, 110, 253, 0.95)';
                navbar.style.backdropFilter = 'blur(10px)';
            } else {
                navbar.style.backgroundColor = '';
                navbar.style.backdropFilter = '';
            }
        });
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Loading States
function initializeLoadingStates() {
    // Add loading state to forms on submit
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...';
                submitBtn.disabled = true;
                
                // Re-enable after 5 seconds as fallback
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            }
        });
    });
    
    // Add loading state to delete buttons
    const deleteButtons = document.querySelectorAll('[onclick*="confirmDelete"]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            setTimeout(() => {
                const modal = document.querySelector('#deleteModal');
                if (modal) {
                    const deleteForm = modal.querySelector('form');
                    if (deleteForm) {
                        deleteForm.addEventListener('submit', function() {
                            const submitBtn = deleteForm.querySelector('button[type="submit"]');
                            if (submitBtn) {
                                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Deleting...';
                                submitBtn.disabled = true;
                            }
                        });
                    }
                }
            }, 100);
        });
    });
}

// Utility Functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Recipe Card Interactions
document.addEventListener('click', function(e) {
    // Handle recipe card clicks (excluding buttons)
    if (e.target.closest('.recipe-card') && !e.target.closest('button') && !e.target.closest('a')) {
        const card = e.target.closest('.recipe-card');
        const link = card.querySelector('a[href*="recipe_detail"]');
        if (link) {
            window.location.href = link.href;
        }
    }
});

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            const modal = bootstrap.Modal.getInstance(openModal);
            if (modal) {
                modal.hide();
            }
        }
    }
});

// Service Worker Registration (for future PWA features)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        // navigator.serviceWorker.register('/sw.js')
        //     .then(function(registration) {
        //         console.log('SW registered: ', registration);
        //     })
        //     .catch(function(registrationError) {
        //         console.log('SW registration failed: ', registrationError);
        //     });
    });
}

