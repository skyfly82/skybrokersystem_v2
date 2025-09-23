    </div><!-- #content -->

    <footer id="colophon" class="footer site-footer" role="contentinfo">
        <div class="container">
            <div class="footer__content">
                <div class="footer__section">
                    <h3><?php _e('Services', 'blpaczka'); ?></h3>
                    <nav class="footer-nav">
                        <a href="#" class="footer__link"><?php _e('Express Delivery', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Standard Shipping', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('International', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Package Tracking', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Bulk Shipping', 'blpaczka'); ?></a>
                    </nav>
                </div>

                <div class="footer__section">
                    <h3><?php _e('Support', 'blpaczka'); ?></h3>
                    <nav class="footer-nav">
                        <a href="#" class="footer__link"><?php _e('Contact Us', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('FAQ', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Shipping Guide', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Returns', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Claims', 'blpaczka'); ?></a>
                    </nav>
                </div>

                <div class="footer__section">
                    <h3><?php _e('Company', 'blpaczka'); ?></h3>
                    <nav class="footer-nav">
                        <a href="#" class="footer__link"><?php _e('About Us', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Careers', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Press', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Partners', 'blpaczka'); ?></a>
                        <a href="#" class="footer__link"><?php _e('Locations', 'blpaczka'); ?></a>
                    </nav>
                </div>

                <div class="footer__section">
                    <h3><?php _e('Contact Info', 'blpaczka'); ?></h3>
                    <div class="contact-info">
                        <p><strong><?php _e('Phone:', 'blpaczka'); ?></strong><br>
                        <a href="tel:+48123456789" class="footer__link">+48 123 456 789</a></p>

                        <p><strong><?php _e('Email:', 'blpaczka'); ?></strong><br>
                        <a href="mailto:info@blpaczka.com" class="footer__link">info@blpaczka.com</a></p>

                        <p><strong><?php _e('Address:', 'blpaczka'); ?></strong><br>
                        ul. Przykładowa 123<br>
                        00-001 Warszawa, Poland</p>
                    </div>
                </div>
            </div>

            <div class="footer__bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. <?php _e('All rights reserved.', 'blpaczka'); ?></p>
                <nav class="footer-legal">
                    <a href="#" class="footer__link"><?php _e('Privacy Policy', 'blpaczka'); ?></a>
                    <a href="#" class="footer__link"><?php _e('Terms of Service', 'blpaczka'); ?></a>
                    <a href="#" class="footer__link"><?php _e('Cookies', 'blpaczka'); ?></a>
                </nav>
            </div>
        </div>
    </footer>
</div><!-- #page -->

<?php wp_footer(); ?>

<!-- Custom JavaScript for Theme Functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');

    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function() {
            const expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', !expanded);
            navMenu.classList.toggle('is-open');
        });
    }

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Add scroll effect to header
    let lastScrollTop = 0;
    const header = document.querySelector('.header');

    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

        if (scrollTop > 100) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }

        lastScrollTop = scrollTop;
    });

    // Lazy loading for images
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(function(img) {
            imageObserver.observe(img);
        });
    }

    // Form validation enhancement
    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('<?php _e("Please fill in all required fields.", "blpaczka"); ?>');
            }
        });
    });
});
</script>

<style>
/* Additional mobile menu styles */
.menu-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: var(--space-2);
    color: var(--text-primary);
}

@media (max-width: 768px) {
    .menu-toggle {
        display: block;
    }

    .nav-menu {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: white;
        box-shadow: var(--shadow-lg);
        padding: var(--space-4);
    }

    .nav-menu.is-open {
        display: block;
    }

    .nav-menu a {
        display: block;
        padding: var(--space-3) 0;
        border-bottom: 1px solid var(--border);
    }
}

/* Header scroll effect */
.header.scrolled {
    background-color: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
}

/* Form error styles */
.error {
    border-color: var(--error) !important;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
}

/* Lazy loading styles */
img.lazy {
    opacity: 0;
    transition: opacity 0.3s;
}

img:not(.lazy) {
    opacity: 1;
}

/* Footer responsive styles */
@media (max-width: 768px) {
    .footer__content {
        grid-template-columns: repeat(2, 1fr);
        gap: var(--space-6);
    }

    .footer__bottom {
        text-align: center;
    }

    .footer-legal {
        margin-top: var(--space-4);
        display: flex;
        justify-content: center;
        gap: var(--space-4);
    }
}

@media (max-width: 480px) {
    .footer__content {
        grid-template-columns: 1fr;
    }
}
</style>

</body>
</html>