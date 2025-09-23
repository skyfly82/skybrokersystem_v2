/**
 * Main JavaScript file for BLPaczka theme
 */

(function() {
    'use strict';

    // DOM ready handler
    function domReady(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    // Initialize theme functionality
    domReady(function() {
        initMobileMenu();
        initSmoothScrolling();
        initHeaderScrollEffect();
        initLazyLoading();
        initFormValidation();
        initTooltips();
        initAccordions();
        initCounters();
        initModalSupport();
    });

    /**
     * Mobile Menu Functionality
     */
    function initMobileMenu() {
        const menuToggle = document.querySelector('.menu-toggle');
        const navMenu = document.querySelector('.nav-menu');
        const body = document.body;

        if (!menuToggle || !navMenu) return;

        menuToggle.addEventListener('click', function() {
            const expanded = this.getAttribute('aria-expanded') === 'true';

            this.setAttribute('aria-expanded', !expanded);
            navMenu.classList.toggle('is-open');
            body.classList.toggle('menu-open');

            // Trap focus in mobile menu
            if (!expanded) {
                trapFocus(navMenu);
            } else {
                removeFocusTrap();
            }
        });

        // Close menu on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && navMenu.classList.contains('is-open')) {
                menuToggle.click();
            }
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!navMenu.contains(e.target) && !menuToggle.contains(e.target)) {
                if (navMenu.classList.contains('is-open')) {
                    menuToggle.click();
                }
            }
        });
    }

    /**
     * Smooth Scrolling for Anchor Links
     */
    function initSmoothScrolling() {
        document.querySelectorAll('a[href^="#"]').forEach(function(link) {
            link.addEventListener('click', function(e) {
                const targetId = this.getAttribute('href');
                const target = document.querySelector(targetId);

                if (target && targetId !== '#') {
                    e.preventDefault();

                    const headerHeight = document.querySelector('.header').offsetHeight;
                    const targetPosition = target.offsetTop - headerHeight - 20;

                    window.scrollTo({
                        top: targetPosition,
                        behavior: 'smooth'
                    });

                    // Update URL without jumping
                    history.pushState(null, null, targetId);
                }
            });
        });
    }

    /**
     * Header Scroll Effect
     */
    function initHeaderScrollEffect() {
        const header = document.querySelector('.header');
        if (!header) return;

        let lastScrollTop = 0;
        let ticking = false;

        function updateHeader() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }

            // Hide/show header on scroll
            if (scrollTop > lastScrollTop && scrollTop > 200) {
                header.classList.add('header-hidden');
            } else {
                header.classList.remove('header-hidden');
            }

            lastScrollTop = scrollTop;
            ticking = false;
        }

        function requestHeaderUpdate() {
            if (!ticking) {
                requestAnimationFrame(updateHeader);
                ticking = true;
            }
        }

        window.addEventListener('scroll', requestHeaderUpdate, { passive: true });
    }

    /**
     * Lazy Loading for Images
     */
    function initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        const src = img.getAttribute('data-src');

                        if (src) {
                            img.src = src;
                            img.classList.remove('lazy');
                            img.classList.add('loaded');
                        }

                        imageObserver.unobserve(img);
                    }
                });
            }, {
                rootMargin: '50px 0px'
            });

            document.querySelectorAll('img[data-src]').forEach(function(img) {
                imageObserver.observe(img);
            });
        } else {
            // Fallback for older browsers
            document.querySelectorAll('img[data-src]').forEach(function(img) {
                img.src = img.getAttribute('data-src');
                img.classList.remove('lazy');
            });
        }
    }

    /**
     * Enhanced Form Validation
     */
    function initFormValidation() {
        document.querySelectorAll('form').forEach(function(form) {
            const inputs = form.querySelectorAll('input, textarea, select');

            inputs.forEach(function(input) {
                input.addEventListener('blur', function() {
                    validateField(this);
                });

                input.addEventListener('input', function() {
                    if (this.classList.contains('error')) {
                        validateField(this);
                    }
                });
            });

            form.addEventListener('submit', function(e) {
                let isValid = true;

                inputs.forEach(function(input) {
                    if (!validateField(input)) {
                        isValid = false;
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    const firstError = form.querySelector('.error');
                    if (firstError) {
                        firstError.focus();
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
        });
    }

    /**
     * Validate Individual Field
     */
    function validateField(field) {
        const value = field.value.trim();
        const isRequired = field.hasAttribute('required');
        const type = field.type;
        let isValid = true;
        let errorMessage = '';

        // Remove existing error
        field.classList.remove('error');
        removeErrorMessage(field);

        // Required field validation
        if (isRequired && !value) {
            isValid = false;
            errorMessage = 'This field is required.';
        }

        // Email validation
        if (type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                errorMessage = 'Please enter a valid email address.';
            }
        }

        // Phone validation
        if (type === 'tel' && value) {
            const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
            if (!phoneRegex.test(value.replace(/[\s\-\(\)]/g, ''))) {
                isValid = false;
                errorMessage = 'Please enter a valid phone number.';
            }
        }

        // URL validation
        if (type === 'url' && value) {
            try {
                new URL(value);
            } catch {
                isValid = false;
                errorMessage = 'Please enter a valid URL.';
            }
        }

        if (!isValid) {
            field.classList.add('error');
            showErrorMessage(field, errorMessage);
        }

        return isValid;
    }

    /**
     * Show Error Message
     */
    function showErrorMessage(field, message) {
        const errorEl = document.createElement('div');
        errorEl.className = 'field-error';
        errorEl.textContent = message;
        errorEl.setAttribute('role', 'alert');

        field.parentNode.appendChild(errorEl);
        field.setAttribute('aria-describedby', 'error-' + field.name);
        errorEl.id = 'error-' + field.name;
    }

    /**
     * Remove Error Message
     */
    function removeErrorMessage(field) {
        const errorEl = field.parentNode.querySelector('.field-error');
        if (errorEl) {
            errorEl.remove();
        }
        field.removeAttribute('aria-describedby');
    }

    /**
     * Initialize Tooltips
     */
    function initTooltips() {
        document.querySelectorAll('[data-tooltip]').forEach(function(element) {
            element.addEventListener('mouseenter', showTooltip);
            element.addEventListener('mouseleave', hideTooltip);
            element.addEventListener('focus', showTooltip);
            element.addEventListener('blur', hideTooltip);
        });
    }

    /**
     * Show Tooltip
     */
    function showTooltip(e) {
        const element = e.target;
        const text = element.getAttribute('data-tooltip');

        if (!text) return;

        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.setAttribute('role', 'tooltip');

        document.body.appendChild(tooltip);

        const rect = element.getBoundingClientRect();
        const tooltipRect = tooltip.getBoundingClientRect();

        tooltip.style.left = (rect.left + rect.width / 2 - tooltipRect.width / 2) + 'px';
        tooltip.style.top = (rect.top - tooltipRect.height - 8) + 'px';

        element._tooltip = tooltip;

        setTimeout(() => tooltip.classList.add('show'), 10);
    }

    /**
     * Hide Tooltip
     */
    function hideTooltip(e) {
        const element = e.target;
        const tooltip = element._tooltip;

        if (tooltip) {
            tooltip.classList.remove('show');
            setTimeout(() => {
                if (tooltip.parentNode) {
                    tooltip.parentNode.removeChild(tooltip);
                }
            }, 300);
            element._tooltip = null;
        }
    }

    /**
     * Initialize Accordions
     */
    function initAccordions() {
        document.querySelectorAll('.accordion').forEach(function(accordion) {
            const triggers = accordion.querySelectorAll('.accordion-trigger');

            triggers.forEach(function(trigger) {
                trigger.addEventListener('click', function() {
                    const content = this.nextElementSibling;
                    const isExpanded = this.getAttribute('aria-expanded') === 'true';

                    // Close all other accordions in this group
                    triggers.forEach(function(otherTrigger) {
                        if (otherTrigger !== trigger) {
                            otherTrigger.setAttribute('aria-expanded', 'false');
                            otherTrigger.nextElementSibling.style.maxHeight = null;
                        }
                    });

                    // Toggle current accordion
                    this.setAttribute('aria-expanded', !isExpanded);

                    if (!isExpanded) {
                        content.style.maxHeight = content.scrollHeight + 'px';
                    } else {
                        content.style.maxHeight = null;
                    }
                });
            });
        });
    }

    /**
     * Initialize Counters (Count Up Animation)
     */
    function initCounters() {
        const counters = document.querySelectorAll('.counter');

        if (counters.length === 0) return;

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const target = parseInt(counter.getAttribute('data-target'));
                    const duration = parseInt(counter.getAttribute('data-duration')) || 2000;

                    animateCounter(counter, target, duration);
                    observer.unobserve(counter);
                }
            });
        });

        counters.forEach(function(counter) {
            observer.observe(counter);
        });
    }

    /**
     * Animate Counter
     */
    function animateCounter(element, target, duration) {
        const start = 0;
        const increment = target / (duration / 16);
        let current = start;

        const timer = setInterval(function() {
            current += increment;
            element.textContent = Math.floor(current);

            if (current >= target) {
                element.textContent = target;
                clearInterval(timer);
            }
        }, 16);
    }

    /**
     * Initialize Modal Support
     */
    function initModalSupport() {
        document.querySelectorAll('[data-modal]').forEach(function(trigger) {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                const modalId = this.getAttribute('data-modal');
                const modal = document.getElementById(modalId);

                if (modal) {
                    openModal(modal);
                }
            });
        });

        document.querySelectorAll('.modal-close').forEach(function(closeBtn) {
            closeBtn.addEventListener('click', function() {
                const modal = this.closest('.modal');
                if (modal) {
                    closeModal(modal);
                }
            });
        });

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal.is-open');
                if (openModal) {
                    closeModal(openModal);
                }
            }
        });

        // Close modal when clicking backdrop
        document.querySelectorAll('.modal').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this);
                }
            });
        });
    }

    /**
     * Open Modal
     */
    function openModal(modal) {
        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        trapFocus(modal);

        // Focus first focusable element
        const firstFocusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (firstFocusable) {
            firstFocusable.focus();
        }
    }

    /**
     * Close Modal
     */
    function closeModal(modal) {
        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
        removeFocusTrap();
    }

    /**
     * Trap Focus Within Element
     */
    function trapFocus(element) {
        const focusableElements = element.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );

        if (focusableElements.length === 0) return;

        const firstFocusable = focusableElements[0];
        const lastFocusable = focusableElements[focusableElements.length - 1];

        function handleTabKey(e) {
            if (e.key !== 'Tab') return;

            if (e.shiftKey) {
                if (document.activeElement === firstFocusable) {
                    e.preventDefault();
                    lastFocusable.focus();
                }
            } else {
                if (document.activeElement === lastFocusable) {
                    e.preventDefault();
                    firstFocusable.focus();
                }
            }
        }

        document.addEventListener('keydown', handleTabKey);
        element._focusTrapHandler = handleTabKey;
    }

    /**
     * Remove Focus Trap
     */
    function removeFocusTrap() {
        const elements = document.querySelectorAll('[class*="is-open"]');
        elements.forEach(function(element) {
            if (element._focusTrapHandler) {
                document.removeEventListener('keydown', element._focusTrapHandler);
                element._focusTrapHandler = null;
            }
        });
    }

    /**
     * Utility Functions
     */

    // Debounce function
    function debounce(func, wait, immediate) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            const later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func.apply(context, args);
        };
    }

    // Throttle function
    function throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // Export for global access if needed
    window.blpaczkaTheme = {
        openModal: openModal,
        closeModal: closeModal,
        validateField: validateField,
        debounce: debounce,
        throttle: throttle
    };

})();