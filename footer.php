<?php
// footer.php - Standalone footer component
?>
<style>
    /* ===== FOOTER STYLES (Single Source of Truth) ===== */
    .footer {
        background: #0a0a0a;
        color: #aaa;
        padding: 64px 0 28px;
        font-family: 'Inter', sans-serif;
    }

    .footer .footer-container {
        max-width: 1320px;
        margin: 0 auto;
        padding: 0 30px;
        display: block;
    }

    .footer .footer-top {
        display: block;
    }

    /* Brand */
    .footer .footer-brand {
        margin-bottom: 32px;
        text-align: center;
    }

    .footer .footer-heading {
        color: #fce8cd;
        font-size: 1.15rem;
        margin: 0 0 20px;
        font-weight: 600;
        letter-spacing: 0.5px;
        font-family: 'Inter', sans-serif;
        text-transform: none;
    }

    .footer .footer-heading::after {
        content: none !important;
    }

    .footer .footer-brand p {
        font-size: 0.9rem;
        line-height: 1.7;
        color: #aaa;
        margin: 0 0 18px;
        max-width: 340px;
        margin-left: auto;
        margin-right: auto;
    }

    .footer .footer-brand-socials {
        display: flex;
        gap: 12px;
        margin-top: 18px;
        justify-content: center;
    }

    .footer .footer-brand-socials a {
        color: #fff;
        font-size: 1.15rem;
        transition: color 0.3s, background 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
        text-decoration: none;
    }

    .footer .footer-brand-socials a:hover {
        color: #c49a6c;
        background: rgba(255, 255, 255, 0.14);
    }

    /* Desktop Columns */
    .footer .footer-accordion.desktop-view {
        display: grid;
        grid-template-columns: 1fr 1fr 1.4fr;
        gap: 36px;
    }

    .footer .footer-column {
        min-width: 0;
    }

    .footer .footer-links {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start;
        gap: 13px;
        margin: 0;
        padding: 0;
        opacity: 1 !important;
        max-height: none !important;
        overflow: visible !important;
    }

    .footer .footer-links a {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #aaa;
        font-size: 0.92rem;
        line-height: 1.45;
        text-decoration: none;
        padding: 2px 0;
        transition: color 0.25s, transform 0.25s;
    }

    .footer .footer-links a i {
        width: 18px;
        min-width: 18px;
        text-align: center;
        flex-shrink: 0;
        font-size: 0.95rem;
    }

    .footer .footer-links a span {
        white-space: nowrap;
    }

    .footer .footer-links a:hover {
        color: #c49a6c;
        transform: translateX(4px);
        padding-left: 0 !important;
    }

    /* Mobile Accordion */
    .footer .footer-accordion.mobile-view {
        display: none;
    }

    .footer .footer-accordion-item {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .footer .footer-accordion-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 0;
        cursor: pointer;
        color: #fce8cd;
        font-weight: 500;
        font-size: 1rem;
    }

    .footer .footer-accordion-header i {
        transition: transform 0.3s;
        font-size: 0.85rem;
    }

    .footer .footer-accordion-header.active i {
        transform: rotate(180deg);
    }

    .footer .footer-accordion-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.35s ease;
    }

    /* Bottom copyright bar - always spans full width */
    .footer .footer-bottom {
        width: 100%;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        text-align: center;
        margin-top: 44px;
        padding-top: 22px;
        font-size: 0.82rem;
        color: #777;
    }

    .footer .footer-bottom p {
        margin: 0;
    }

    /* Desktop & Tablet Layout */
    @media (min-width: 769px) {
        .footer .footer-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 48px;
        }

        .footer .footer-brand {
            text-align: left;
            flex: 0 0 28%;
            margin-bottom: 0;
            padding-right: 12px;
        }

        .footer .footer-brand p {
            margin-left: 0;
            margin-right: 0;
        }

        .footer .footer-brand-socials {
            justify-content: flex-start;
        }

        .footer .footer-accordion.desktop-view {
            flex: 1;
            min-width: 0;
        }
    }

    @media (min-width: 769px) and (max-width: 1024px) {
        .footer .footer-container {
            padding: 0 24px;
        }

        .footer .footer-top {
            gap: 28px;
        }

        .footer .footer-brand {
            flex: 0 0 26%;
            padding-right: 0;
        }

        .footer .footer-accordion.desktop-view {
            grid-template-columns: 0.9fr 0.95fr 1.45fr;
            gap: 20px;
        }

        .footer .footer-links a {
            font-size: 0.86rem;
        }
    }

    @media (min-width: 1200px) {
        .footer .footer-container {
            padding: 0 48px;
        }

        .footer .footer-top {
            gap: 72px;
        }

        .footer .footer-heading {
            font-size: 1.25rem;
            margin-bottom: 24px;
        }

        .footer .footer-links {
            gap: 15px;
        }

        .footer .footer-links a {
            font-size: 0.94rem;
        }
    }

    /* Mobile Layout */
    @media (max-width: 768px) {
        .footer {
            padding: 44px 0 calc(85px + env(safe-area-inset-bottom));
        }

        .footer .footer-container {
            padding: 0 20px;
        }

        .footer .footer-brand {
            margin-bottom: 24px;
            text-align: center;
        }

        .footer .footer-brand-socials {
            justify-content: center;
        }

        .footer .footer-accordion.desktop-view {
            display: none !important;
        }

        .footer .footer-accordion.mobile-view {
            display: block !important;
        }

        .footer .footer-accordion-content .footer-links {
            gap: 10px;
            padding: 2px 0 18px;
        }

        .footer .footer-accordion-content .footer-links a {
            display: flex;
            width: 100%;
            padding: 6px 0;
            font-size: 0.92rem;
        }

        .footer .footer-bottom {
            margin-top: 26px;
            padding-top: 18px;
        }
    }
</style>

<footer class="footer">
    <div class="footer-container">
        <div class="footer-top">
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

            <!-- Desktop Columns -->
            <div class="footer-accordion desktop-view">
                <div class="footer-column">
                    <h3 class="footer-heading">Explore</h3>
                    <div class="footer-links">
                        <a href="index.php"><span>Home</span></a>
                        <a href="collections.php"><span>All Collections</span></a>
                        <a href="index.php#new-arrivals"><span>New Arrivals</span></a>
                        <a href="wishlist.php"><span>Wishlist</span></a>
                    </div>
                </div>

                <div class="footer-column">
                    <h3 class="footer-heading">Assistance</h3>
                    <div class="footer-links">
                        <a href="contact.php"><span>Contact Us</span></a>
                        <a href="#"><span>Size Guide</span></a>
                        <a href="#"><span>Shipping Info</span></a>
                        <a href="#"><span>Returns &amp; Exchanges</span></a>
                    </div>
                </div>

                <div class="footer-column">
                    <h3 class="footer-heading">Contact</h3>
                    <div class="footer-links">
                        <a href="mailto:ziyadesigns@gmail.com"><i class="far fa-envelope"></i><span>ziyadesigns@gmail.com</span></a>
                        <a href="tel:+918078720263"><i class="fas fa-phone-alt"></i><span>+91 80787 20263</span></a>
                        <a href="https://wa.me/918078720263" target="_blank" rel="noopener noreferrer" style="color: #25D366;"><i class="fab fa-whatsapp"></i><span>WhatsApp Us</span></a>
                        <a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"></i><span>@ziya_designs_stories</span></a>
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
                        <div class="footer-links">
                            <a href="index.php"><span>Home</span></a>
                            <a href="collections.php"><span>All Collections</span></a>
                            <a href="index.php#new-arrivals"><span>New Arrivals</span></a>
                            <a href="wishlist.php"><span>Wishlist</span></a>
                        </div>
                    </div>
                </div>

                <div class="footer-accordion-item">
                    <div class="footer-accordion-header" data-id="2">
                        Assistance <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="footer-accordion-content">
                        <div class="footer-links">
                            <a href="contact.php"><span>Contact Us</span></a>
                            <a href="#"><span>Size Guide</span></a>
                            <a href="#"><span>Shipping Info</span></a>
                            <a href="#"><span>Returns &amp; Exchanges</span></a>
                        </div>
                    </div>
                </div>

                <div class="footer-accordion-item">
                    <div class="footer-accordion-header" data-id="3">
                        Contact <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="footer-accordion-content">
                        <div class="footer-links">
                            <a href="mailto:ziyadesigns@gmail.com"><i class="far fa-envelope"></i><span>ziyadesigns@gmail.com</span></a>
                            <a href="tel:+918078720263"><i class="fas fa-phone-alt"></i><span>+91 80787 20263</span></a>
                            <a href="https://wa.me/918078720263" target="_blank" rel="noopener noreferrer" style="color: #25D366;"><i class="fab fa-whatsapp"></i><span>WhatsApp Us</span></a>
                            <a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"></i><span>@ziya_designs_stories</span></a>
                        </div>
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
