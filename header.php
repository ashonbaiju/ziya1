<!-- Header Component (Includes both PC and Mobile headers + styles) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* ==========================================
       DESKTOP HEADER STYLES
       ========================================== */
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

    .main-header .logo img {
        height: 55px;
        width: auto;
        object-fit: contain;
    }

    .main-nav ul {
        display: flex;
        gap: 35px;
        list-style: none; /* added from default reset */
        margin: 0;
        padding: 0;
    }

    .main-nav a {
        font-weight: 600;
        font-size: 0.85rem;
        letter-spacing: 1px;
        color: #111;
        text-decoration: none; /* added from default reset */
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .main-nav a:hover {
        color: #c49a6c;
    }

    .header-actions {
        display: flex;
        gap: 25px;
        align-items: center;
        font-size: 1.1rem;
    }

    .header-actions a {
        color: inherit;
        text-decoration: none;
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .header-actions a:hover {
        color: #c49a6c;
    }

    .mobile-menu-btn {
        display: none;
    }

    /* ==========================================
       DUAL UI LOGIC (DESKTOP VS MOBILE)
       ========================================== */
    @media (min-width: 769px) {
        .mobile-header {
            display: none !important;
        }
    }

    @media (max-width: 768px) {
        .main-header {
            display: none !important;
        }

        .mobile-header {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            background: #fff;
            position: sticky;
            top: 0;
            z-index: 2000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .mobile-header .logo img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .mobile-header-actions {
            display: flex;
            gap: 8px;
            font-size: 1.1rem;
            align-items: center;
        }

        .mobile-header-actions a {
            color: inherit;
            text-decoration: none;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
    }
</style>

<header class="main-header">
    <div class="container">
        <div class="logo">
            <a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs"></a>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">HOME</a></li>
                <li><a href="collections.php">COLLECTIONS</a></li>
                <li><a href="contact.php">CONTACT US</a></li>
            </ul>
        </nav>
        <div class="header-actions">
            <a href="collections.php"><i class="fas fa-search"></i></a>
            <a href="profile.php"><i class="far fa-user"></i></a>
            <a href="wishlist.php" class="header-wishlist-icon"><i class="far fa-heart"></i></a>
        </div>
    </div>
</header>

<div class="mobile-header">
    <div class="logo"><a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs"></a></div>
    <div class="mobile-header-actions">
        <a href="wishlist.php" class="header-wishlist-icon" aria-label="Wishlist"><i class="far fa-heart"></i></a>
        <a href="profile.php" aria-label="Profile"><i class="far fa-user"></i></a>
    </div>
</div>