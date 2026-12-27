<?php
// wishlist.php - User's saved collections
session_start();
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - ZIYA Designs</title>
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
                display: flex !important;
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background-color: #fff;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
                z-index: 3000;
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
            background-color: var(--bg-light);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .page-hero {
            background: #fff;
            padding: 100px 0 60px;
            text-align: center;
            border-bottom: 1px solid #f5f5f5;
            margin-bottom: 80px;
        }

        .page-hero h1 {
            font-family: var(--font-heading);
            font-size: 4rem;
            font-weight: 500;
            margin-bottom: 20px;
            letter-spacing: -1px;
        }

        .page-hero p {
            color: #888;
            letter-spacing: 2px;
            font-weight: 400;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 50px 30px;
            margin-bottom: 120px;
        }

        .product-card {
            position: relative;
            background: #fff;
            transition: var(--transition);
        }

        .img-container {
            aspect-ratio: 3/4;
            background: #fdfdfd;
            overflow: hidden;
            position: relative;
            margin-bottom: 25px;
        }

        .img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.8s cubic-bezier(0.2, 0, 0.2, 1);
        }

        .product-card:hover .img-container img {
            transform: scale(1.08);
        }

        .remove-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #fff;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #111;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: var(--transition);
            z-index: 10;
        }

        .remove-btn:hover {
            background: #111;
            color: #fff;
            transform: rotate(90deg);
        }

        .product-info {
            text-align: left;
        }

        .product-title {
            font-family: var(--font-heading);
            font-weight: 500;
            font-size: 1.3rem;
            margin-bottom: 8px;
            display: block;
            color: #111;
        }

        .product-price {
            color: var(--accent-color);
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .empty-state {
            text-align: center;
            padding: 150px 0;
            display: none;
        }

        .empty-state i {
            font-size: 5rem;
            color: #f5f5f5;
            margin-bottom: 30px;
        }

        .empty-state h2 {
            font-family: var(--font-heading);
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .empty-state p {
            color: #888;
            margin-bottom: 40px;
        }

        .btn-shop {
            display: inline-block;
            background: #111;
            color: #fff;
            padding: 18px 45px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: var(--transition);
        }

        .btn-shop:hover {
            background: var(--accent-color);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(196, 154, 108, 0.2);
        }

        @media (max-width: 1024px) {
            .wishlist-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 30px 20px;
            }

            .page-hero h1 {
                font-size: 3rem;
            }
        }

        .profile-nav-link:hover,
        .profile-nav-link.active {
            background: #faf7f2;
            color: var(--accent-color);
            font-weight: 600;
        }

        /* Essential Desktop Header CSS from index.php */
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

        .mobile-menu-btn {
            display: none;
            cursor: pointer;
        }

        /* Essential Mobile UI CSS from index.php */
        @media (max-width: 768px) {
            .main-header {
                display: none !important;
            }

            .mobile-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 20px;
                background: #fff;
                position: sticky;
                top: 0;
                z-index: 1000;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            }

            .mobile-header .logo img {
                height: 45px;
                width: auto;
                object-fit: contain;
            }

            .mobile-header-actions {
                display: flex;
                gap: 20px;
                align-items: center;
                color: #222;
                font-size: 1.1rem;
            }

            .mobile-app-bar {
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background: #fff;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
                display: flex;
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
                transition: color 0.3s;
                height: 100%;
                justify-content: center;
            }

            .app-bar-item i {
                font-size: 1.2rem;
            }

            .app-bar-item span {
                font-size: 0.65rem;
                font-weight: 500;
                font-family: var(--font-body);
            }

            .app-bar-item.active {
                color: var(--accent-color);
            }

            .container {
                padding: 0 14px;
            }

            .page-hero {
                padding: 36px 0 26px;
                margin-bottom: 28px;
            }

            .page-hero h1 {
                font-size: 2.1rem;
                margin-bottom: 8px;
            }

            .page-hero p {
                font-size: 0.72rem;
                letter-spacing: 1px;
            }

            .wishlist-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px 12px;
                margin-bottom: 40px;
            }

            .img-container {
                margin-bottom: 10px;
                border-radius: 8px;
            }

            .remove-btn {
                top: 8px;
                right: 8px;
                width: 32px;
                height: 32px;
                font-size: 0.85rem;
            }

            .product-title {
                font-size: 0.95rem;
                line-height: 1.3;
            }

            .product-price {
                font-size: 0.72rem;
            }

            .empty-state {
                padding: 60px 16px;
            }

            .empty-state i {
                font-size: 3.5rem;
                margin-bottom: 18px;
            }

            .empty-state h2 {
                font-size: 1.85rem;
                margin-bottom: 12px;
            }

            .btn-shop {
                padding: 14px 28px;
                font-size: 0.82rem;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>




    <main>
        <section class="page-hero">
            <div class="container">
                <h1>The Whistles</h1>
                <p>Curated pieces you've fallen in love with</p>
            </div>
        </section>

        <section class="container" style="min-height: 50vh;">
            <div id="wishlistItems" class="wishlist-grid">
                <!-- Dynamic Content -->
            </div>

            <div id="emptyWishlist" class="empty-state">
                <i class="far fa-heart"></i>
                <h2>Your whistles collection is empty</h2>
                <p>Pieces you fall in love with while browsing will appear here.</p>
                <a href="collections.php" class="btn-shop">Explore Collections</a>
            </div>
        </section>
    </main>

    <!-- Mobile App Bottom Nav -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item active header-wishlist-icon"><i class="fas fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
    </div>

    <?php include 'footer.php'; ?>

    <script src="wishlist.js"></script>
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

        function renderWishlist() {
            const grid = document.getElementById('wishlistItems');
            const empty = document.getElementById('emptyWishlist');
            const items = Wishlist.get();

            if (items.length === 0) {
                grid.style.display = 'none';
                empty.style.display = 'block';
                return;
            }

            grid.style.display = 'grid';
            empty.style.display = 'none';
            grid.innerHTML = '';

            items.forEach(item => {
                const safeId = Number(item.id) || 0;
                const safeImg = (typeof item.main_image === 'string' && /^(https?:\/\/|uploads\/)/i.test(item.main_image)) ? item.main_image : '';

                const card = document.createElement('div');
                card.className = 'product-card';

                const removeBtn = document.createElement('button');
                removeBtn.className = 'remove-btn';
                removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                removeBtn.addEventListener('click', () => removeItem(safeId));

                const link = document.createElement('a');
                link.href = 'product.php?id=' + encodeURIComponent(safeId);

                const imgWrap = document.createElement('div');
                imgWrap.className = 'img-container';
                const img = document.createElement('img');
                img.src = safeImg;
                img.alt = String(item.title || '');
                imgWrap.appendChild(img);

                const info = document.createElement('div');
                info.className = 'product-info';
                const title = document.createElement('span');
                title.className = 'product-title';
                title.textContent = String(item.title || '');
                const price = document.createElement('span');
                price.className = 'product-price';
                price.textContent = String(item.price_text || 'Custom Stitched');
                info.appendChild(title);
                info.appendChild(price);

                link.appendChild(imgWrap);
                link.appendChild(info);
                card.appendChild(removeBtn);
                card.appendChild(link);
                grid.appendChild(card);
            });
        }

        function removeItem(id) {
            Wishlist.remove(id);
            renderWishlist();
        }

        document.addEventListener('DOMContentLoaded', renderWishlist);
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