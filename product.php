<?php
require_once 'db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid product ID.");
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    die("Product not found.");
}

// Decode JSON fields
$gallery_images = json_decode($product['images'] ?? '[]', true);
if (!is_array($gallery_images)) $gallery_images = [];
$materials = json_decode($product['materials'] ?? '[]', true);
if (!is_array($materials)) $materials = [];
$categories = json_decode($product['categories'] ?? '[]', true);
if (!is_array($categories)) $categories = [];
$available_sizes = json_decode($product['available_sizes'] ?? '[]', true);
if (!is_array($available_sizes)) $available_sizes = [];

// Filter out "Custom" from available sizes if it exists (as it has its own separate modal button)
$available_sizes = array_filter($available_sizes, function ($size) {
    return strtolower(trim($size)) !== 'custom';
});
$available_sizes = array_values($available_sizes); // Reindex array

// Add main image to the beginning of gallery if not already there
if ($product['main_image'] && !in_array($product['main_image'], $gallery_images)) {
    array_unshift($gallery_images, $product['main_image']);
}

// WhatsApp Link
$whatsapp_number = "918590443672";
$actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$message = "I'm interested in " . $product['title'] . ". Can you provide more details? (Product URL: " . $actual_link . ")";
$whatsapp_url = "https://wa.me/" . $whatsapp_number . "?text=" . urlencode($message);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - ZIYA Designs</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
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
            --primary-color: #000000;
            --accent-color: #c49a6c;
            --primary: #000000;
            --secondary: #1a1a1a;
            --accent: #333333;
            --light: #ffffff;
            --text: #111111;
            --text-light: #666666;
            --transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            --shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            --border-radius: 12px;
            --header-height: 80px;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text);
            background-color: var(--light);
            line-height: 1.6;
        }

        body.modal-open {
            overflow: hidden;
        }

        h1,
        h2,
        h3,
        h4 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            color: var(--primary);
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Mock */
        header {
            height: var(--header-height);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #eee;
            margin-bottom: 40px;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .logo img {
            height: 55px;
            width: auto;
            object-fit: contain;
        }

        .product-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-bottom: 80px;
        }

        @media (max-width: 900px) {
            .product-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
        }

        /* Image Section */
        .image-gallery {
            position: sticky;
            top: 100px;
        }

        .main-image {
            width: 100%;
            height: 600px;
            border-radius: var(--border-radius);
            overflow: hidden;
            background: #f8f8f8;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .thumbnails {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .thumbnail {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
        }

        .thumbnail.active {
            border-color: var(--primary);
        }

        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Details Section */
        .details h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            line-height: 1.1;
        }

        .price {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 25px;
            font-weight: 500;
        }

        .description {
            font-size: 1rem;
            color: var(--text-light);
            margin-bottom: 40px;
            line-height: 1.8;
        }

        .section-title {
            font-size: 1.4rem;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .materials-list {
            list-style: none;
            margin-bottom: 40px;
        }

        .materials-list li {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-light);
        }

        .materials-list li i {
            color: var(--primary);
            font-size: 0.8rem;
        }

        .categories {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 40px;
        }

        .category-tag {
            background: #f4f4f4;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 0.85rem;
            color: var(--text);
            border: 1px solid #eee;
        }

        .size-selector {
            margin-bottom: 40px;
        }

        .sizes {
            display: flex;
            gap: 12px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .size-btn {
            width: 45px;
            height: 45px;
            border: 1px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }

        .size-btn:hover,
        .size-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .order-actions {
            background: #f9f9f9;
            padding: 30px;
            border-radius: var(--border-radius);
            border: 1px solid #eee;
            margin-bottom: 40px;
        }

        .order-actions h3 {
            margin-bottom: 20px;
            text-align: center;
            font-size: 1.5rem;
        }

        .whatsapp-btn {
            background: #25D366;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            border-radius: 8px;
            font-weight: 600;
            transition: var(--transition);
            margin-bottom: 15px;
        }

        .whatsapp-btn:hover {
            background: #128C7E;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
        }

        .custom-size-btn {
            background: var(--primary);
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
            border-radius: 8px;
            font-weight: 500;
            transition: var(--transition);
        }

        .custom-size-btn:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }

        .reviews {
            margin-top: 40px;
        }

        .rating {
            color: #ffc107;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .rating span {
            color: var(--text-light);
            font-size: 0.9rem;
        }



        /* Custom Size Form Modal */
        .custom-size-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
            z-index: 6000;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            touch-action: pan-y;
            /* prevent background page scroll */
            display: none;
            opacity: 0;
            transition: opacity 0.35s ease;
        }

        .custom-size-modal.active {
            display: block;
            opacity: 1;
        }

        .custom-size-content {
            background-color: var(--light);
            width: 90%;
            max-width: 900px;
            margin: 40px auto;
            border-radius: var(--border-radius);
            overflow: hidden;
            position: relative;
            transform: translateY(30px);
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .custom-size-modal.active .custom-size-content {
            transform: translateY(0);
        }

        .custom-size-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
            background: #fff;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .custom-size-header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .close-custom-size {
            background: #f5f5f5;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .close-custom-size:hover {
            background: #eee;
            transform: rotate(90deg);
        }

        .custom-size-body {
            padding: 40px;
        }

        .measurement-guide {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 40px;
            background: #fdfbf7;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #f1e9db;
        }

        .guide-step {
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }

        .step-num {
            background: var(--primary);
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 3px;
        }

        .step-text h4 {
            font-size: 1rem;
            margin-bottom: 5px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        .step-text p {
            font-size: 0.85rem;
            color: #666;
            line-height: 1.4;
        }

        .size-form {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .measurement-item {
            display: flex;
            align-items: center;
            gap: 30px;
            padding: 20px;
            background: #fff;
            border: 1px solid #eee;
            border-radius: 12px;
            transition: var(--transition);
        }

        .measurement-item:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow);
        }

        .measurement-img {
            width: 120px;
            height: 120px;
            flex-shrink: 0;
            border-radius: 8px;
            overflow: hidden;
            background: #f9f9f9;
            cursor: zoom-in;
            transition: transform 0.3s ease;
        }

        .measurement-img:hover {
            transform: scale(1.05);
        }

        .measurement-img img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        /* Image Lightbox Styles */
        .image-lightbox {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(10px);
            z-index: 7000;
            display: none;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .image-lightbox.active {
            display: flex;
            opacity: 1;
        }

        .lightbox-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .image-lightbox.active .lightbox-content {
            transform: scale(1);
        }

        .lightbox-content img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        }

        .close-lightbox {
            position: absolute;
            top: -50px;
            right: 0;
            color: white;
            font-size: 2.5rem;
            cursor: pointer;
            background: none;
            border: none;
            transition: var(--transition);
        }

        .close-lightbox:hover {
            color: var(--accent-color);
            transform: rotate(90deg);
        }

        .measurement-input {
            flex: 1;
        }

        .measurement-input label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .measurement-input input,
        .measurement-input select,
        .measurement-input textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
        }

        .measurement-input input:focus,
        .measurement-input select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        .m-tip {
            font-size: 0.8rem;
            color: #888;
            margin-top: 5px;
            font-style: italic;
            display: block;
        }

        .form-footer {
            display: flex;
            gap: 20px;
            margin-top: 40px;
            justify-content: center;
        }

        .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .mobile-header {
            display: none;
        }

        @media (max-width: 768px) {

            /* Layout */
            .product-grid {
                grid-template-columns: 1fr;
                gap: 0;
                margin-bottom: 40px;
            }

            .container {
                padding: 0;
            }

            /* Hide desktop header, show mobile header */
            header {
                display: none !important;
            }

            .mobile-header {
                display: flex !important;
                justify-content: space-between;
                align-items: center;
                padding: 12px 18px;
                background: #fff;
                position: sticky;
                top: 0;
                z-index: 2000;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            }

            .mobile-header .logo img {
                height: 38px;
            }

            .mobile-menu-trigger {
                font-size: 1.25rem;
                color: #111;
                cursor: pointer;
                padding: 5px;
            }

            /* Mobile Bottom App Bar */
            .mobile-app-bar {
                display: flex !important;
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background: #fff;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
                justify-content: space-around;
                align-items: center;
                height: 62px;
                z-index: 3000;
                border-top: 1px solid #f0f0f0;
                padding-bottom: env(safe-area-inset-bottom);
            }

            .app-bar-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #888;
                text-decoration: none;
                gap: 4px;
                flex: 1;
                font-size: 1.15rem;
                transition: color 0.3s;
            }

            .app-bar-item span {
                font-size: 0.6rem;
                font-weight: 500;
            }

            .app-bar-item.active {
                color: var(--accent-color);
            }

            /* Image Gallery */
            .image-gallery {
                position: static;
                /* Disable sticky on mobile */
            }

            .main-image {
                height: auto;
                aspect-ratio: 4 / 5;
                max-height: 460px;
                border-radius: 0;
                margin-bottom: 12px;
                box-shadow: none;
            }

            .main-image img {
                object-position: center top;
            }

            /* Thumbnails — horizontal scroll row */
            .thumbnails {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                gap: 8px;
                padding: 0 16px 12px;
                scrollbar-width: none;
            }

            .thumbnails::-webkit-scrollbar {
                display: none;
            }

            .thumbnail {
                flex: 0 0 60px;
                width: 60px;
                height: 60px;
                border-radius: 6px;
            }

            /* Details section */
            .details {
                padding: 0 16px;
            }

            .details h1 {
                font-size: 1.7rem;
                margin-bottom: 8px;
                line-height: 1.15;
            }

            .price {
                font-size: 1.2rem;
                margin-bottom: 12px;
            }

            .description {
                font-size: 0.88rem;
                line-height: 1.7;
                margin-bottom: 24px;
            }

            .section-title {
                font-size: 1.1rem;
                margin-bottom: 10px;
            }

            .materials-list {
                margin-bottom: 24px;
            }

            .materials-list li {
                font-size: 0.88rem;
            }

            .categories {
                margin-bottom: 24px;
            }

            .category-tag {
                font-size: 0.78rem;
                padding: 6px 14px;
            }

            /* Size selector */
            .size-selector {
                margin-bottom: 24px;
            }

            .size-btn {
                width: 40px;
                height: 40px;
                font-size: 0.85rem;
            }

            /* Order Actions */
            .order-actions {
                padding: 20px 16px;
                border-radius: 12px;
                margin-bottom: 20px;
            }

            .order-actions h3 {
                font-size: 1.2rem;
                margin-bottom: 14px;
            }

            .whatsapp-btn,
            .custom-size-btn {
                padding: 13px 12px;
                font-size: 0.9rem;
            }

            /* Custom size modal — scrollable inner content */
            .custom-size-modal {
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                touch-action: pan-y;
            }

            .custom-size-content {
                width: 100%;
                min-height: 100%;
                /* min-height not height — allows content to grow */
                height: auto;
                margin: 0;
                border-radius: 0;
                /* Remove transform slide-in on mobile to avoid clipping */
                transform: none !important;
                padding-bottom: 80px;
                /* clearance above bottom app bar */
            }

            .custom-size-body {
                padding: 18px 16px;
            }

            .measurement-guide {
                grid-template-columns: 1fr;
                gap: 14px;
                padding: 16px;
                margin-bottom: 24px;
            }

            .size-form {
                gap: 18px;
            }

            .measurement-item {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
                padding: 16px;
            }

            .measurement-img {
                width: 100%;
                max-width: 180px;
                height: 140px;
                margin: 0 auto;
            }

            .measurement-input input,
            .measurement-input select,
            .measurement-input textarea {
                font-size: 16px;
            }

            .custom-size-header {
                padding: 16px 18px;
            }

            .custom-size-header h2 {
                font-size: 1.4rem;
            }

            .form-footer {
                flex-direction: column;
                gap: 12px;
                margin-top: 24px;
            }

            .btn-submit,
            .form-footer .custom-size-btn {
                width: 100%;
                text-align: center;
            }

            /* Side Drawer */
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
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>


    <div class="container">


        <div class="product-grid">
            <!-- Left: Images -->
            <div class="image-gallery">
                <div class="main-image">
                    <img id="mainImageDisplay"
                        src="<?php echo htmlspecialchars($gallery_images[0] ?? $product['main_image']); ?>" alt="">
                </div>
                <div class="thumbnails">
                    <?php foreach ($gallery_images as $index => $img): ?>
                        <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                            onclick="changeImage('<?php echo htmlspecialchars($img); ?>', this)">
                            <img src="<?php echo htmlspecialchars($img); ?>" alt="">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right: Details -->
            <div class="details">
                <h1><?php echo htmlspecialchars($product['title']); ?></h1>
                <div class="rating">
                    <div>
                        <?php
                        $full_stars = floor($product['rating']);
                        for ($i = 0; $i < $full_stars; $i++)
                            echo '<i class="fas fa-star"></i>';
                        if ($product['rating'] > $full_stars)
                            echo '<i class="fas fa-star-half-alt"></i>';
                        ?>
                    </div>
                    <span><?php echo $product['rating']; ?> (<?php echo $product['review_count']; ?> reviews)</span>
                </div>
                <div class="price">Custom Stitched</div>
                <p class="description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

                <?php if (!empty($materials)): ?>
                    <h3 class="section-title">Materials Used</h3>
                    <ul class="materials-list">
                        <?php foreach ($materials as $m): ?>
                            <li><i class="fas fa-check"></i> <?php echo htmlspecialchars($m); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (!empty($categories)): ?>
                    <h3 class="section-title">Categories</h3>
                    <div class="categories">
                        <?php foreach ($categories as $c): ?>
                            <span class="category-tag"><?php echo htmlspecialchars($c); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="size-selector">
                    <h3 class="section-title">Select Size</h3>
                    <div class="sizes">
                        <?php foreach ($available_sizes as $size): ?>
                            <div class="size-btn"><?php echo htmlspecialchars($size); ?></div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin-top: 15px; font-size: 0.85rem; color: var(--text-light); font-style: italic;">
                        All sizes are custom stitched to your measurements
                    </p>
                </div>

                <div class="order-actions">
                    <h3>Ready to Order?</h3>
                    <a href="<?php echo htmlspecialchars($whatsapp_url, ENT_QUOTES, 'UTF-8'); ?>" class="whatsapp-btn" target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp"></i> Enquire Now on WhatsApp
                    </a>
                    <button id="addToWishlistBtn" class="whatsapp-btn"
                        style="background: #fff; color: #111; border: 1px solid #ddd; cursor: pointer; margin-bottom: 20px;">
                        <i class="far fa-heart"></i> Add to Wishlist
                    </button>
                    <a href="javascript:void(0)" class="custom-size-btn" onclick="openCustomSizeModal()">Enter Custom
                        Sizes</a>
                </div>
            </div>
        </div>

        <!-- Custom Size Modal -->
        <div id="customSizeModal" class="custom-size-modal">
            <div class="custom-size-content">
                <div class="custom-size-header">
                    <h2>Custom Measurement</h2>
                    <button class="close-custom-size" onclick="closeCustomSizeModal()">&times;</button>
                </div>
                <div class="custom-size-body">
                    <div class="measurement-guide">
                        <div class="guide-step">
                            <div class="step-num">1</div>
                            <div class="step-text">
                                <h4>Soft Tape</h4>
                                <p>Use a flexible cloth tape for accuracy.</p>
                            </div>
                        </div>
                        <div class="guide-step">
                            <div class="step-num">2</div>
                            <div class="step-text">
                                <h4>Fitted Clothes</h4>
                                <p>Measure over fitted innerwear.</p>
                            </div>
                        </div>
                    </div>

                    <form id="customSizeForm" class="size-form">
                        <!-- Bust -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Bust.jpg" alt="Bust">
                            </div>
                            <div class="measurement-input">
                                <label>Bust/Chest (inches) *</label>
                                <input type="number" name="bust" required step="0.5" placeholder="e.g. 36">
                                <span class="m-tip">Measure around the fullest part of your chest.</span>
                            </div>
                        </div>

                        <!-- Waist -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Waist.jpg" alt="Waist">
                            </div>
                            <div class="measurement-input">
                                <label>Waist (inches) *</label>
                                <input type="number" name="waist" required step="0.5" placeholder="e.g. 30">
                                <span class="m-tip">Measure around your natural waistline.</span>
                            </div>
                        </div>

                        <!-- Height -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Hight.jpg"
                                    alt="Height">
                            </div>
                            <div class="measurement-input">
                                <label>Height (inches) *</label>
                                <input type="number" name="height" required step="0.5" placeholder="e.g. 64">
                                <span class="m-tip">Total height from top of head to heels.</span>
                            </div>
                        </div>

                        <!-- Hips -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Hip.jpg" alt="Hips">
                            </div>
                            <div class="measurement-input">
                                <label>Hips (inches) *</label>
                                <input type="number" name="hips" required step="0.5" placeholder="e.g. 38">
                                <span class="m-tip">Measure around the fullest part of your hips.</span>
                            </div>
                        </div>

                        <!-- Hollow to Waist -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Hollowtowaist.jpg"
                                    alt="Hollow to Waist">
                            </div>
                            <div class="measurement-input">
                                <label>Hollow to Waist (inches) *</label>
                                <input type="number" name="hollow_to_waist" required step="0.5" placeholder="e.g. 14">
                                <span class="m-tip">Measure from the hollow of your neck to your natural waist.</span>
                            </div>
                        </div>

                        <!-- Hollow to Floor -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Hollowtoflowr.jpg"
                                    alt="Hollow to Floor">
                            </div>
                            <div class="measurement-input">
                                <label>Hollow to Floor (inches) *</label>
                                <input type="number" name="hollow_to_floor" required step="0.5" placeholder="e.g. 58">
                                <span class="m-tip">Measure from the hollow of your neck to the floor (with
                                    heels).</span>
                            </div>
                        </div>

                        <!-- Shoulder to Shoulder -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Shouldertoshoulder_back.jpg"
                                    alt="Shoulders">
                            </div>
                            <div class="measurement-input">
                                <label>Shoulder to Shoulder (Back) *</label>
                                <input type="number" name="shoulder_to_shoulder" required step="0.5"
                                    placeholder="e.g. 15">
                            </div>
                        </div>

                        <!-- Arm Length -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Armlength.jpg"
                                    alt="Arm">
                            </div>
                            <div class="measurement-input">
                                <label>Arm Length *</label>
                                <input type="number" name="arm_length" required step="0.5" placeholder="e.g. 21">
                            </div>
                        </div>

                        <!-- Bicep -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Biceps.jpg"
                                    alt="Bicep">
                            </div>
                            <div class="measurement-input">
                                <label>Bicep (inches)</label>
                                <input type="number" name="bicep" step="0.5" placeholder="e.g. 12">
                            </div>
                        </div>

                        <!-- Shoulder to Waist -->
                        <div class="measurement-item">
                            <div class="measurement-img" onclick="openImageLightbox(this.querySelector('img').src)">
                                <img src="https://raw.githubusercontent.com/ashonbaiju/Size/main/Shouldertowaist.jpg"
                                    alt="Shoulder to Waist">
                            </div>
                            <div class="measurement-input">
                                <label>Shoulder to Waist *</label>
                                <input type="number" name="shoulder_to_waist" required step="0.5" placeholder="e.g. 17">
                            </div>
                        </div>

                        <!-- Garment Length - NON-MANDATORY dropdown -->
                        <div class="measurement-item">
                            <div class="measurement-input">
                                <label>Desired Garment Length (Optional)</label>
                                <select name="garment_length">
                                    <option value="">Select length (optional)</option>
                                    <option value="36">Short (36 inches)</option>
                                    <option value="40">Mini (40 inches)</option>
                                    <option value="45">Knee Length (45 inches)</option>
                                    <option value="48">Below Knee (48 inches)</option>
                                    <option value="52">Midi (52 inches)</option>
                                    <option value="56">Tea Length (56 inches)</option>
                                    <option value="60">Floor Length (60 inches)</option>
                                    <option value="custom">Custom (enter below)</option>
                                </select>
                                <input type="number" name="garment_length_custom" step="0.5" placeholder="Enter custom length (inches)" style="margin-top: 8px; display: none;">
                                <span class="m-tip">Select the desired length of the outfit (optional).</span>
                            </div>
                        </div>

                        <!-- Sleeve Type & Length - NON-MANDATORY dropdowns -->
                        <div class="measurement-item">
                            <div class="measurement-input">
                                <label>Sleeve Type (Optional)</label>
                                <select name="sleeve_type">
                                    <option value="">Select sleeve type (optional)</option>
                                    <option value="Sleeveless">Sleeveless</option>
                                    <option value="Cap Sleeve">Cap Sleeve</option>
                                    <option value="Short Sleeve">Short Sleeve</option>
                                    <option value="Elbow Length">Elbow Length</option>
                                    <option value="Three-Quarter">Three-Quarter Sleeve</option>
                                    <option value="Full Sleeve">Full Sleeve</option>
                                    <option value="Custom">Custom (enter length below)</option>
                                </select>
                                <input type="number" name="sleeve_length" step="0.5" placeholder="Custom sleeve length (inches)" style="margin-top: 8px; display: none;">
                                <span class="m-tip">Choose your preferred sleeve style (optional).</span>
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="measurement-item" style="border-left: 4px solid var(--primary);">
                            <div class="measurement-input">
                                <label>Shipping Address *</label>
                                <textarea name="address" rows="3" required
                                    placeholder="Enter full address with PIN code"></textarea>
                            </div>
                        </div>

                        <!-- Additional Notes -->
                        <div class="measurement-item">
                            <div class="measurement-input">
                                <label>Additional Notes / Special Instructions</label>
                                <textarea name="notes" rows="3"
                                    placeholder="Any specific requirements or instructions..."></textarea>
                            </div>
                        </div>

                        <div class="form-footer">
                            <button type="button" class="btn-submit" onclick="submitCustomSizes()">Submit &
                                WhatsApp</button>
                            <button type="button" class="custom-size-btn" style="background: #eee; color: #333;"
                                onclick="closeCustomSizeModal()">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    <?php include 'footer.php'; ?>

    <!-- Mobile Bottom App Bar -->
    <div class="mobile-app-bar">
        <a href="index.php" class="app-bar-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="collections.php" class="app-bar-item"><i class="fas fa-search"></i><span>Shop</span></a>
        <a href="wishlist.php" class="app-bar-item header-wishlist-icon"><i
                class="far fa-heart"></i><span>Wishlist</span></a>
        <a href="profile.php" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
    </div>

    <div id="imageLightbox" class="image-lightbox" onclick="closeImageLightbox()">
        <div class="lightbox-content" onclick="event.stopPropagation()">
            <button class="close-lightbox" onclick="closeImageLightbox()">&times;</button>
            <img id="lightboxImg" src="" alt="Zoomed Image">
        </div>
    </div>

    <script>
        function openImageLightbox(src) {
            const lightbox = document.getElementById('imageLightbox');
            const img = document.getElementById('lightboxImg');
            img.src = src;
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeImageLightbox() {
            const lightbox = document.getElementById('imageLightbox');
            lightbox.classList.remove('active');
            if (!document.getElementById('customSizeModal').classList.contains('active')) {
                document.body.style.overflow = '';
            }
        }

        function openCustomSizeModal() {
            document.getElementById('customSizeModal').classList.add('active');
            document.body.classList.add('modal-open');
        }

        function closeCustomSizeModal() {
            document.getElementById('customSizeModal').classList.remove('active');
            document.body.classList.remove('modal-open');
        }

        // Toggle custom length input for garment length (optional)
        const garmentLengthSelect = document.querySelector('select[name="garment_length"]');
        const garmentLengthCustom = document.querySelector('input[name="garment_length_custom"]');
        if (garmentLengthSelect) {
            garmentLengthSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    garmentLengthCustom.style.display = 'block';
                } else {
                    garmentLengthCustom.style.display = 'none';
                    garmentLengthCustom.value = '';
                }
            });
        }

        // Toggle custom sleeve length input (optional)
        const sleeveTypeSelect = document.querySelector('select[name="sleeve_type"]');
        const sleeveLengthInput = document.querySelector('input[name="sleeve_length"]');
        if (sleeveTypeSelect) {
            sleeveTypeSelect.addEventListener('change', function() {
                if (this.value === 'Custom') {
                    sleeveLengthInput.style.display = 'block';
                } else {
                    sleeveLengthInput.style.display = 'none';
                    sleeveLengthInput.value = '';
                }
            });
        }

        function submitCustomSizes() {
            const form = document.getElementById('customSizeForm');
            const formData = new FormData(form);

            // Validate only required fields (bust, waist, height, hips, hollow_to_waist, hollow_to_floor, shoulder_to_shoulder, arm_length, shoulder_to_waist, address)
            const requiredFields = ['bust', 'waist', 'height', 'hips', 'hollow_to_waist', 'hollow_to_floor', 'shoulder_to_shoulder', 'arm_length', 'shoulder_to_waist', 'address'];
            let isValid = true;
            for (let field of requiredFields) {
                if (!formData.get(field)) {
                    isValid = false;
                    break;
                }
            }

            if (!isValid) {
                alert('Please fill in all required measurement fields (marked with *).');
                return;
            }

            const data = Object.fromEntries(formData.entries());
            const productName = <?php echo json_encode((string)$product['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

            // Determine final garment length (if provided)
            let garmentLengthValue = '';
            if (data.garment_length && data.garment_length !== '') {
                garmentLengthValue = data.garment_length;
                if (garmentLengthValue === 'custom' && data.garment_length_custom) {
                    garmentLengthValue = data.garment_length_custom + ' (custom)';
                }
                garmentLengthValue = `%0A• Garment Length: ${garmentLengthValue} inches`;
            }

            // Determine final sleeve info (if provided)
            let sleeveInfo = '';
            if (data.sleeve_type && data.sleeve_type !== '') {
                sleeveInfo = data.sleeve_type;
                if (sleeveInfo === 'Custom' && data.sleeve_length) {
                    sleeveInfo += ` - ${data.sleeve_length} inches`;
                }
                sleeveInfo = `%0A• Sleeve: ${sleeveInfo}`;
            }

            let message = `*CUSTOM SIZE ORDER REQUEST*%0A%0A`;
            message += `*Product:* ${productName}%0A%0A`;
            message += `*MEASUREMENTS:*%0A`;
            message += `• Bust: ${data.bust} inches%0A`;
            message += `• Waist: ${data.waist} inches%0A`;
            message += `• Height: ${data.height} inches%0A`;
            message += `• Hips: ${data.hips} inches%0A`;
            message += `• Hollow to Waist: ${data.hollow_to_waist} inches%0A`;
            message += `• Hollow to Floor: ${data.hollow_to_floor} inches%0A`;
            message += `• Shoulder: ${data.shoulder_to_shoulder} inches%0A`;
            message += `• Arm Length: ${data.arm_length} inches%0A`;
            if (data.bicep) message += `• Bicep: ${data.bicep} inches%0A`;
            message += `• Shoulder to Waist: ${data.shoulder_to_waist} inches%0A`;
            if (garmentLengthValue) message += garmentLengthValue;
            if (sleeveInfo) message += sleeveInfo;
            message += `%0A%0A*SHIPPING ADDRESS:*%0A${data.address}%0A%0A`;
            if (data.notes) message += `*ADDITIONAL NOTES:*%0A${data.notes}%0A%0A`;
            message += `Please process my custom stitched order. Thank you!`;

            const whatsappUrl = `https://wa.me/<?php echo $whatsapp_number; ?>?text=${message}`;
            window.open(whatsappUrl, '_blank');
            closeCustomSizeModal();
        }

        function changeImage(src, element) {
            document.getElementById('mainImageDisplay').src = src;
            document.querySelectorAll('.thumbnail').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
        }

        // Simple size selection
        document.querySelectorAll('.size-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });
        // Wishlist Logic
        const currentProduct = {
            id: <?php echo (int)$product['id']; ?>,
            title: <?php echo json_encode((string)$product['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            main_image: <?php echo json_encode((string)$product['main_image'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            price_text: "Custom Stitched"
        };

        const addBtn = document.getElementById('addToWishlistBtn');
        if (addBtn) {
            addBtn.addEventListener('click', () => {
                const added = Wishlist.toggle(currentProduct);
                if (added) {
                    addBtn.innerHTML = '<i class="fas fa-heart"></i> Remove from Wishlist';
                    addBtn.style.color = '#e74c3c';
                } else {
                    addBtn.innerHTML = '<i class="far fa-heart"></i> Add to Wishlist';
                    addBtn.style.color = '#111';
                }
            });

            // Initial state
            if (Wishlist.isInWishlist(currentProduct.id)) {
                addBtn.innerHTML = '<i class="fas fa-heart"></i> Remove from Wishlist';
                addBtn.style.color = '#e74c3c';
            }
        }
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
    <script src="wishlist.js"></script>

</body>

</html>