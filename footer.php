<?php
// footer.php - Standalone footer component
?>
<style>
    /* ===== FOOTER STYLES ===== */
    .footer {
        background: #0a0a0a;
        color: #aaa;
        padding: 70px 0 30px;
        font-family: 'Inter', sans-serif;
    }

    .footer-container {
        max-width: 1400px;
        margin: auto;
        padding: 0 30px;
    }

    /* Brand */
    .footer-brand {
        margin-bottom: 40px;
        text-align: center;
    }

    .footer-heading {
        color: #fce8cd;
        font-size: 1.25rem;
        margin-bottom: 25px;
        font-weight: 600;
        letter-spacing: 0.5px;
        font-family: 'Inter', sans-serif;
    }

    .footer-brand p {
        font-size: 0.9rem;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    /* Desktop Columns */
    .footer-accordion.desktop-view {
        display: flex;
        justify-content: space-between;
        gap: 40px;
    }

    .footer-column {
        flex: 1;
    }

    .footer-links {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .footer-links a {
        color: #aaa;
        font-size: 0.9rem;
        transition: 0.3s;
        text-decoration: none;
    }

    .footer-links a:hover {
        color: #c49a6c;
        transform: translateX(5px);
    }

    /* Mobile Accordion */
    .footer-accordion.mobile-view {
        display: none;
    }

    .footer-accordion-item {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .footer-accordion-header {
        display: flex;
        justify-content: space-between;
        padding: 18px 0;
        cursor: pointer;
        color: #fce8cd;
        font-weight: 500;
        font-size: 1.05rem;
    }

    .footer-accordion-header i {
        transition: 0.3s;
        font-size: 0.9rem;
    }

    .footer-accordion-header.active i {
        transform: rotate(180deg);
    }

    .footer-accordion-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.4s ease;
    }

    /* Bottom */
    .footer-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        text-align: center;
        margin-top: 50px;
        padding-top: 25px;
        font-size: 0.8rem;
        color: #777;
    }

    /* PC Screen Alignment (Desktop Layout) */
    @media (min-width: 769px) {
        .footer-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 50px;
        }

        .footer-brand {
            text-align: left;
            flex: 0 0 30%;
            margin-bottom: 0;
            padding-right: 20px;
        }

        .footer-accordion.desktop-view {
            flex: 1;
            display: flex;
            justify-content: space-between;
            margin-top: 0;
            width: auto;
        }

        .footer-column {
            flex: 1;
            min-width: 150px;
        }
    }

    /* Large PC Screens */
    @media (min-width: 1200px) {
        .footer-container {
            gap: 80px;
            padding: 0 50px;
        }

        .footer-heading {
            font-size: 1.3rem;
            margin-bottom: 30px;
        }

        .footer-links {
            gap: 18px;
        }

        .footer-links a {
            font-size: 0.95rem;
        }
    }

    .footer-brand-socials {
        display: flex;
        gap: 15px;
        margin-top: 20px;
        justify-content: flex-start;
    }

    .footer-brand-socials a {
        color: #fff;
        font-size: 1.25rem;
        transition: color 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
    }

    .footer-brand-socials a:hover {
        color: #c49a6c;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .footer {
            padding: 45px 0 calc(85px + env(safe-area-inset-bottom));
        }

        .footer-container {
            display: block;
            padding: 0 20px;
            gap: 0;
        }

        .footer-brand {
            margin-bottom: 25px;
            text-align: center;
        }

        .footer-brand-socials {
            justify-content: center;
        }

        .footer-heading::after {
            content: none !important;
        }

        .footer-accordion.desktop-view {
            display: none;
        }

        .footer-accordion.mobile-view {
            display: block;
        }

        .footer-accordion-content .footer-links {
            max-height: none !important;
            opacity: 1 !important;
            overflow: visible !important;
            margin-bottom: 0 !important;
            gap: 12px;
        }

        .footer-accordion-content .footer-links a {
            padding: 4px 0;
            font-size: 0.92rem;
        }

        .footer-bottom {
            margin-top: 28px;
            padding-top: 20px;
        }
    }
</style>

<footer class="footer">
    <div class="footer-container">

        <!-- Brand -->
        <div class="footer-brand">
            <h3 class="footer-heading" style="color: #fff; font-size: 1.5rem; letter-spacing: 1px;">ZIYA Designs</h3>
            <p>Celebrating Kerala's heritage through handcrafted elegance and custom-designed garments that blend
                tradition with modern sophistication.</p>
            <div class="footer-brand-socials">
                <a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer"
                    aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                <a href="https://wa.me/918078720263" target="_blank" rel="noopener noreferrer"
                    aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>

        <!-- Desktop -->
        <div class="footer-accordion desktop-view">
            <div class="footer-column">
                <h3 class="footer-heading">Explore</h3>
                <div class="footer-links">
                    <a href="index.php">Home</a>
                    <a href="collections.php">All Collections</a>
                    <a href="index.php#new-arrivals">New Arrivals</a>
                    <a href="wishlist.php">Wishlist</a>
                </div>
            </div>

            <div class="footer-column">
                <h3 class="footer-heading">Assistance</h3>
                <div class="footer-links">
                    <a href="contact.php">Contact Us</a>
                    <a href="#">Size Guide</a>
                    <a href="#">Shipping Info</a>
                    <a href="#">Returns & Exchanges</a>
                </div>
            </div>

            <div class="footer-column">
                <h3 class="footer-heading">Contact</h3>
                <div class="footer-links">
                    <a href="mailto:ziyadesigns@gmail.com"><i class="far fa-envelope" style="width: 20px;"></i>
                        ziyadesigns@gmail.com</a>
                    <a href="tel:+918078720263"><i class="fas fa-phone-alt" style="width: 20px;"></i> +91 80787
                        20263</a>
                    <a href="https://wa.me/918078720263" target="_blank" rel="noopener noreferrer" style="color: #25D366;"><i class="fab fa-whatsapp"
                            style="width: 20px;"></i> WhatsApp Us</a>
                    <a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"
                            style="width: 20px;"></i> @ziya_designs_stories</a>
                </div>
            </div>
        </div>

        <!-- Mobile Accordion -->
        <div class="footer-accordion mobile-view">

            <div class="footer-accordion-item">
                <div class="footer-accordion-header" data-id="1">
                    Explore <i class="fas fa-chevron-down"></i>
                </div>
                <div class="footer-accordion-content">
                    <div class="footer-links" style="padding-bottom: 20px;">
                        <a href="index.php">Home</a>
                        <a href="collections.php">All Collections</a>
                        <a href="index.php#new-arrivals">New Arrivals</a>
                        <a href="wishlist.php">Wishlist</a>
                    </div>
                </div>
            </div>

            <div class="footer-accordion-item">
                <div class="footer-accordion-header" data-id="2">
                    Assistance <i class="fas fa-chevron-down"></i>
                </div>
                <div class="footer-accordion-content">
                    <div class="footer-links" style="padding-bottom: 20px;">
                        <a href="contact.php">Contact Us</a>
                        <a href="#">Size Guide</a>
                        <a href="#">Shipping Info</a>
                        <a href="#">Returns & Exchanges</a>
                    </div>
                </div>
            </div>

            <div class="footer-accordion-item">
                <div class="footer-accordion-header" data-id="3">
                    Contact <i class="fas fa-chevron-down"></i>
                </div>
                <div class="footer-accordion-content">
                    <div class="footer-links" style="padding-bottom: 20px;">
                        <a href="mailto:ziyadesigns@gmail.com"><i class="far fa-envelope" style="width: 20px;"></i>
                            ziyadesigns@gmail.com</a>
                        <a href="tel:+918078720263"><i class="fas fa-phone-alt" style="width: 20px;"></i> +91 80787
                            20263</a>
                        <a href="https://wa.me/918078720263" target="_blank" rel="noopener noreferrer" style="color: #25D366;"><i class="fab fa-whatsapp"
                                style="width: 20px;"></i> WhatsApp Us</a>
                        <a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"
                                style="width: 20px;"></i> @ziya_designs_stories</a>
                    </div>
                </div>
            </div>

        </div>

        <!-- Bottom -->
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> ZIYA Designs. All rights reserved.</p>
        </div>

    </div>
</footer>

<script>
    // ===== FOOTER ACCORDION JS =====
    document.querySelectorAll('.footer-accordion-header').forEach(header => {
        header.addEventListener('click', () => {
            header.classList.toggle('active');
            const content = header.nextElementSibling;
            if (content.style.maxHeight) {
                content.style.maxHeight = null;
            } else {
                content.style.maxHeight = content.scrollHeight + "px";
            }
        });
    });
</script>