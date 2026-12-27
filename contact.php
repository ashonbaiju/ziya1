<?php
require_once 'security.php';
ziya_start_secure_session();
ziya_send_security_headers();
require_once 'db.php';

$message_sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ziya_verify_csrf()) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
        $email_raw = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : '';
        $subject = isset($_POST['subject']) && is_string($_POST['subject']) ? trim($_POST['subject']) : 'General Enquiry';
        $message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';

        // Strip CR/LF from single-line header fields to prevent email header injection
        $subject_clean = str_replace(["\r", "\n"], ' ', substr($subject, 0, 150));
        $email_clean = ($email_raw !== '' && filter_var($email_raw, FILTER_VALIDATE_EMAIL)) ? str_replace(["\r", "\n"], '', $email_raw) : '';

        if ($name === '' || $message === '') {
            $error = 'Name and Message are required.';
        } elseif ($email_raw !== '' && $email_clean === '') {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($name) > 150 || strlen($phone) > 50 || strlen($message) > 5000) {
            $error = 'One or more fields exceed the allowed length.';
        } else {
            // 1. Save to database (prepared statement)
            $stmt = $pdo->prepare("INSERT INTO enquiries (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
            $dbSuccess = $stmt->execute([$name, $email_clean, $phone, $subject_clean, $message]);

            // 2. Send email notification (safe fixed From header, validated Reply-To)
            $to = "baijuashon2@gmail.com";
            $email_subject = "New Contact Form Message: " . $subject_clean;

            $email_message = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px; }
                    h2 { color: #c49a6c; }
                    .info { margin: 15px 0; }
                    .label { font-weight: bold; color: #333; }
                    .message-box { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-top: 10px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>New Enquiry from ZIYA Designs</h2>
                    <div class='info'><span class='label'>Name:</span> " . h($name) . "</div>
                    <div class='info'><span class='label'>Email:</span> " . h($email_clean) . "</div>
                    <div class='info'><span class='label'>Phone:</span> " . h($phone) . "</div>
                    <div class='info'><span class='label'>Subject:</span> " . h($subject_clean) . "</div>
                    <div class='message-box'>
                        <span class='label'>Message:</span><br>
                        " . nl2br(h($message)) . "
                    </div>
                    <p style='margin-top: 20px; font-size: 12px; color: #888;'>Sent from ZIYA Designs Contact Form</p>
                </div>
            </body>
            </html>
            ";

            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8\r\n";
            $headers .= "From: noreply@ziyadesigns.com\r\n";
            if ($email_clean !== '') {
                $headers .= "Reply-To: " . $email_clean . "\r\n";
            }

            @mail($to, $email_subject, $email_message, $headers);

            if ($dbSuccess) {
                $message_sent = true;
            } else {
                $error = 'Failed to save message. Please try again later.';
            }
        }
    }
}

// Centralized tracking handled in db.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - ZIYA Designs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>

        /* Global Mobile UI Fragments (Hidden on Desktop) */
        .mobile-header, .mobile-app-bar, .side-drawer, .side-drawer-overlay {
            display: none !important;
        }

        @media (max-width: 768px) {
            .mobile-header {
                display: flex !important;
                justify-content: space-between;
                align-items: center;
                padding: 12px 20px;
                background: #fff;
                position: sticky;
                top: 0;
                z-index: 2000;
                box-shadow: 0 2px 10px rgba(0,0,0,0.02);
                transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .mobile-header.header-hidden { transform: translateY(-100%); }
            
             .mobile-app-bar {
                 position: fixed;
                 bottom: 0;
                 left: 0;
                 width: 100%;
                 background: #fff;
                 box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
                 display: flex !important;
                 justify-content: space-around;
                 align-items: center;
                 height: 65px;
                 z-index: 3000;
                 border-top: 1px solid #f9f9f9;
                 padding-bottom: env(safe-area-inset-bottom);
             }
 
             .app-bar-item {
                 display: flex;
                 flex-direction: column;
                 align-items: center;
                 color: #888;
                 text-decoration: none;
                 gap: 5px;
                 flex: 1;
                 font-size: 1.2rem;
                 transition: color 0.3s;
             }
 
             .app-bar-item span {
                 font-size: 0.65rem;
                 font-weight: 500;
             }
 
             .app-bar-item.active {
                 color: var(--accent-color);
             }

            .side-drawer-overlay {
                display: none;
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
                z-index: 4000; opacity: 0; transition: opacity 0.4s;
            }
            .side-drawer-overlay.active { display: block !important; opacity: 1; }

            .side-drawer {
                display: flex !important;
                position: fixed; top: 0; left: -300px; width: 300px; height: 100%;
                background: #fff; z-index: 4001; transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                padding: 40px 30px; box-shadow: 10px 0 30px rgba(0,0,0,0.1);
                flex-direction: column;
            }
            .side-drawer.active { transform: translateX(300px); }
        }

        /* Essential Drawer Layout (Applied when active even on Desktop if triggered) */
        .drawer-close { align-self: flex-end; font-size: 1.5rem; margin-bottom: 30px; cursor: pointer; color: #888; }
        .drawer-logo { margin-bottom: 40px; text-align: center; }
        .drawer-logo img { height: 50px; }
        .drawer-nav { display: flex; flex-direction: column; gap: 20px; }
        .drawer-nav-link { 
            font-size: 1.1rem; font-weight: 600; color: #111; text-decoration: none;
            display: flex; align-items: center; gap: 15px; padding: 10px 0;
            border-bottom: 1px solid #f9f9f9;
        }
        .drawer-nav-link i { width: 20px; color: #c49a6c; font-size: 1rem; }
        .drawer-footer { margin-top: auto; padding-top: 30px; font-size: 0.8rem; color: #aaa; text-align: center; }

        :root {
            --primary-color: #000;
            --accent-color: #c49a6c;
            --bg-light: #faf7f2;
            --font-heading: 'Cormorant Garamond', serif;
            --font-body: 'Inter', sans-serif;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-body); background: #fff; color: #333; line-height: 1.6; }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        /* Header Styles */
        .main-header {
            background: white;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid #f0f0f0;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo img { height: 50px; width: auto; }

        .main-nav ul { display: flex; gap: 40px; list-style: none; }
        .main-nav a { font-weight: 600; font-size: 0.8rem; letter-spacing: 1.5px; color: #111; text-decoration: none; transition: var(--transition); }
        .main-nav a:hover { color: var(--accent-color); }

        /* Page Header */
        .page-header {
            background: var(--bg-light);
            padding: 80px 0;
            text-align: center;
        }

        .page-header h1 {
            font-family: var(--font-heading);
            font-size: 3.5rem;
            margin-bottom: 15px;
        }

        .page-header p {
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Contact Section */
        .contact-section {
            padding: 80px 0;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 60px;
        }

        .mobile-header { display: none; }
        
        @media (max-width: 900px) {
            .contact-grid { grid-template-columns: 1fr; gap: 36px; }
        }

        @media (max-width: 768px) {
            .main-header { display: none !important; }
            .mobile-header .logo img { height: 38px; }
            .mobile-menu-trigger { font-size: 1.25rem; color: #111; cursor: pointer; padding: 5px; }
            .page-header { padding: 38px 0; }
            .page-header h1 { font-size: 2.2rem; margin-bottom: 10px; }
            .page-header p { font-size: 0.9rem; }
            .contact-section { padding: 36px 0; }
            .contact-info h2 { font-size: 1.8rem; margin-bottom: 16px; }
            .info-item { gap: 14px; margin-bottom: 20px; }
            .info-icon { width: 44px; height: 44px; flex-shrink: 0; font-size: 1.05rem; }
            .contact-form-card { padding: 22px 16px; border-radius: 14px; }
            .form-group input, .form-group textarea { font-size: 16px; }
            .mobile-app-bar .app-bar-item { font-size: 1.05rem; }
            .mobile-app-bar .app-bar-item span { font-size: 0.6rem; }
        }

        .contact-info h2 {
            font-family: var(--font-heading);
            font-size: 2.2rem;
            margin-bottom: 30px;
        }

        .info-item {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: var(--bg-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--accent-color);
        }

        .info-text h4 { font-weight: 600; margin-bottom: 5px; }
        .info-text p { color: #666; font-size: 0.95rem; }

        /* Form Styles */
        .contact-form-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05);
            border: 1px solid #f0f0f0;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; }
        }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 0.9rem; }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 18px;
            border: 1px solid #eee;
            border-radius: 10px;
            font-family: inherit;
            transition: var(--transition);
            background: #f9f9f9;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(196, 154, 108, 0.1);
        }

        .btn-send {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            font-size: 1rem;
        }

        .btn-send:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .success-msg i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #28a745;
        }
        
        .success-msg h3 {
            margin-bottom: 10px;
        }
        
        .success-msg p {
            margin-bottom: 20px;
        }

    </style>
</head>
<body>
    <!-- Mobile Header -->
    <div class="mobile-header">
        <div class="mobile-menu-trigger" onclick="toggleDrawer(true)">
            <i class="fas fa-bars"></i>
        </div>
        <div class="logo">
            <a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs"></a>
        </div>
        <div style="display: flex; gap: 20px; font-size: 1.1rem; align-items: center;">
            <a href="wishlist.php" class="header-wishlist-icon"><i class="far fa-heart"></i></a>
            <a href="profile.php"><i class="far fa-user"></i></a>
        </div>
    </div>

    <!-- Header -->
    <header class="main-header">
        <div class="container header-content">
            <div class="logo">
                <a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs" onerror="this.src='https://placehold.co/200x60?text=ZIYA+Designs'"></a>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php">HOME</a></li>
                    <li><a href="collections.php">COLLECTIONS</a></li>
                    <li><a href="contact.php" style="color: var(--accent-color);">CONTACT US</a></li>
                </ul>
            </nav>
            <div style="display: flex; gap: 20px; font-size: 1.1rem; align-items: center;">
                <a href="collections.php"><i class="fas fa-search"></i></a>
                <a href="profile.php"><i class="far fa-user"></i></a>
                <a href="wishlist.php" class="header-wishlist-icon"><i class="far fa-heart"></i></a>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Get In Touch</h1>
            <p>Have a question or looking for a custom-stitched masterpiece? Our designers are here to help you bring your vision to life.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-grid">
                <div class="contact-info">
                    <h2>Visit Our Boutique</h2>
                    <p style="margin-bottom: 40px; color: #666;">Experience the elegance of Kerala's heritage in person. Visit our design studio for personalized consultations and measurements.</p>

                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="info-text">
                            <h4>Our Location</h4>
                            <p>ZIYA Designs Studio<br>Kochi, Kerala, India</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="info-text">
                            <h4>Call Us</h4>
                            <p>+91 80787 20263</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon"><i class="far fa-envelope"></i></div>
                        <div class="info-text">
                            <h4>Email Us</h4>
                            <p>ziyadesigns@gmail.com</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon"><i class="fab fa-whatsapp"></i></div>
                        <div class="info-text">
                            <h4>WhatsApp</h4>
                            <p>Instant support available</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon"><i class="fab fa-instagram"></i></div>
                        <div class="info-text">
                            <h4>Instagram</h4>
                            <p><a href="https://www.instagram.com/ziya_designs_stories/" target="_blank" rel="noopener noreferrer" style="color: var(--accent-color); text-decoration: none;">@ziya_designs_stories</a></p>
                        </div>
                    </div>
                </div>

                <div class="contact-form-container">
                    <?php if ($message_sent): ?>
                        <div class="success-msg">
                            <i class="fas fa-check-circle"></i>
                            <h3>Message Sent Successfully!</h3>
                            <p>Thank you for reaching out. Our team will get back to you shortly.</p>
                            <a href="index.php" class="btn-send" style="display: inline-block; margin-top: 20px; text-decoration: none; text-align: center; width: auto; padding: 12px 30px;">Back to Home</a>
                        </div>
                    <?php else: ?>
                        <div class="contact-form-card">
                            <?php if ($error): ?>
                                <p style="color: #e74c3c; margin-bottom: 20px; background: #ffeaea; padding: 10px; border-radius: 8px;"><?php echo htmlspecialchars($error); ?></p>
                            <?php endif; ?>
                            <form action="contact.php" method="POST">
                                <?= ziya_csrf_field() ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Your Name *</label>
                                        <input type="text" name="name" maxlength="150" placeholder="John Doe" required value="<?= isset($_POST['name']) && is_string($_POST['name']) ? h($_POST['name']) : '' ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Email Address</label>
                                        <input type="email" name="email" maxlength="254" placeholder="john@example.com" value="<?= isset($_POST['email']) && is_string($_POST['email']) ? h($_POST['email']) : '' ?>">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="text" name="phone" maxlength="50" placeholder="+91 00000 00000" value="<?= isset($_POST['phone']) && is_string($_POST['phone']) ? h($_POST['phone']) : '' ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Subject</label>
                                        <input type="text" name="subject" maxlength="150" placeholder="Custom Order / Inquiry" value="<?= isset($_POST['subject']) && is_string($_POST['subject']) ? h($_POST['subject']) : 'General Enquiry' ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Your Message *</label>
                                    <textarea name="message" rows="5" maxlength="5000" placeholder="How can we help you?" required><?= isset($_POST['message']) && is_string($_POST['message']) ? h($_POST['message']) : '' ?></textarea>
                                </div>
                                <button type="submit" class="btn-send">Send Message</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Mobile App Bottom Nav -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item header-wishlist-icon"><i class="far fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
        <a href="contact.php" class="app-bar-item active"><i class="fas fa-envelope"></i><span>Contact</span></a>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        function toggleDrawer(open) {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            if (open) {
                overlay.style.display = 'block';
                setTimeout(() => {
                    overlay.classList.add('active');
                    drawer.classList.add('active');
                }, 10);
                document.body.style.overflow = 'hidden';
            } else {
                overlay.classList.remove('active');
                drawer.classList.remove('active');
                setTimeout(() => {
                    overlay.style.display = 'none';
                }, 400);
                document.body.style.overflow = '';
            }
        }
    </script>

    <!-- Mobile Side Drawer -->
    <div class="side-drawer-overlay" id="drawerOverlay" onclick="toggleDrawer(false)"></div>
    <div class="side-drawer" id="sideDrawer">
        <div class="drawer-close" onclick="toggleDrawer(false)"><i class="fas fa-times"></i></div>
        <div class="drawer-logo">
            <img src="logo_new1.png" alt="ZIYA Designs">
        </div>
        <nav class="drawer-nav">
            <a href="index.php" class="drawer-nav-link"><i class="fas fa-home"></i> HOME</a>
            <a href="collections.php" class="drawer-nav-link"><i class="fas fa-shopping-bag"></i> SHOP</a>
            <a href="wishlist.php" class="drawer-nav-link"><i class="fas fa-heart"></i> WISHLIST</a>
            <a href="profile.php" class="drawer-nav-link"><i class="fas fa-user"></i> MY PROFILE</a>
            <a href="contact.php" class="drawer-nav-link"><i class="fas fa-envelope"></i> CONTACT US</a>
        </nav>
    </div>

</body>
</html>
