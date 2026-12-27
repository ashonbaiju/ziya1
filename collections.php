<?php
// collections.php - View All Collections / Shop page
session_start();
require_once 'db.php';

// Setup parameters
$category_filter = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$search_query = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$raw_sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'latest';
$sort_by = in_array($raw_sort, ['latest', 'popular', 'name'], true) ? $raw_sort : 'latest';

// Fetch all products to handle filtering in PHP
$query = "SELECT * FROM products";
$all_products = $pdo->query($query)->fetchAll();

// Dynamic Category List extraction
$all_categories = [];
foreach ($all_products as $p) {
    if (!empty($p['categories'])) {
        $cats = json_decode($p['categories'], true);
        if (is_array($cats)) {
            $all_categories = array_unique(array_merge($all_categories, $cats));
        }
    }
}
sort($all_categories);

// Apply Filtering
$filtered_products = array_filter($all_products, function($p) use ($category_filter, $search_query) {
    if ($category_filter && $category_filter !== 'All') {
        $product_cats = json_decode($p['categories'], true);
        if (!is_array($product_cats) || !in_array($category_filter, $product_cats)) {
            return false;
        }
    }
    if ($search_query) {
        $title_match = stripos($p['title'], $search_query) !== false;
        $desc_match = stripos($p['description'], $search_query) !== false;
        if (!$title_match && !$desc_match) {
            return false;
        }
    }
    return true;
});

// Apply Sorting
usort($filtered_products, function($a, $b) use ($sort_by) {
    if ($sort_by === 'latest') {
        return strcmp($b['created_at'], $a['created_at']);
    } elseif ($sort_by === 'popular') {
        return ($b['view_count'] ?? 0) - ($a['view_count'] ?? 0);
    } elseif ($sort_by === 'name') {
        return strcmp($a['title'], $b['title']);
    }
    return 0;
});

// Centralized tracking handled in db.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Collections - ZIYA Designs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #111;
            --accent-color: #c49a6c;
            --text-color: #333;
            --bg-light: #fff;
            --font-heading: 'Cormorant Garamond', serif;
            --font-body: 'Inter', sans-serif;
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        body {
            font-family: var(--font-body);
            color: var(--text-color);
            background-color: var(--bg-light);
            line-height: 1.6;
        }

        .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }

        /* Premium Shop Layout Fix */
        .shop-hero {
            background: #fdfaf6;
            padding: 100px 0;
            text-align: center;
            border-bottom: 1px solid #f2ece4;
            margin-bottom: 40px;
        }
        .shop-hero h1 { 
            font-family: var(--font-heading); 
            font-size: 4.5rem; 
            font-weight: 500;
            margin-bottom: 20px;
            letter-spacing: -1px;
        }
        .shop-hero p { 
            color: #888; 
            letter-spacing: 2px; 
            text-transform: uppercase;
            font-size: 0.8rem;
            font-weight: 400;
        }

        .shop-controls {
            padding: 30px 0;
            margin-bottom: 80px;
            border-bottom: 1px solid #f5f5f5;
        }
        .controls-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        .filter-group { display: flex; gap: 15px; align-items: center; }
        .control-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; color: #999; font-weight: 700; }
        
        .select-styled, .search-styled {
            padding: 12px 20px;
            border: 1px solid #eee;
            border-radius: 4px;
            font-family: inherit;
            font-size: 0.85rem;
            outline: none;
            transition: var(--transition);
            background: #fff;
        }
        .select-styled:focus, .search-styled:focus { border-color: var(--accent-color); }
        .search-styled { min-width: 300px; }

        /* Modern 5-Column Product Grid */
        .zylish-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 40px 25px;
            margin-bottom: 120px;
        }

        .zylish-product-card {
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
        }

        .zylish-img-container {
            position: relative;
            background-color: #f9f9f9;
            aspect-ratio: 3/4;
            overflow: hidden;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .zylish-img-main, .zylish-img-hover {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            transition: opacity 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94), transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .zylish-img-main { opacity: 1; z-index: 1; }
        .zylish-img-hover { opacity: 0; z-index: 2; transform: scale(1.02); }

        .zylish-product-card:hover .zylish-img-main { opacity: 0; transform: scale(1.05); }
        .zylish-product-card:hover .zylish-img-hover { opacity: 1; transform: scale(1.05); }

        /* Premium Action Pill — slides in from the right on hover */
        .zylish-actions {
            position: absolute;
            top: 15px;
            right: 15px;
            transform: translateX(25px);
            opacity: 0;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 25px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            padding: 12px 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
            transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            z-index: 10;
            pointer-events: none;
        }

        /* Re-enable clicks on the individual buttons */
        .zylish-actions > * { pointer-events: auto; }

        .zylish-product-card:hover .zylish-actions {
            transform: translateX(0);
            opacity: 1;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #444;
            font-size: 1.1rem;
            cursor: pointer;
            transition: color 0.3s ease, transform 0.3s ease;
            background: none;
            border: none;
            padding: 0;
        }
        .action-btn:hover { color: var(--accent-color); transform: scale(1.15); }
        .action-btn.active i { color: #e74c3c; font-weight: 900; }

        /* Toast notification for share */
        .share-toast {
            position: fixed;
            bottom: 90px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: #111;
            color: #fff;
            padding: 12px 24px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-family: var(--font-body);
            letter-spacing: 0.5px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease, transform 0.3s ease;
            z-index: 9999;
        }
        .share-toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .zylish-product-name {
            font-size: 0.9rem;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111;
            margin-top: 5px;
        }

        /* Essential Header Blocks (Synced with index.php) */
        .main-header {
            background: #fff;
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }
        .main-header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo img { height: 55px; width: auto; object-fit: contain; }
        .main-nav ul { display: flex; gap: 40px; list-style: none; }
        .main-nav a { font-weight: 600; font-size: 0.8rem; letter-spacing: 1.5px; color: #111; text-decoration: none; }
        .main-nav a:hover { color: var(--accent-color); }
        .header-actions { display: flex; gap: 25px; align-items: center; font-size: 1.1rem; }
        .mobile-menu-btn { display: none; cursor: pointer; }
        
        /* Mobile UI Hidden on Desktop */
        .mobile-header, .mobile-app-bar, .side-drawer-overlay { display: none; }

        /* Responsive */
        @media (max-width: 1200px) {
            .zylish-grid { grid-template-columns: repeat(4, 1fr); }
        }
        @media (max-width: 991px) {
            .zylish-grid { grid-template-columns: repeat(3, 1fr); }
            .search-styled { min-width: 200px; }
        }
        @media (max-width: 768px) {
            body { overflow-x: clip; }
            .container { padding: 0 14px; }
            .main-header { display: none !important; }
            .controls-wrapper { flex-direction: column; align-items: stretch; gap: 12px; }
            
            .mobile-header .logo img { height: 38px; }
            .mobile-menu-trigger { font-size: 1.25rem; color: #111; cursor: pointer; padding: 5px; }

            .shop-hero { padding: 36px 0; margin-bottom: 16px; }
            .shop-hero h1 { font-size: 2.1rem; letter-spacing: -0.5px; margin-bottom: 8px; }
            .shop-hero p { font-size: 0.7rem; letter-spacing: 1px; }

            .shop-controls { padding: 14px 0; margin-bottom: 24px; }
            .filter-group { flex-direction: column; align-items: flex-start; gap: 6px; width: 100%; }
            .control-label { font-size: 0.65rem; }
            .select-styled, .search-styled { 
                width: 100%; 
                padding: 10px 14px; 
                font-size: 16px; 
                min-height: 44px;
                border-radius: 8px;
            }
            .search-styled { min-width: 0; }

            .zylish-grid { 
                grid-template-columns: repeat(2, 1fr); 
                gap: 20px 12px; 
                padding: 0; 
                margin-bottom: 40px;
            }
            .zylish-img-container { margin-bottom: 10px; }
            .zylish-product-name { font-size: 0.78rem; letter-spacing: 0.3px; line-height: 1.35; }
            
            /* Make actions always visible on mobile/touch */
            .zylish-actions {
                transform: translateX(0);
                opacity: 1;
                top: 8px;
                right: 8px;
                padding: 6px 5px;
                gap: 8px;
                background: rgba(255, 255, 255, 0.92);
                pointer-events: auto;
            }
            .action-btn { width: 28px; height: 28px; font-size: 0.95rem; }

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
                font-family: var(--font-body);
            }

            .app-bar-item.active {
                color: var(--accent-color);
            }
        }
        
        /* Drawer Styles Fixes */
        .drawer-close { align-self: flex-end; font-size: 1.5rem; margin-bottom: 30px; cursor: pointer; color: #888; }
        .drawer-logo { margin-bottom: 40px; text-align: center; }
        .drawer-logo img { height: 45px; }
        .drawer-nav { display: flex; flex-direction: column; gap: 15px; }
        .drawer-nav-link { 
            font-size: 1rem; font-weight: 600; color: #111; text-decoration: none;
            display: flex; align-items: center; gap: 15px; padding: 12px 0;
            border-bottom: 1px solid #f9f9f9;
        }
        .drawer-nav-link i { width: 20px; color: var(--accent-color); font-size: 0.9rem; }
        .drawer-nav-link.active { color: var(--accent-color); }
        
        /* Drawer Overlay */
        .side-drawer-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
            z-index: 4000; display: none;
        }
        .side-drawer-overlay.active { display: block; }
        .side-drawer {
            position: fixed; top: 0; left: -300px; width: 300px; height: 100%;
            background: #fff; z-index: 4001; transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 40px 30px; display: flex; flex-direction: column;
        }
        .side-drawer.active { transform: translateX(300px); }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>


    <main>
        <!-- Page Hero -->
        <section class="shop-hero">
            <div class="container">
                <p>ZIYA Designs Boutique</p>
                <h1>Our Collections</h1>
            </div>
        </section>

        <section class="container">
            <!-- Filter Bar -->
            <div class="shop-controls">
                <form action="collections.php" method="GET" class="controls-wrapper">
                    <div class="filter-group">
                        <label class="control-label">Filter By</label>
                        <select name="category" class="select-styled" onchange="this.form.submit()">
                            <option value="All">All Categories</option>
                            <?php foreach ($all_categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $category_filter === $cat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <input type="text" name="search" class="search-styled" placeholder="Search collections..." value="<?= htmlspecialchars($search_query) ?>">
                    </div>

                    <div class="filter-group">
                        <label class="control-label">Sort By</label>
                        <select name="sort" class="select-styled" onchange="this.form.submit()">
                            <option value="latest" <?= $sort_by === 'latest' ? 'selected' : '' ?>>Latest Arrivals</option>
                            <option value="popular" <?= $sort_by === 'popular' ? 'selected' : '' ?>>Most Popular</option>
                            <option value="name" <?= $sort_by === 'name' ? 'selected' : '' ?>>Name: A-Z</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Product Grid -->
            <div class="zylish-grid">
                <?php foreach ($filtered_products as $p): ?>
                    <div class="zylish-product-card">
                        <div class="zylish-img-container">
                            <a href="product.php?id=<?= $p['id'] ?>">
                                <div class="zylish-img-main" style="background-image: url('<?= htmlspecialchars($p['main_image']) ?>')"></div>
                                <?php 
                                    $extra = json_decode($p['images'], true);
                                    $hover = $p['main_image'];
                                    if (!empty($extra) && isset($extra[0])) $hover = $extra[0];
                                ?>
                                <div class="zylish-img-hover" style="background-image: url('<?= htmlspecialchars($hover) ?>')"></div>
                            </a>
                            
                            <!-- Premium Actions Pill (slides in from right on hover) -->
                            <div class="zylish-actions">
                                <!-- Wishlist -->
                                <button class="action-btn wishlist-btn-grid" 
                                    data-id="<?= $p['id'] ?>" 
                                    data-title="<?= htmlspecialchars($p['title']) ?>" 
                                    data-image="<?= htmlspecialchars($p['main_image']) ?>"
                                    data-price="Custom Stitched"
                                    title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <!-- Share -->
                                <button class="action-btn share-btn"
                                    data-url="<?= htmlspecialchars('product.php?id=' . $p['id']) ?>"
                                    data-title="<?= htmlspecialchars($p['title']) ?>"
                                    title="Share Product">
                                    <i class="fas fa-share-nodes"></i>
                                </button>
                            </div>
                        </div>
                        <a href="product.php?id=<?= $p['id'] ?>" class="zylish-product-name"><?= htmlspecialchars($p['title']) ?></a>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($filtered_products)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 100px 0;">
                        <i class="fas fa-search" style="font-size: 3rem; color: #eee; margin-bottom: 20px;"></i>
                        <h3>No products found</h3>
                        <p style="color: #999; margin: 15px 0;">Try adjusting your filters or search keywords.</p>
                        <a href="collections.php" style="color: var(--accent-color); font-weight: 700; text-decoration: underline;">Clear All Filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Mobile Side Drawer -->
    <div class="side-drawer-overlay" id="drawerOverlay" onclick="toggleDrawer(false)"></div>
    <div class="side-drawer" id="sideDrawer">
        <div class="drawer-close" onclick="toggleDrawer(false)"><i class="fas fa-times"></i></div>
        <div class="drawer-logo"><img src="logo_new1.png" alt="ZIYA"></div>
        <nav class="drawer-nav">
            <a href="index.php" class="drawer-nav-link"><i class="fas fa-home"></i> HOME</a>
            <a href="collections.php" class="drawer-nav-link active"><i class="fas fa-shopping-bag"></i> SHOP</a>
            <a href="wishlist.php" class="drawer-nav-link"><i class="fas fa-heart"></i> WISHLIST</a>
            <a href="contact.php" class="drawer-nav-link"><i class="fas fa-envelope"></i> CONTACT</a>
        </nav>
    </div>

    <!-- Mobile App Bottom Nav -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item active"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item header-wishlist-icon"><i class="far fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
    </div>

    <?php include 'footer.php'; ?>

    <!-- Share Toast Notification -->
    <div class="share-toast" id="shareToast">Link copied to clipboard!</div>

    <script src="wishlist.js"></script>
    <script>
        /* ── Drawer ── */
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

        /* ── Share Button ── */
        const shareToast = document.getElementById('shareToast');

        function showToast(msg) {
            shareToast.textContent = msg;
            shareToast.classList.add('show');
            setTimeout(() => shareToast.classList.remove('show'), 2500);
        }

        document.querySelectorAll('.share-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const url  = new URL(btn.dataset.url, window.location.href).href;
                const name = btn.dataset.title;

                if (navigator.share) {
                    try {
                        await navigator.share({ title: name, text: 'Check out ' + name + ' on ZIYA Designs!', url });
                    } catch (_) {}
                } else {
                    try {
                        await navigator.clipboard.writeText(url);
                        showToast('✓ Link copied to clipboard!');
                    } catch (_) {
                        showToast('Copy this link: ' + url);
                    }
                }
            });
        });
    </script>
</body>
</html>
