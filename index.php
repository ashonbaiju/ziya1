<?php
// index.php - Main dynamic landing page
require_once 'security.php';
ziya_start_secure_session();
ziya_send_security_headers();
require_once 'db.php';

ziya_ensure_reviews_table($pdo);

// Handle Site / Boutique Review Submission (CSRF + validation + IP rate limit + PRG)
$site_review_error = '';
$site_review_added = isset($_GET['site_review_added']) && $_GET['site_review_added'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_site_review'])) {
    $client_ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (!ziya_verify_csrf()) {
        $site_review_error = 'Invalid security token. Please refresh the page and try again.';
    } elseif (!ziya_can_submit_review($pdo, $client_ip)) {
        $site_review_error = 'Too many reviews submitted recently. Please wait a few minutes and try again.';
    } else {
        $sr_name = isset($_POST['reviewer_name']) && is_string($_POST['reviewer_name']) ? trim($_POST['reviewer_name']) : '';
        $sr_rating = isset($_POST['rating']) ? filter_var($_POST['rating'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) : false;
        $sr_comment = isset($_POST['comment']) && is_string($_POST['comment']) ? trim($_POST['comment']) : '';

        if (strlen($sr_name) < 2 || strlen($sr_name) > 120) {
            $site_review_error = 'Please enter your name (2–120 characters).';
        } elseif ($sr_rating === false) {
            $site_review_error = 'Please select a star rating from 1 to 5.';
        } elseif (strlen($sr_comment) < 5 || strlen($sr_comment) > 1500) {
            $site_review_error = 'Please write a short review (5–1500 characters).';
        } else {
            $ins = $pdo->prepare("INSERT INTO reviews (product_id, customer_name, rating, comment, status, visitor_ip, created_ts) VALUES (NULL, ?, ?, ?, 'Approved', ?, ?)");
            $ins->execute([$sr_name, (int)$sr_rating, $sr_comment, substr($client_ip, 0, 45), time()]);
            header('Location: index.php?site_review_added=1#reviews');
            exit;
        }
    }
}

// Fetch approved site/boutique reviews
$site_reviews = $pdo->query("SELECT id, customer_name, rating, comment, created_at FROM reviews WHERE product_id IS NULL AND status = 'Approved' ORDER BY id DESC LIMIT 12")->fetchAll();
$site_stats_row = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating FROM reviews WHERE product_id IS NULL AND status = 'Approved'")->fetch();
$site_review_count = (int)($site_stats_row['cnt'] ?? 0);
$site_avg_rating = $site_review_count > 0 ? round((float)$site_stats_row['avg_rating'], 1) : 0.0;

// Centralized tracking handled in db.php

// Fetch dynamic hero slides
$hero_slides = $pdo->query("SELECT * FROM hero_slides ORDER BY order_rank ASC")->fetchAll();

// Fetch Top Collections (products marked is_top_collection)
$top_collections = $pdo->query("SELECT * FROM products WHERE is_top_collection = 1 ORDER BY created_at DESC")->fetchAll();

// Fetch products from database
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();

// Filter for sections
$new_arrivals = array_slice($products, 0, 10); // Show latest 10 products as new arrivals

// Filter for "Occasional" toggle or tag
$occasional = array_filter($products, function ($p) {
    if (isset($p['is_occasional']) && $p['is_occasional'] == 1)
        return true;
    $cats = json_decode($p['categories'], true);
    return is_array($cats) && (in_array('Occasional', $cats) || in_array('occasional', $cats));
});

// Search logic
$search_query = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
if ($search_query !== '') {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE title LIKE ? OR description LIKE ?");
    $stmt->execute(["%$search_query%", "%$search_query%"]);
    $search_results = $stmt->fetchAll();
    // For simplicity in this UI, if searching, we replace arrivals with search results
    $new_arrivals = $search_results;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZIYA Designs - Traditional & Modern Kerala Fashion</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <!-- Font Awesome -->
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-x: clip;
        }

        body {
            overflow-x: clip;
            font-family: var(--font-body);
            color: var(--text-color);
            background-color: var(--bg-light);
            line-height: 1.6;
            -webkit-overflow-scrolling: touch;
        }

        main {
            overflow-x: clip;
        }

        a {
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
        }

        ul {
            list-style: none;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Style from slider_test.html */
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
            gap: 35px;
        }

        .main-nav a {
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 1px;
            color: #111;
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
        }

        /* Hero Slider */
        /* Hero Slider - Sticky Parallax Implementation */
        .hero-slider {
            position: relative;
            width: calc(100% - 20px);
            margin: 10px auto 40px auto;
            border-radius: 20px;
            aspect-ratio: 2.5 / 1;
            max-height: 600px;
            overflow: hidden;
            background: #0a0a0a;
            touch-action: pan-y pinch-zoom;
        }

        /* Fixed background layer container */
        .sticky-bg-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
            transition: transform 0.1s linear;
        }

        .sticky-bg-slide {
            position: absolute;
            top: -10%;
            /* Extra height for scrolling overlap */
            left: 0;
            width: 100%;
            height: 120%;
            background-size: cover;
            background-position: center 30%;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 0.9s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            will-change: opacity, transform;
        }

        .sticky-bg-slide.active-bg {
            opacity: 1;
            z-index: 1;
        }

        .hero-slider::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.35) 0%, rgba(0, 0, 0, 0.55) 100%);
            z-index: 2;
            pointer-events: none;
        }

        .sticky-foreground {
            position: relative;
            z-index: 3;
            height: 100%;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: auto;
            will-change: transform;
        }

        .slide-content {
            width: 100%;
            max-width: 800px;
            padding: 0 30px;
            text-align: center;
            color: white;
            animation: fadeInUp 0.9s ease-out 0.2s both;
            transition: opacity 0.4s ease, transform 0.4s ease;
        }

        .slide-content h1 {
            font-family: var(--font-heading);
            font-size: 3.5rem;
            font-weight: 600;
            margin-bottom: 20px;
            text-shadow: 2px 2px 15px rgba(0, 0, 0, 0.6);
            letter-spacing: 1px;
        }

        .slide-content p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.95;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            font-family: var(--font-body);
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
        }

        .slide-content h1:empty,
        .slide-content p:empty {
            display: none;
        }

        .content-fade-out {
            opacity: 0 !important;
            transform: translateY(20px) !important;
        }

        .hero-search {
            display: flex;
            justify-content: center;
            width: 100%;
            max-width: 600px;
            margin: 20px auto 0;
            animation: fadeInUp 0.8s ease-out 0.5s both;
        }

        .search-container {
            position: relative;
            width: 100%;
        }

        .search-input {
            width: 100%;
            padding: 16px 62px 16px 25px;
            border-radius: 60px;
            border: none;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.2);
            font-family: var(--font-body);
            outline: none;
        }

        .search-button {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            background: #111;
            color: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(8px);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 10;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .slider-btn:hover {
            background: rgba(0, 0, 0, 0.8);
            transform: translateY(-50%) scale(1.05);
        }

        .prev-btn {
            left: 20px;
        }

        .next-btn {
            right: 20px;
        }

        .slider-dots {
            position: absolute;
            bottom: 25px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 10;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.45);
            cursor: pointer;
            transition: 0.25s;
        }

        .dot.active {
            background: white;
            transform: scale(1.3);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
        }

        /* Zylish style arrivals */
        .zylish-arrivals {
            padding: 70px 0;
            background: #fff;
        }

        .zylish-title-wrapper {
            text-align: center;
            margin-bottom: 45px;
        }

        .zylish-subtitle {
            font-size: 0.85rem;
            color: #777;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .zylish-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #222;
            text-transform: uppercase;
        }

        .zylish-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            padding: 0 30px;
            max-width: 1500px;
            margin: 0 auto;
        }

        .zylish-product-card {
            display: flex;
            flex-direction: column;
            cursor: pointer;
        }

        .zylish-img-container {
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            aspect-ratio: 2 / 3;
            background: #f8f8f8;
            margin-bottom: 15px;
        }

        .zylish-img-main,
        .zylish-img-hover {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            transition: opacity 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94), transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            will-change: opacity, transform;
        }

        .zylish-img-main {
            opacity: 1;
            z-index: 1;
        }

        .zylish-img-hover {
            opacity: 0;
            z-index: 2;
            transform: scale(1.02);
        }

        .zylish-product-card:hover .zylish-img-main {
            opacity: 0;
            transform: scale(1.05);
        }

        .zylish-product-card:hover .zylish-img-hover {
            opacity: 1;
            transform: scale(1.05);
        }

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

        /* Re-enable clicks on individual buttons */
        .zylish-actions>* {
            pointer-events: auto;
        }

        .zylish-product-card:hover .zylish-actions {
            transform: translateX(0);
            opacity: 1;
        }

        .action-btn,
        .wishlist-btn-grid {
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

        .action-btn:hover,
        .wishlist-btn-grid:hover {
            color: var(--accent-color);
            transform: scale(1.15);
        }

        .action-btn.active i,
        .wishlist-btn-grid.active i {
            color: #e74c3c;
        }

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
            font-weight: 700;
            font-size: 0.9rem;
            color: #111;
            text-transform: uppercase;
        }

        .zylish-btn-wrapper {
            text-align: center;
            margin: 30px 0 70px;
            padding: 0 20px;
        }

        .zylish-view-all-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-color, #111);
            color: #fff;
            padding: 12px 30px;
            border-radius: 8px;
            font-family: var(--font-body);
            font-weight: 500;
            font-size: 0.95rem;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .zylish-view-all-btn:hover {
            background-color: var(--accent-color, #c49a6c);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .collections-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .collections-header h2 {
            font-size: 2.2rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 10px;
            font-family: var(--font-body);
            letter-spacing: -0.5px;
        }

        .collections-header p {
            color: #555;
            font-size: 0.95rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .collections-marquee-wrapper {
            width: 100%;
            overflow: hidden;
            position: relative;
            padding: 10px 0 20px;
            max-width: 1600px;
            margin: 0 auto;
            -webkit-mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
            mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
        }

        .collections-track {
            display: flex;
            width: max-content;
            animation: carousel-scroll 18s ease-in-out infinite;
        }

        .collections-track:hover {
            animation-play-state: paused;
        }

        .collection-circle-item {
            text-align: center;
            cursor: pointer;
            width: 180px;
            margin: 0 25px;
            flex-shrink: 0;
        }

        .circle-img-wrapper {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            overflow: hidden;
            background-color: #f8f8f8;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            margin: 0 auto 15px auto;
        }

        .circle-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .collection-circle-item:hover img {
            transform: scale(1.1);
        }

        .collection-name {
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 1rem;
            color: #111;
        }

        @keyframes carousel-scroll {

            0%,
            11.11% {
                transform: translateX(0);
            }

            16.66%,
            27.77% {
                transform: translateX(-8.333%);
            }

            33.33%,
            44.44% {
                transform: translateX(-16.666%);
            }

            50%,
            61.11% {
                transform: translateX(-25%);
            }

            66.66%,
            77.77% {
                transform: translateX(-33.333%);
            }

            83.33%,
            94.44% {
                transform: translateX(-41.666%);
            }

            100% {
                transform: translateX(-50%);
            }
        }

        /* Customer Reviews Section */
        .reviews-section {
            padding: 40px 0;
            background-color: #faf7f2;
            text-align: center;
        }

        .reviews-subtitle {
            color: #928b6d;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .reviews-title {
            font-family: 'Inter', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            color: #222;
            margin-bottom: 35px;
            letter-spacing: -0.5px;
        }

        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
        }

        .review-card {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .review-stars {
            color: #ffc107;
            font-size: 1.1rem;
            margin-bottom: 20px;
            display: flex;
            gap: 2px;
        }

        .review-text {
            color: #777;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            line-height: 1.7;
            margin-bottom: 25px;
            font-weight: 400;
        }

        .review-author {
            color: #222;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
        }

        /* Site Review Form & Button */
        .site-review-actions {
            margin-top: 26px;
        }

        .write-review-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #111;
            color: #fff;
            border: none;
            padding: 12px 26px;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .write-review-btn:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
        }

        .site-review-form-wrap {
            max-width: 620px;
            margin: 24px auto 0;
            background: #fff;
            border: 1px solid #ece4d8;
            border-radius: 14px;
            padding: 26px 24px;
            text-align: left;
            box-shadow: 0 8px 26px rgba(0, 0, 0, 0.05);
        }

        .site-review-form-wrap h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.7rem;
            margin: 0 0 16px;
            color: #111;
        }

        .site-review-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 14px;
        }

        .site-review-field label {
            display: block;
            font-size: 0.84rem;
            font-weight: 500;
            color: #333;
            margin-bottom: 6px;
        }

        .site-review-field input[type="text"],
        .site-review-field textarea {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95rem;
            box-sizing: border-box;
        }

        .site-review-field input:focus,
        .site-review-field textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(196, 154, 108, 0.14);
        }

        .site-star-picker {
            display: inline-flex;
            flex-direction: row-reverse;
            gap: 6px;
            align-items: center;
            height: 44px;
        }

        .site-star-picker input {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
        }

        .site-star-picker label {
            cursor: pointer;
            font-size: 1.6rem;
            color: #d6d0c4;
            margin: 0;
            transition: color 0.15s ease, transform 0.15s ease;
        }

        .site-star-picker label:hover,
        .site-star-picker label:hover ~ label,
        .site-star-picker input:checked ~ label {
            color: #ffc107;
        }

        .site-review-alert {
            max-width: 620px;
            margin: 0 auto 18px;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            text-align: left;
        }

        .site-review-alert.success {
            background: #e8f7ee;
            color: #1f6b3a;
            border: 1px solid #b9e4c9;
        }

        .site-review-alert.error {
            background: #fdeaea;
            color: #b52b27;
            border: 1px solid #f5c6cb;
        }

        /* Occasional Collections (Zylish Grid 4) */
        .zylish-grid-4 {
            display: flex;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x pan-y;
            gap: 20px;
            padding: 0 30px;
            max-width: 1500px;
            margin: 0 auto;
        }

        .zylish-grid-4::-webkit-scrollbar {
            display: none;
        }

        .zylish-grid-4 .zylish-product-card {
            flex: 0 0 calc(20% - 16px);
            /* Same size as New Arrivals (5 per row) */
            scroll-snap-align: start;
        }

        /* Story & Features */
        .story-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-color, #111);
            color: #fff;
            padding: 12px 30px;
            border-radius: 8px;
            /* Matching the request for 2.html style */
            font-family: var(--font-body);
            font-weight: 500;
            font-size: 0.95rem;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            margin-top: 20px;
        }

        .story-btn:hover {
            background-color: var(--accent-color, #c49a6c);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .features-section {
            padding: 70px 0;
            border-top: 1px solid #f2f2f2;
        }

        .features-container {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 25px;
            text-align: center;
        }

        .feature-icon-wrapper {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: #f7f7f7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin: 0 auto 20px;
        }

        .feature-title {
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .feature-desc {
            color: #777;
            font-size: 0.8rem;
            line-height: 1.5;
        }

        .story-section {
            padding: 50px 30px;
            background: #fff;
        }

        .story-card {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            background: #faf7f2;
            border-radius: 8px;
            overflow: hidden;
            max-width: 1100px;
            margin: 0 auto;
            align-items: center;
        }

        .story-img-wrapper img {
            width: 100%;
            height: 100%;
            min-height: 350px;
            object-fit: cover;
        }

        .story-content {
            padding: 40px 50px;
        }

        .story-content h2 {
            font-family: 'Inter', sans-serif;
            font-size: 2.4rem;
            font-weight: 700;
            margin-bottom: 20px;
            letter-spacing: -0.5px;
            color: #111;
        }

        .story-content p {
            font-family: 'Inter', sans-serif;
            color: #555;
            font-size: 0.95rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        /* Footer styles are managed in footer.php */

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 900px) {
            .zylish-grid {
                grid-template-columns: repeat(2, 1fr);
                padding: 0 15px;
            }

            .zylish-grid-4 .zylish-product-card {
                flex: 0 0 calc(50% - 10px);
            }

            .reviews-grid {
                grid-template-columns: 1fr;
            }

            .features-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .story-card {
                grid-template-columns: 1fr;
            }

            .hero-slider {
                aspect-ratio: 16/9;
            }

            .slide-content h1,
            .slide h1 {
                font-size: 2.5rem;
            }
        }

        /* ------ Dual UI: Desktop header hidden on mobile ------ */
        @media (min-width: 769px) {

            .mobile-header,
            .mobile-app-bar,
            .side-drawer-overlay {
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
                width: 38px;
                height: 38px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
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

            /* Ensure Zylish background works with app (footer.php handles bottom bar clearance) */
            body {
                background-color: var(--bg-light);
                padding-bottom: 0;
            }

            /* ── Hero Slider Mobile ── */
            .hero-slider {
                width: calc(100% - 16px);
                margin: 8px auto 24px auto;
                border-radius: 16px;
                aspect-ratio: auto;
                height: auto;
                min-height: 320px;
                max-height: 440px;
                display: flex;
                align-items: center;
            }

            /* Disable parallax transforms on mobile to prevent clipping */
            .sticky-bg-layer {
                transform: none !important;
            }

            .sticky-bg-slide {
                top: 0;
                height: 100%;
                background-position: center 25% !important;
            }

            .sticky-foreground {
                will-change: auto;
                transform: none !important;
                height: auto;
                min-height: 320px;
                padding: 44px 0 42px;
            }

            .slide-content {
                padding: 0 18px;
                width: 100%;
                max-width: 100%;
            }

            .slide-content h1 {
                font-size: 1.75rem;
                margin-bottom: 10px;
                letter-spacing: 0.3px;
                line-height: 1.2;
                text-shadow: 1px 1px 8px rgba(0, 0, 0, 0.7);
            }

            .slide-content p {
                font-size: 0.85rem;
                margin-bottom: 16px;
                line-height: 1.5;
                opacity: 0.94;
                max-width: 100%;
            }

            /* Search bar — full width, 16px font avoids iOS auto-zoom */
            .hero-search {
                max-width: 100%;
                margin: 10px auto 0;
                padding: 0;
            }

            .search-input {
                padding: 11px 50px 11px 16px;
                font-size: 16px;
                border-radius: 50px;
            }

            .search-button {
                width: 36px;
                height: 36px;
                right: 5px;
                font-size: 0.85rem;
            }

            /* Hide prev/next arrows — users swipe on mobile */
            .slider-btn {
                display: none !important;
            }

            /* Dots — smaller & sit close to bottom */
            .slider-dots {
                bottom: 12px;
                gap: 7px;
            }

            .dot {
                width: 8px;
                height: 8px;
            }

            /* ── Product Grids & Sections ── */
            .zylish-arrivals {
                padding: 36px 0 !important;
            }

            .zylish-title-wrapper {
                margin-bottom: 24px !important;
                padding: 0 16px;
            }

            .zylish-subtitle {
                font-size: 0.72rem;
            }

            .zylish-title {
                font-size: 1.55rem;
                line-height: 1.25;
            }

            .zylish-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 18px 12px;
                padding: 0 12px;
            }

            .zylish-img-container {
                border-radius: 10px;
                margin-bottom: 8px;
            }

            /* Keep action icons always visible & tappable on touch devices */
            .zylish-actions {
                transform: translateX(0);
                opacity: 1;
                pointer-events: auto;
                top: 8px;
                right: 8px;
                padding: 6px 5px;
                gap: 8px;
                background: rgba(255, 255, 255, 0.92);
            }

            .action-btn,
            .wishlist-btn-grid {
                width: 28px;
                height: 28px;
                font-size: 0.95rem;
            }

            .zylish-product-name {
                font-size: 0.78rem;
                line-height: 1.35;
                text-align: center;
            }

            .zylish-btn-wrapper {
                margin: 24px 0 8px;
            }

            .zylish-view-all-btn {
                padding: 11px 24px;
                font-size: 0.88rem;
            }

            .zylish-grid-4 {
                padding: 0 12px;
                gap: 12px;
            }

            .zylish-grid-4 .zylish-product-card {
                flex: 0 0 46%;
            }

            /* ── Top Collections Marquee ── */
            .top-collections-section {
                padding: 38px 0 !important;
            }

            .collection-circle-item {
                width: 120px;
                margin: 0 12px;
            }

            .circle-img-wrapper {
                width: 120px;
                height: 120px;
                margin-bottom: 10px;
            }

            .collection-name {
                font-size: 0.82rem;
                line-height: 1.3;
            }

            /* Reviews — horizontal snap carousel on mobile */
            .reviews-section {
                padding: 34px 0;
            }

            .reviews-title {
                font-size: 1.5rem;
                margin-bottom: 20px;
                padding: 0 12px;
            }

            .reviews-subtitle {
                margin-bottom: 6px;
                font-size: 0.8rem;
            }

            .reviews-grid {
                display: flex;
                flex-direction: row;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                scrollbar-width: none;
                gap: 14px;
                padding: 0 16px 14px;
                max-width: 100%;
                -webkit-overflow-scrolling: touch;
                touch-action: pan-x pan-y;
            }

            .reviews-grid::-webkit-scrollbar {
                display: none;
            }

            .review-card {
                flex: 0 0 calc(100vw - 48px);
                max-width: 340px;
                scroll-snap-align: center;
                background: #fff;
                border-radius: 16px;
                padding: 20px 18px;
                margin-right: 0;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.07);
                text-align: left;
                align-items: flex-start;
            }

            .review-stars {
                margin-bottom: 10px;
                font-size: 0.95rem;
            }

            .review-text {
                font-size: 0.86rem;
                line-height: 1.6;
                margin-bottom: 12px;
            }

            .review-author {
                font-size: 0.88rem;
            }

            .site-review-form-wrap {
                margin: 20px 14px 0;
                padding: 20px 16px;
            }

            .site-review-grid {
                grid-template-columns: 1fr;
            }

            .site-review-field input[type="text"],
            .site-review-field textarea {
                font-size: 16px;
            }

            .site-review-alert {
                margin: 0 14px 16px;
            }

            /* Dot indicators for the review carousel */
            .review-dots {
                display: flex;
                justify-content: center;
                gap: 7px;
                margin-top: 10px;
            }

            .review-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: #ddd;
                transition: background 0.3s, transform 0.3s;
                cursor: pointer;
            }

            .review-dot.active {
                background: var(--accent-color);
                transform: scale(1.3);
            }

            .features-section {
                padding: 38px 0;
            }

            .features-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 24px 14px;
            }

            .feature-icon-wrapper {
                width: 52px;
                height: 52px;
                font-size: 1.15rem;
                margin-bottom: 12px;
            }

            .feature-title {
                font-size: 0.78rem;
                margin-bottom: 6px;
            }

            .feature-desc {
                font-size: 0.74rem;
            }

            .feature-item:last-child:nth-child(odd) {
                grid-column: 1 / -1;
                max-width: 240px;
                margin: 0 auto;
            }

            /* ── Our Story ── */
            .story-section {
                padding: 30px 16px 40px;
            }

            .story-card {
                grid-template-columns: 1fr !important;
                gap: 0 !important;
            }

            .story-img-wrapper {
                height: 240px !important;
                overflow: hidden;
            }

            .story-img-wrapper img {
                min-height: 0 !important;
            }

            .story-content {
                padding: 24px 18px !important;
                text-align: center !important;
            }

            .story-btn {
                display: none !important;
            }

            .story-content h2 {
                font-size: 1.75rem !important;
                margin-bottom: 12px !important;
            }

            .story-content p {
                font-size: 0.88rem;
                margin-bottom: 14px;
            }
        }

        @media (max-width: 360px) {
            .slide-content h1 {
                font-size: 1.5rem;
            }

            .collection-circle-item,
            .circle-img-wrapper {
                width: 108px;
            }

            .circle-img-wrapper {
                height: 108px;
            }
        }
    </style>

</head>

<body>

    <!-- Mobile Header (shown on mobile only) -->
    <div class="mobile-header">
        <div class="logo"><a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs"></a></div>
        <div class="mobile-header-actions">
            <a href="wishlist.php" class="header-wishlist-icon" aria-label="Wishlist"><i class="far fa-heart"></i></a>
            <a href="profile.php" aria-label="Profile"><i class="far fa-user"></i></a>
        </div>
    </div>

    <!-- Desktop Header (hidden on mobile) -->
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
                <a href="wishlist.php" class="header-wishlist-icon" style="color: inherit; text-decoration: none;"><i
                        class="far fa-heart"></i></a>
                <i class="fas fa-bars mobile-menu-btn"></i>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero Slider (Desktop) with Sticky Parallax (Dynamic) -->
        <section class="hero-slider" id="stickyParallaxHero">
            <div class="sticky-bg-layer" id="stickyBgLayer">
                <?php foreach ($hero_slides as $index => $slide): ?>
                    <div class="sticky-bg-slide <?= $index === 0 ? 'active-bg' : '' ?>"
                        style="background-image: url('<?= htmlspecialchars($slide['image_path']) ?>'); background-position: center 35%;">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="sticky-foreground" id="stickyForeground">
                <?php
                $first_slide = $hero_slides[0] ?? [];
                $first_show_text = !empty($first_slide['show_text'] ?? 1);
                $first_show_search = !empty($first_slide['show_search'] ?? 1);
                $first_title = trim((string)($first_slide['title'] ?? "Kerala's Finest Fashion"));
                $first_desc = trim((string)($first_slide['description'] ?? ''));
                $first_custom = trim((string)($first_slide['custom_text'] ?? ''));
                $first_has_text = $first_show_text && ($first_title !== '' || $first_desc !== '' || $first_custom !== '');
                ?>
                <div class="slide-content" id="heroContent"
                    style="<?= ($first_show_text || $first_show_search) ? '' : 'display: none;' ?>">
                    <h1 id="slideHeading" style="<?= ($first_show_text && $first_title !== '') ? '' : 'display: none;' ?>"><?= htmlspecialchars($first_title) ?></h1>
                    <p id="slideDesc" style="<?= ($first_show_text && $first_desc !== '') ? '' : 'display: none;' ?>"><?= htmlspecialchars($first_desc) ?></p>

                    <?php if ($first_custom !== ''): ?>
                        <div id="slideCustomText" class="custom-hero-text"
                            style="margin-top: 15px; font-style: italic; opacity: 0.9;<?= $first_show_text ? '' : ' display: none;' ?>">
                            <?= htmlspecialchars($first_custom) ?>
                        </div>
                    <?php endif; ?>

                    <div class="hero-search" id="heroSearch"
                        style="<?= $first_show_search ? 'display: flex;' : 'display: none;' ?><?= $first_has_text ? '' : ' margin-top: 0;' ?>">
                        <form action="collections.php" method="GET" class="search-container">
                            <input type="text" name="search" class="search-input"
                                placeholder="Search for hand-curated styles..."
                                value="<?= htmlspecialchars($search_query ?? '') ?>">
                            <button type="submit" class="search-button"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                </div>
            </div>

            <button class="slider-btn prev-btn"><i class="fas fa-chevron-left"></i></button>
            <button class="slider-btn next-btn"><i class="fas fa-chevron-right"></i></button>
            <div class="slider-dots">
                <?php foreach ($hero_slides as $index => $slide): ?>
                    <div class="dot <?= $index === 0 ? 'active' : '' ?>"></div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- New Arrivals (Dynamic Products) -->
        <section id="new-arrivals" class="zylish-arrivals">
            <div class="zylish-title-wrapper">
                <div class="zylish-subtitle">Trendy & Stylish</div>
                <h2 class="zylish-title"><?= !empty($search_query) ? 'SEARCH RESULTS' : 'NEW ARRIVALS' ?></h2>
            </div>
            <div class="zylish-grid">
                <?php foreach ($new_arrivals as $p): ?>
                    <div class="zylish-product-card">
                        <div class="zylish-img-container">
                            <a href="product.php?id=<?= $p['id'] ?>">
                                <div class="zylish-img-main"
                                    style="background-image: url('<?= htmlspecialchars($p['main_image']) ?>')"></div>
                                <?php
                                $extra = json_decode($p['images'], true);
                                $hover = $p['main_image'];
                                if (!empty($extra)) {
                                    if (isset($extra[1])) {
                                        $hover = $extra[1];
                                    } else if (isset($extra[0])) {
                                        $hover = $extra[0];
                                    }
                                }
                                ?>
                                <div class="zylish-img-hover"
                                    style="background-image: url('<?= htmlspecialchars($hover) ?>')"></div>
                            </a>
                            <!-- Premium Actions Pill (slides in from right on hover) -->
                            <div class="zylish-actions">
                                <button class="wishlist-btn-grid" data-id="<?= $p['id'] ?>"
                                    data-title="<?= htmlspecialchars($p['title']) ?>"
                                    data-image="<?= htmlspecialchars($p['main_image']) ?>" data-price="Custom Stitched"
                                    title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <button class="action-btn share-btn" data-url="product.php?id=<?= $p['id'] ?>"
                                    data-title="<?= htmlspecialchars($p['title']) ?>" title="Share Product">
                                    <i class="fas fa-share-nodes"></i>
                                </button>
                            </div>
                        </div>
                        <a href="product.php?id=<?= $p['id'] ?>"
                            class="zylish-product-name"><?= htmlspecialchars($p['title']) ?></a>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($new_arrivals)): ?>
                    <p style="grid-column: 1/-1; text-align: center; color: #666;">No products found.</p>
                <?php endif; ?>
            </div>
            <!-- View All Button -->
            <div class="zylish-btn-wrapper">
                <a href="collections.php" class="zylish-view-all-btn">View All Collections</a>
            </div>
        </section>

        <!-- Top Collections Marquee -->
        <section class="top-collections-section" style="padding: 80px 0; overflow: hidden;">
            <div class="zylish-title-wrapper" style="margin-bottom: 50px;">
                <div class="zylish-subtitle">Hand-Curated Styles</div>
                <h2 class="zylish-title">TOP COLLECTIONS</h2>
                <p style="max-width: 600px; margin: 15px auto 0; color: #666; line-height: 1.6;">
                    Curated collections crafted for comfort, tradition, and family moments.
                </p>
            </div>

            <div class="collections-marquee-wrapper">
                <div class="collections-track">
                    <?php
                    // Repeat items multiple times for smooth continuous scroll
                    $display_items = $top_collections;
                    if (count($top_collections) > 0) {
                        for ($i = 0; $i < 4; $i++) {
                            foreach ($top_collections as $tc) {
                                ?>
                                <div class="collection-circle-item">
                                    <a href="product.php?id=<?= $tc['id'] ?>" style="text-decoration: none; color: inherit;">
                                        <div class="circle-img-wrapper">
                                            <img src="<?= htmlspecialchars($tc['main_image']) ?>"
                                                alt="<?= htmlspecialchars($tc['title']) ?>">
                                        </div>
                                        <div class="collection-name"><?= htmlspecialchars($tc['title']) ?></div>
                                    </a>
                                </div>
                                <?php
                            }
                        }
                    } else {
                        echo "<p style='width: 100%; text-align: center; color: #999;'>Add products to 'Top Collection' in Admin to see them here.</p>";
                    }
                    ?>
                </div>
            </div>
        </section>

        <!-- Reviews -->
        <section id="reviews" class="reviews-section">
            <div class="container">
                <div class="reviews-subtitle">
                    <?php if ($site_review_count > 0): ?>
                        <?= number_format($site_avg_rating, 1) ?> / 5 from <?= $site_review_count ?> customer <?= $site_review_count === 1 ? 'review' : 'reviews' ?>
                    <?php else: ?>
                        Share your experience with ZIYA Designs
                    <?php endif; ?>
                </div>
                <h2 class="reviews-title">Let customers speak for us</h2>

                <?php if ($site_review_added): ?>
                    <div class="site-review-alert success">Thank you for reviewing ZIYA Designs! Your review is now live.</div>
                <?php endif; ?>
                <?php if ($site_review_error): ?>
                    <div class="site-review-alert error"><?= h($site_review_error) ?></div>
                <?php endif; ?>

                <?php if (!empty($site_reviews)): ?>
                    <div class="reviews-grid">
                        <?php foreach ($site_reviews as $sr): ?>
                            <div class="review-card">
                                <div class="review-stars"><?= ziya_render_stars((float)$sr['rating']) ?></div>
                                <p class="review-text"><?= nl2br(h($sr['comment'])) ?></p>
                                <div class="review-author"><?= h($sr['customer_name']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <!-- Mobile review carousel dots (hidden via JS on desktop) -->
                    <div class="review-dots" id="reviewDots">
                        <?php foreach ($site_reviews as $i => $sr): ?>
                            <div class="review-dot<?= $i === 0 ? ' active' : '' ?>"></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #777; font-size: 0.95rem; margin: 10px 0 0;">No reviews yet. Be the first to review our boutique!</p>
                <?php endif; ?>

                <div class="site-review-actions">
                    <button type="button" class="write-review-btn" onclick="toggleSiteReviewForm()">
                        <i class="far fa-edit"></i> Write a Review
                    </button>
                </div>

                <div id="siteReviewFormWrap" class="site-review-form-wrap" style="display: <?= $site_review_error ? 'block' : 'none' ?>;">
                    <h3>Share Your Experience</h3>
                    <form method="POST" action="index.php#reviews">
                        <?= ziya_csrf_field() ?>
                        <input type="hidden" name="submit_site_review" value="1">
                        <div class="site-review-grid">
                            <div class="site-review-field">
                                <label for="siteReviewerName">Your Name *</label>
                                <input type="text" id="siteReviewerName" name="reviewer_name" required minlength="2" maxlength="120" placeholder="Enter your name" value="<?= isset($_POST['reviewer_name']) && is_string($_POST['reviewer_name']) && $site_review_error ? h($_POST['reviewer_name']) : '' ?>">
                            </div>
                            <div class="site-review-field">
                                <label>Your Rating *</label>
                                <div class="site-star-picker" role="radiogroup" aria-label="Star rating">
                                    <?php $site_picked = isset($_POST['rating']) && $site_review_error ? (int)$_POST['rating'] : 5; ?>
                                    <?php for ($s = 5; $s >= 1; $s--): ?>
                                        <input type="radio" id="site-star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $site_picked === $s ? 'checked' : '' ?> required>
                                        <label for="site-star-<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>"><i class="fas fa-star"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <div class="site-review-field">
                            <label for="siteReviewComment">Your Review *</label>
                            <textarea id="siteReviewComment" name="comment" rows="3" required minlength="5" maxlength="1500" placeholder="Tell others about your experience with ZIYA Designs..."><?= isset($_POST['comment']) && is_string($_POST['comment']) && $site_review_error ? h($_POST['comment']) : '' ?></textarea>
                        </div>
                        <div style="display: flex; gap: 12px; margin-top: 14px; flex-wrap: wrap;">
                            <button type="submit" class="write-review-btn">Submit Review</button>
                            <button type="button" class="write-review-btn" style="background: #eee; color: #333;" onclick="toggleSiteReviewForm(false)">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Occasional Collections (Zylish Grid 4 Scroll) -->
        <?php if (!empty($occasional)): ?>
            <section class="zylish-arrivals" style="padding: 60px 0 100px;">
                <div class="zylish-title-wrapper">
                    <h2 class="zylish-title">Occasional Collections</h2>
                </div>
                <div class="zylish-grid-4">
                    <?php foreach ($occasional as $p): ?>
                        <div class="zylish-product-card">
                            <div class="zylish-img-container">
                                <a href="product.php?id=<?= $p['id'] ?>">
                                    <div class="zylish-img-main"
                                        style="background-image: url('<?= htmlspecialchars($p['main_image']) ?>')"></div>
                                    <?php
                                    $extra = json_decode($p['images'], true);
                                    $hover = $p['main_image'];
                                    if (!empty($extra)) {
                                        if (isset($extra[1])) {
                                            $hover = $extra[1];
                                        } else if (isset($extra[0])) {
                                            $hover = $extra[0];
                                        }
                                    }
                                    ?>
                                    <div class="zylish-img-hover"
                                        style="background-image: url('<?= htmlspecialchars($hover) ?>')"></div>
                                </a>
                                <!-- Premium Actions Pill (slides in from right on hover) -->
                                <div class="zylish-actions">
                                    <button class="wishlist-btn-grid" data-id="<?= $p['id'] ?>"
                                        data-title="<?= htmlspecialchars($p['title']) ?>"
                                        data-image="<?= htmlspecialchars($p['main_image']) ?>" data-price="Custom Stitched"
                                        title="Add to Wishlist">
                                        <i class="far fa-heart"></i>
                                    </button>
                                    <button class="action-btn share-btn" data-url="product.php?id=<?= $p['id'] ?>"
                                        data-title="<?= htmlspecialchars($p['title']) ?>" title="Share Product">
                                        <i class="fas fa-share-nodes"></i>
                                    </button>
                                </div>
                            </div>
                            <a href="product.php?id=<?= $p['id'] ?>"
                                class="zylish-product-name"><?= htmlspecialchars($p['title']) ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Features & Story -->
        <section class="features-section">
            <div class="container">
                <div class="features-container">
                    <div class="feature-item">
                        <div class="feature-icon-wrapper"><i class="fas fa-cut"></i></div>
                        <div class="feature-title">Custom Tailoring</div>
                        <div class="feature-desc">Every piece made to your measurements.</div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-wrapper"><i class="fas fa-globe"></i></div>
                        <div class="feature-title">Worldwide Delivery</div>
                        <div class="feature-desc">We ship across the globe effortlessly.</div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-wrapper"><i class="fas fa-hand-sparkles"></i></div>
                        <div class="feature-title">Handcrafted</div>
                        <div class="feature-desc">Intricate handwork by skilled artisans.</div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-wrapper"><i class="fas fa-leaf"></i></div>
                        <div class="feature-title">Premium Fabric</div>
                        <div class="feature-desc">High-quality natural fabrics only.</div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-wrapper"><i class="fas fa-headset"></i></div>
                        <div class="feature-title">Support</div>
                        <div class="feature-desc">24/7 dedicated designer assistance.</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="story-section">
            <div class="story-card">
                <div class="story-img-wrapper"> <img
                        src="https://raw.githubusercontent.com/ashonbaiju/ziyadesigns1/main/Anarkali.jpg"
                        alt="Ziya Story"> </div>
                <div class="story-content">
                    <h2>Our Story</h2>
                    <p>ZIYA Designs was born from a deep appreciation for Kerala's rich textile heritage. Our
                        founder,
                        inspired by the intricate weaves and vibrant colors of traditional Kerala sarees and
                        fabrics,
                        embarked on a journey to bring this legacy to contemporary fashion.</p>
                    <p>Each piece in our collection is meticulously crafted by skilled artisans who have inherited
                        centuries-old techniques. We blend these traditional methods with modern design
                        sensibilities to
                        create garments that are both timeless and contemporary. Every piece is custom-stitched to
                        order,
                        allowing for personalized modifications and perfect fit.</p>

                </div>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>

    <!-- Mobile Bottom App Bar -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item active"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item header-wishlist-icon"><i
                class="far fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
    </div>



    <!-- Share Toast Notification -->
    <div class="share-toast" id="shareToastIndex">Link copied!</div>

    <script src="wishlist.js"></script>
    <script>
        // ---------- STICKY PARALLAX HERO LOGIC ----------
        (function () {
            const heroSection = document.getElementById('stickyParallaxHero');
            const foreground = document.getElementById('stickyForeground');
            const bgLayer = document.getElementById('stickyBgLayer');
            const bgSlides = document.querySelectorAll('.sticky-bg-slide');
            const dots = document.querySelectorAll('.dot');
            const prevBtn = document.querySelector('.prev-btn');
            const nextBtn = document.querySelector('.next-btn');
            const slideHeading = document.getElementById('slideHeading');
            const slideDesc = document.getElementById('slideDesc');

            let currentSlideIdx = 0;
            const slideData = <?php echo json_encode($hero_slides, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

            function updateStickyParallax() {
                if (!heroSection || !foreground) return;

                if (window.innerWidth <= 768) {
                    foreground.style.transform = '';
                    bgLayer.style.transform = '';
                    return;
                }

                const scrollY = window.scrollY;
                const heroRect = heroSection.getBoundingClientRect();
                const heroTop = heroRect.top + scrollY;
                const heroHeight = heroRect.height;

                // Only calculate if hero is visible or partially visible
                if (scrollY > heroTop + heroHeight + 100 || scrollY + window.innerHeight < heroTop - 100) return;

                // Create parallax movement for content and background
                if (scrollY >= heroTop) {
                    // Increased speed factors for a more "fast-changing" and responsive feel
                    const translateUp = (scrollY - heroTop) * 0.65;
                    foreground.style.transform = `translate3d(0, ${translateUp}px, 0)`;

                    const bgTranslate = (scrollY - heroTop) * 0.25;
                    bgLayer.style.transform = `translate3d(0, ${bgTranslate}px, 0)`;
                } else {
                    foreground.style.transform = `translate3d(0, 0, 0)`;
                    bgLayer.style.transform = `translate3d(0, 0, 0)`;
                }
            }

            function showSlide(index) {
                if (index >= bgSlides.length) index = 0;
                if (index < 0) index = bgSlides.length - 1;

                const contentDiv = document.getElementById('heroContent');
                const searchDiv = document.getElementById('heroSearch');
                contentDiv.classList.add('content-fade-out');

                setTimeout(() => {
                    bgSlides.forEach((slide, i) => {
                        slide.classList.toggle('active-bg', i === index);
                    });
                    dots.forEach((dot, i) => {
                        dot.classList.toggle('active', i === index);
                    });

                    const slide = slideData[index];
                    if (slide) {
                        const showText = Boolean(parseInt(slide.show_text, 10));
                        const showSearch = Boolean(parseInt(slide.show_search, 10));
                        const titleText = (slide.title || '').trim();
                        const descText = (slide.description || '').trim();
                        const customText = (slide.custom_text || '').trim();
                        const hasVisibleText = showText && (titleText !== '' || descText !== '' || customText !== '');

                        // Keep container visible if either text or search bar is shown
                        contentDiv.style.display = (showText || showSearch) ? 'block' : 'none';

                        if (slideHeading) {
                            slideHeading.innerText = titleText;
                            slideHeading.style.display = (showText && titleText !== '') ? '' : 'none';
                        }
                        if (slideDesc) {
                            slideDesc.innerText = descText;
                            slideDesc.style.display = (showText && descText !== '') ? '' : 'none';
                        }

                        // Custom text logic
                        let customTextEl = document.getElementById('slideCustomText');
                        if (showText && customText !== '') {
                            if (!customTextEl) {
                                customTextEl = document.createElement('div');
                                customTextEl.id = 'slideCustomText';
                                customTextEl.className = 'custom-hero-text';
                                customTextEl.style.marginTop = '15px';
                                customTextEl.style.fontStyle = 'italic';
                                customTextEl.style.opacity = '0.9';
                                contentDiv.insertBefore(customTextEl, searchDiv);
                            }
                            customTextEl.innerText = customText;
                            customTextEl.style.display = 'block';
                        } else if (customTextEl) {
                            customTextEl.style.display = 'none';
                        }

                        // Search box toggle — keep flex layout and exact sizing identical to slide 1
                        if (searchDiv) {
                            searchDiv.style.display = showSearch ? 'flex' : 'none';
                            searchDiv.style.marginTop = hasVisibleText ? '' : '0';
                        }
                    }

                    contentDiv.classList.remove('content-fade-out');
                    currentSlideIdx = index;
                }, 500);
            }

            // Event Listeners
            let tickingParallax = false;
            window.addEventListener('scroll', () => {
                if (!tickingParallax) {
                    window.requestAnimationFrame(() => {
                        updateStickyParallax();
                        tickingParallax = false;
                    });
                    tickingParallax = true;
                }
            }, { passive: true });

            if (nextBtn) nextBtn.onclick = () => showSlide(currentSlideIdx + 1);
            if (prevBtn) prevBtn.onclick = () => showSlide(currentSlideIdx - 1);
            dots.forEach((dot, i) => dot.onclick = () => showSlide(i));

            // Auto-slide
            let autoSlideInterval = setInterval(() => showSlide(currentSlideIdx + 1), 7000);

            // Pause auto-slide on interaction
            const resetAutoSlide = () => {
                clearInterval(autoSlideInterval);
                autoSlideInterval = setInterval(() => showSlide(currentSlideIdx + 1), 7000);
            };

            [prevBtn, nextBtn].forEach(btn => btn?.addEventListener('click', resetAutoSlide));
            dots.forEach(dot => dot.addEventListener('click', resetAutoSlide));

            // Touch swipe support for mobile hero slider
            if (heroSection) {
                let touchStartX = 0;
                let touchEndX = 0;
                heroSection.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                }, { passive: true });
                heroSection.addEventListener('touchend', (e) => {
                    touchEndX = e.changedTouches[0].screenX;
                    const diff = touchStartX - touchEndX;
                    if (Math.abs(diff) > 50) {
                        showSlide(diff > 0 ? currentSlideIdx + 1 : currentSlideIdx - 1);
                        resetAutoSlide();
                    }
                }, { passive: true });
            }

            // Initial call
            updateStickyParallax();
        })();

        /* ── Share Button ── */
        const _shareToast = document.getElementById('shareToastIndex');
        function _showToast(msg) {
            _shareToast.textContent = msg;
            _shareToast.classList.add('show');
            setTimeout(() => _shareToast.classList.remove('show'), 2500);
        }
        document.querySelectorAll('.share-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const url = new URL(btn.dataset.url, window.location.href).href;
                const name = btn.dataset.title;
                if (navigator.share) {
                    try { await navigator.share({ title: name, text: 'Check out ' + name + ' on ZIYA Designs!', url }); } catch (_) { }
                } else {
                    try {
                        await navigator.clipboard.writeText(url);
                        _showToast('✓ Link copied to clipboard!');
                    } catch (_) { _showToast('Copy: ' + url); }
                }
            });
        });

        function toggleSiteReviewForm(forceOpen) {
            const wrap = document.getElementById('siteReviewFormWrap');
            if (!wrap) return;
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : (wrap.style.display === 'none' || wrap.style.display === '');
            wrap.style.display = shouldOpen ? 'block' : 'none';
            if (shouldOpen) {
                wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        /* ── Review Carousel Dots (mobile only) ── */
        (function () {
            const grid = document.querySelector('.reviews-grid');
            const dots = document.querySelectorAll('.review-dot');
            const dotsWrap = document.getElementById('reviewDots');

            // Hide dots on desktop
            if (!dotsWrap) return;
            function checkMobile() {
                dotsWrap.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
            }
            checkMobile();
            window.addEventListener('resize', checkMobile);

            if (!grid || !dots.length) return;

            grid.addEventListener('scroll', () => {
                const cardWidth = grid.querySelector('.review-card')?.offsetWidth || 1;
                const idx = Math.round(grid.scrollLeft / (cardWidth + 14)); // 14 = gap
                dots.forEach((d, i) => d.classList.toggle('active', i === idx));
            }, { passive: true });

            // Tap dot → scroll to that card
            dots.forEach((dot, i) => {
                dot.addEventListener('click', () => {
                    const card = grid.querySelectorAll('.review-card')[i];
                    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                });
            });
        })();
    </script>
</body>

</html>