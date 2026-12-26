<?php
// profile.php - User Profile / Account Overview
session_start();
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - ZIYA Designs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Global Mobile UI Fragments (Hidden on Desktop) */
        .mobile-header,
        .mobile-app-bar,
        .side-drawer,
        .side-drawer-overlay {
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
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
                transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .mobile-header.header-hidden {
                transform: translateY(-100%);
            }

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
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(4px);
                z-index: 4000;
                opacity: 0;
                transition: opacity 0.4s;
            }

            .side-drawer-overlay.active {
                display: block !important;
                opacity: 1;
            }

            .side-drawer {
                display: flex !important;
                position: fixed;
                top: 0;
                left: -300px;
                width: 300px;
                height: 100%;
                background: #fff;
                z-index: 4001;
                transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                padding: 40px 30px;
                box-shadow: 10px 0 30px rgba(0, 0, 0, 0.1);
                flex-direction: column;
            }

            .side-drawer.active {
                transform: translateX(300px);
            }
        }

        /* Essential Drawer Layout (Applied when active even on Desktop if triggered) */
        .drawer-close {
            align-self: flex-end;
            font-size: 1.5rem;
            margin-bottom: 30px;
            cursor: pointer;
            color: #888;
        }

        .drawer-logo {
            margin-bottom: 40px;
            text-align: center;
        }

        .drawer-logo img {
            height: 50px;
        }

        .drawer-nav {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .drawer-nav-link {
            font-size: 1.1rem;
            font-weight: 600;
            color: #111;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #f9f9f9;
        }

        .drawer-nav-link i {
            width: 20px;
            color: #c49a6c;
            font-size: 1rem;
        }

        .drawer-footer {
            margin-top: auto;
            padding-top: 30px;
            font-size: 0.8rem;
            color: #aaa;
            text-align: center;
        }

        :root {
            --primary-color: #111;
            --accent-color: #c49a6c;
            --text-color: #333;
            --bg-light: #fff;
            --font-heading: 'Cormorant Garamond', serif;
            --font-body: 'Inter', sans-serif;
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            color: var(--text-color);
            background-color: #fcfcfc;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        .main-header {
            background: #fff;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .main-header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo img {
            height: 55px;
            width: auto;
            object-fit: contain;
        }

        .main-nav ul {
            display: flex;
            gap: 40px;
            list-style: none;
        }

        .main-nav a {
            font-weight: 600;
            font-size: 0.8rem;
            letter-spacing: 1.5px;
            color: #111;
            text-decoration: none;
        }

        .main-nav a:hover {
            color: var(--accent-color);
        }

        .header-actions {
            display: flex;
            gap: 25px;
            align-items: center;
            font-size: 1.1rem;
        }

        .profile-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
            margin-top: 60px;
            margin-bottom: 80px;
        }

        /* Sidebar */
        .profile-sidebar {
            background: #fff;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            height: fit-content;
        }

        .user-avatar {
            width: 100px;
            height: 100px;
            background: #f0f0f0;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #ccc;
        }

        .user-info {
            text-align: center;
            margin-bottom: 30px;
        }

        .user-info h2 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .user-info p {
            font-size: 0.85rem;
            color: #999;
        }

        .profile-nav {
            list-style: none;
        }

        .profile-nav li {
            margin-bottom: 10px;
        }

        .profile-nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 0.9rem;
            color: #666;
            transition: 0.3s;
        }

        .profile-nav-link:hover,
        .profile-nav-link.active {
            background: #faf7f2;
            color: var(--accent-color);
            font-weight: 600;
        }

        /* Main Content */
        .profile-content {
            background: #fff;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        }

        .section-header {
            margin-bottom: 30px;
            border-bottom: 1px solid #f0f0f0;
            padding-bottom: 15px;
        }

        .section-header h1 {
            font-family: var(--font-heading);
            font-size: 2.2rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .info-item label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #aaa;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .info-item p {
            font-weight: 500;
            font-size: 1rem;
            color: #333;
        }

        .feature-coming-soon {
            background: #fdfdfd;
            border: 1px dashed #ddd;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
            margin-top: 40px;
        }

        .feature-coming-soon i {
            font-size: 2.5rem;
            color: #eee;
            margin-bottom: 15px;
        }







        .mobile-header {
            display: none;
        }

        @media (max-width: 900px) {
            .profile-layout {
                grid-template-columns: 1fr;
            }

            .profile-sidebar {
                display: none;
            }

            /* On mobile, let's keep it simple for now */

            .main-header {
                display: none !important;
            }

            .mobile-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 12px 20px;
                background: #fff;
                position: sticky;
                top: 0;
                z-index: 2000;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            }

            .mobile-menu-trigger {
                font-size: 1.25rem;
                color: #111;
                cursor: pointer;
                padding: 5px;
            }

            /* Side Drawer Styles */
            .side-drawer-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(4px);
                z-index: 4000;
                display: none;
                opacity: 0;
                transition: opacity 0.4s;
            }

            .side-drawer-overlay.active {
                display: block;
                opacity: 1;
            }

            .side-drawer {
                position: fixed;
                top: 0;
                left: -300px;
                width: 300px;
                height: 100%;
                background: #fff;
                z-index: 4001;
                transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                padding: 40px 30px;
                box-shadow: 10px 0 30px rgba(0, 0, 0, 0.1);
                display: flex;
                flex-direction: column;
            }

            .side-drawer.active {
                transform: translateX(300px);
            }

            .drawer-close {
                align-self: flex-end;
                font-size: 1.5rem;
                margin-bottom: 30px;
                cursor: pointer;
                color: #888;
            }

            .drawer-logo {
                margin-bottom: 40px;
                text-align: center;
            }

            .drawer-logo img {
                height: 50px;
            }

            .drawer-nav {
                display: flex;
                flex-direction: column;
                gap: 20px;
            }

            .drawer-nav-link {
                font-size: 1.1rem;
                font-weight: 600;
                color: #111;
                text-decoration: none;
                display: flex;
                align-items: center;
                gap: 15px;
                padding: 10px 0;
                border-bottom: 1px solid #f9f9f9;
            }

            .drawer-nav-link i {
                width: 20px;
                color: var(--accent-color);
                font-size: 1rem;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>




    <main class="container">
        <div class="profile-layout">
            <!-- Sidebar -->
            <aside class="profile-sidebar">
                <div class="user-avatar">
                    <i class="far fa-user"></i>
                </div>
                <div class="user-info">
                    <h2>Guest User</h2>
                    <p>Verified Member</p>
                </div>
                <ul class="profile-nav">
                    <li><a href="#" class="profile-nav-link active"><i class="fas fa-th-large"></i> Overview</a></li>
                    <li><a href="wishlist.php" class="profile-nav-link"><i class="far fa-heart"></i> Wishlist</a></li>
                    <li><a href="#" class="profile-nav-link"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
                    <li><a href="contact.php" class="profile-nav-link"><i class="fas fa-headset"></i> Support</a></li>
                </ul>
            </aside>

            <!-- Main Content -->
            <div class="profile-content">
                <div class="section-header">
                    <h1>Account Overview</h1>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <label>Member Name</label>
                        <p>Ziya Designs Guest</p>
                    </div>
                    <div class="info-item">
                        <label>Join Date</label>
                        <p>April 2024</p>
                    </div>
                    <div class="info-item">
                        <label>Shipping Region</label>
                        <p>Kerala, India</p>
                    </div>

                </div>

                <div class="feature-coming-soon">
                    <i class="fas fa-clock"></i>
                    <h3>Order History Coming Soon</h3>
                    <p style="color: #999; font-size: 0.9rem; margin-top: 10px;">We are migrating your previous orders
                        to our new platform. Please check back next week.</p>
                </div>

                <div style="margin-top: 50px; text-align: center;">
                    <a href="admin.php" style="font-size: 0.85rem; color: #999; text-decoration: underline;">Switch to
                        Admin Dashboard</a>
                </div>
            </div>
        </div>
    </main>

    <!-- Mobile App Bottom Nav -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item header-wishlist-icon"><i
                class="far fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item active"><i class="fas fa-user"></i><span>Profile</span></a>
        <a href="contact.php" class="app-bar-item"><i class="fas fa-envelope"></i><span>Contact</span></a>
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