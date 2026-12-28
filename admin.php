<?php
require_once 'security.php';
ziya_start_secure_session();
ziya_send_security_headers(true);
require_once 'db.php';

ziya_ensure_security_tables($pdo);
ziya_ensure_reviews_table($pdo);
ziya_require_admin();

$message = '';
$error = '';
$allowed_tabs = ['dashboard', 'products', 'slider', 'enquiries', 'reviews', 'security'];
$requested_tab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'dashboard';
$active_tab = in_array($requested_tab, $allowed_tabs, true) ? $requested_tab : 'dashboard';

// --- POST-ONLY STATE-CHANGING ACTIONS (ALL CSRF-PROTECTED) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ziya_verify_csrf()) {
        http_response_code(403);
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif (isset($_POST['logout'])) {
        ziya_logout_admin();
        header('Location: admin_login.php?logged_out=1');
        exit;
    } elseif (isset($_POST['handle_product'])) {
        $raw_id = $_POST['product_id'] ?? '';
        $id = ($raw_id !== '') ? filter_var($raw_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
        if ($raw_id !== '' && $id === false) {
            $error = 'Invalid product ID.';
        } else {
            $title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
            $desc = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
            $is_occasional = isset($_POST['is_occasional']) ? 1 : 0;
            $is_top_collection = isset($_POST['is_top_collection']) ? 1 : 0;

            $raw_materials = isset($_POST['materials']) && is_string($_POST['materials']) ? $_POST['materials'] : '';
            $raw_categories = isset($_POST['categories']) && is_string($_POST['categories']) ? $_POST['categories'] : '';
            $allowed_sizes = ['S', 'M', 'L', 'XL', 'XXL', 'Custom'];
            $posted_sizes = isset($_POST['available_sizes']) && is_array($_POST['available_sizes']) ? $_POST['available_sizes'] : [];
            $clean_sizes = array_values(array_intersect($posted_sizes, $allowed_sizes));

            $materials = json_encode(array_values(array_filter(array_map('trim', explode("\n", $raw_materials)))));
            $categories = json_encode(array_values(array_filter(array_map('trim', explode("\n", $raw_categories)))));
            $available_sizes = json_encode($clean_sizes);

            $main_image = ziya_safe_url(isset($_POST['existing_main_image']) && is_string($_POST['existing_main_image']) ? $_POST['existing_main_image'] : '');
            $upload_err = null;
            if (isset($_FILES['main_image']) && is_array($_FILES['main_image'])) {
                $uploaded_main = ziya_handle_image_upload($_FILES['main_image'], 'prod_', $upload_err);
                if ($upload_err) {
                    $error = $upload_err;
                } elseif ($uploaded_main !== null) {
                    $main_image = $uploaded_main;
                }
            }

            // Handle Gallery Images
            $existing_gallery_raw = isset($_POST['existing_gallery']) && is_string($_POST['existing_gallery']) ? $_POST['existing_gallery'] : '[]';
            $decoded_gallery = json_decode($existing_gallery_raw, true);
            $gallery_paths = [];
            if (is_array($decoded_gallery)) {
                foreach ($decoded_gallery as $gp) {
                    $safe_gp = is_string($gp) ? ziya_safe_url($gp) : '';
                    if ($safe_gp !== '') {
                        $gallery_paths[] = $safe_gp;
                    }
                }
            }

            if (!$error && isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'] ?? null)) {
                $new_gallery = [];
                foreach ($_FILES['gallery_images']['name'] as $key => $name) {
                    $gal_file = [
                        'name' => $name,
                        'type' => $_FILES['gallery_images']['type'][$key] ?? '',
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$key] ?? '',
                        'error' => $_FILES['gallery_images']['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $_FILES['gallery_images']['size'][$key] ?? 0,
                    ];
                    $gal_err = null;
                    $uploaded_gal = ziya_handle_image_upload($gal_file, 'gal_', $gal_err);
                    if ($gal_err) {
                        $error = $gal_err;
                        break;
                    }
                    if ($uploaded_gal !== null) {
                        $new_gallery[] = $uploaded_gal;
                    }
                }
                if (!$error && !empty($new_gallery)) {
                    $gallery_paths = $new_gallery;
                }
            }

            if (!$error) {
                if ($title === '' || strlen($title) > 255) {
                    $error = 'Please enter a valid product title (1–255 characters).';
                } else {
                    $gallery_json = json_encode($gallery_paths);
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE products SET title=?, description=?, main_image=?, images=?, materials=?, categories=?, available_sizes=?, is_occasional=?, is_top_collection=? WHERE id=?");
                        $stmt->execute([$title, $desc, $main_image, $gallery_json, $materials, $categories, $available_sizes, $is_occasional, $is_top_collection, $id]);
                        $message = "Product updated.";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO products (title, description, main_image, images, materials, categories, available_sizes, is_occasional, is_top_collection) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$title, $desc, $main_image, $gallery_json, $materials, $categories, $available_sizes, $is_occasional, $is_top_collection]);
                        $message = "Product added.";
                    }
                }
            }
        }
        $active_tab = 'products';
    } elseif (isset($_POST['delete_product'])) {
        $del_id = filter_var($_POST['delete_product'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($del_id) {
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$del_id]);
            $message = "Product deleted.";
        } else {
            $error = 'Invalid product ID.';
        }
        $active_tab = 'products';
    } elseif (isset($_POST['handle_slide'])) {
        $raw_id = $_POST['slide_id'] ?? '';
        $id = ($raw_id !== '') ? filter_var($raw_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
        if ($raw_id !== '' && $id === false) {
            $error = 'Invalid slide ID.';
        } else {
            $title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
            $desc = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
            $custom_text = isset($_POST['custom_text']) && is_string($_POST['custom_text']) ? trim($_POST['custom_text']) : '';
            $order = isset($_POST['order_rank']) && is_numeric($_POST['order_rank']) ? (int)$_POST['order_rank'] : 0;
            $show_text = isset($_POST['show_text']) ? 1 : 0;
            $show_search = isset($_POST['show_search']) ? 1 : 0;

            $image_url_input = isset($_POST['image_url']) && is_string($_POST['image_url']) ? trim($_POST['image_url']) : '';
            $existing_img_input = isset($_POST['existing_image']) && is_string($_POST['existing_image']) ? trim($_POST['existing_image']) : '';

            if ($image_url_input !== '') {
                $image_path = ziya_safe_url($image_url_input);
                if ($image_path === '') {
                    $error = 'Image URL must be a valid http(s) URL.';
                }
            } else {
                $image_path = ziya_safe_url($existing_img_input);
            }

            if (!$error && isset($_FILES['slide_file']) && is_array($_FILES['slide_file'])) {
                $slide_err = null;
                $uploaded_slide = ziya_handle_image_upload($_FILES['slide_file'], 'slide_', $slide_err);
                if ($slide_err) {
                    $error = $slide_err;
                } elseif ($uploaded_slide !== null) {
                    $image_path = $uploaded_slide;
                }
            }

            if (!$error) {
                if ($image_path === '') {
                    $error = 'Please upload a valid slide image or provide a valid http(s) URL.';
                } elseif ($id) {
                    $stmt = $pdo->prepare("UPDATE hero_slides SET title=?, description=?, custom_text=?, image_path=?, order_rank=?, show_text=?, show_search=? WHERE id=?");
                    $stmt->execute([$title, $desc, $custom_text, $image_path, $order, $show_text, $show_search, $id]);
                    $message = "Slide updated.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO hero_slides (title, description, custom_text, image_path, order_rank, show_text, show_search) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $desc, $custom_text, $image_path, $order, $show_text, $show_search]);
                    $message = "Slide added.";
                }
            }
        }
        $active_tab = 'slider';
    } elseif (isset($_POST['delete_slide'])) {
        $del_id = filter_var($_POST['delete_slide'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($del_id) {
            $pdo->prepare("DELETE FROM hero_slides WHERE id = ?")->execute([$del_id]);
            $message = "Slide deleted.";
        } else {
            $error = 'Invalid slide ID.';
        }
        $active_tab = 'slider';
    } elseif (isset($_POST['mark_replied'])) {
        $enq_id = filter_var($_POST['mark_replied'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($enq_id) {
            $pdo->prepare("UPDATE enquiries SET status = 'Replied' WHERE id = ?")->execute([$enq_id]);
            $message = "Enquiry marked as replied.";
        } else {
            $error = 'Invalid enquiry ID.';
        }
        $active_tab = 'enquiries';
    } elseif (isset($_POST['toggle_review_status'])) {
        $rev_id = filter_var($_POST['toggle_review_status'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($rev_id) {
            $stmt = $pdo->prepare("SELECT product_id, status FROM reviews WHERE id = ? LIMIT 1");
            $stmt->execute([$rev_id]);
            $rev = $stmt->fetch();
            if ($rev) {
                $new_status = ($rev['status'] === 'Approved') ? 'Hidden' : 'Approved';
                $pdo->prepare("UPDATE reviews SET status = ? WHERE id = ?")->execute([$new_status, $rev_id]);
                if (!empty($rev['product_id'])) {
                    ziya_recalculate_product_rating($pdo, (int)$rev['product_id']);
                }
                $message = 'Review ' . ($new_status === 'Approved' ? 'approved and visible.' : 'hidden from public site.');
            }
        } else {
            $error = 'Invalid review ID.';
        }
        $active_tab = 'reviews';
    } elseif (isset($_POST['delete_review'])) {
        $rev_id = filter_var($_POST['delete_review'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($rev_id) {
            $stmt = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ? LIMIT 1");
            $stmt->execute([$rev_id]);
            $rev = $stmt->fetch();
            if ($rev) {
                $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$rev_id]);
                if (!empty($rev['product_id'])) {
                    ziya_recalculate_product_rating($pdo, (int)$rev['product_id']);
                }
                $message = 'Review deleted.';
            }
        } else {
            $error = 'Invalid review ID.';
        }
        $active_tab = 'reviews';
    } elseif (isset($_POST['change_password'])) {
        $current_password = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_username = isset($_POST['new_username']) && is_string($_POST['new_username']) ? trim($_POST['new_username']) : '';
        $new_password = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_SESSION['admin_id']]);
        $current_admin = $stmt->fetch();

        if (!$current_admin || !password_verify($current_password, (string)$current_admin['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new_username !== '' && !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $new_username)) {
            $error = 'Username must be 3–50 characters using only letters, numbers, dot, underscore, or hyphen.';
        } elseif ($new_password !== '' && strlen($new_password) < 10) {
            $error = 'New password must be at least 10 characters long.';
        } elseif ($new_password !== '' && !hash_equals($new_password, $confirm_password)) {
            $error = 'New passwords do not match.';
        } elseif ($new_username === '' && $new_password === '') {
            $error = 'Please enter a new username or new password to update.';
        } else {
            $target_username = ($new_username !== '') ? $new_username : (string)$current_admin['username'];
            $target_hash = ($new_password !== '') ? password_hash($new_password, PASSWORD_DEFAULT) : (string)$current_admin['password_hash'];

            try {
                $upd = $pdo->prepare("UPDATE admin_users SET username = ?, password_hash = ? WHERE id = ?");
                $upd->execute([$target_username, $target_hash, (int)$current_admin['id']]);
                session_regenerate_id(true);
                $_SESSION['admin_username'] = $target_username;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $message = 'Admin account credentials updated.';
            } catch (PDOException $e) {
                $error = 'Could not update credentials (username may already be taken).';
            }
        }
        $active_tab = 'security';
    }
}

// --- STATS CALCULATION ---
$today = date('Y-m-d');
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_enquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
$unread_enquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'Pending'")->fetchColumn();
$total_reviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$total_visitors = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_ip) FROM site_stats")->fetchColumn();
$today_stmt = $pdo->prepare("SELECT COUNT(DISTINCT visitor_ip) FROM site_stats WHERE visit_date = ?");
$today_stmt->execute([$today]);
$today_visitors = (int)$today_stmt->fetchColumn();

// Top Products (by view_count)
$top_products = $pdo->query("SELECT * FROM products ORDER BY view_count DESC LIMIT 5")->fetchAll();

// Category Breakdown
$all_cats_json = $pdo->query("SELECT categories FROM products")->fetchAll(PDO::FETCH_COLUMN);
$cat_counts = [];
foreach ($all_cats_json as $json) {
    $cats = json_decode((string)$json, true);
    if (is_array($cats)) {
        foreach ($cats as $c) {
            if (is_string($c) && $c !== '') {
                $cat_counts[$c] = ($cat_counts[$c] ?? 0) + 1;
            }
        }
    }
}
arsort($cat_counts);

// Fetch Data
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
$slides = $pdo->query("SELECT * FROM hero_slides ORDER BY order_rank ASC")->fetchAll();
$enquiries = $pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC")->fetchAll();
$reviews_all = $pdo->query("SELECT r.*, p.title AS product_title FROM reviews r LEFT JOIN products p ON p.id = r.product_id ORDER BY r.id DESC")->fetchAll();

$edit_product = null;
$edit_product_id = filter_input(INPUT_GET, 'edit_product', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($edit_product_id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$edit_product_id]);
    $edit_product = $stmt->fetch() ?: null;
}

$edit_slide = null;
$edit_slide_id = filter_input(INPUT_GET, 'edit_slide', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($edit_slide_id) {
    $stmt = $pdo->prepare("SELECT * FROM hero_slides WHERE id = ?");
    $stmt->execute([$edit_slide_id]);
    $edit_slide = $stmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ZIYA Designs Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary: #111;
            --accent: #c49a6c;
            --bg: #f8f9fa;
            --white: #fff;
            --text-muted: #6c757d;
            --border-color: #e9ecef;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: #333; overflow-x: clip; }

        /* Sidebar Wrapper */
        .admin-wrapper { display: flex; min-height: 100vh; }

        .sidebar {
            width: var(--sidebar-width);
            background: var(--primary);
            color: #fff;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            height: 100dvh;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            left: 0;
            top: 0;
            z-index: 5000;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 4500;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-brand {
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 20px;
            position: relative;
        }

        .close-sidebar {
            display: none;
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            color: #fff;
            cursor: pointer;
        }

        .sidebar-brand img { 
            height: 45px; 
            width: auto; 
            max-width: 100%;
            object-fit: contain;
            filter: brightness(0) invert(1); /* Make logo white for dark sidebar */
        }

        .nav-links { list-style: none; }
        .nav-link { 
            padding: 15px 30px; 
            display: flex; 
            align-items: center; 
            gap: 15px; 
            color: #ccc; 
            text-decoration: none; 
            transition: 0.3s;
            border-left: 4px solid transparent;
        }
        .nav-link:hover, .nav-link.active { background: #1a1a1a; color: #fff; border-left-color: var(--accent); }
        .nav-link i { font-size: 1.1rem; width: 20px; }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 40px;
            width: calc(100% - var(--sidebar-width));
        }

        /* Mobile Header */
        .mobile-admin-header {
            display: none;
            background: var(--white);
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 4000;
            box-shadow: var(--shadow);
            justify-content: space-between;
            align-items: center;
        }

        .menu-toggle {
            font-size: 1.2rem;
            color: var(--primary);
            cursor: pointer;
        }

        .mobile-admin-header .logo img {
            height: 35px;
        }

        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .top-header h1 { font-size: 1.8rem; font-weight: 600; }

        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: var(--white); padding: 25px; border-radius: 15px; box-shadow: var(--shadow); position: relative; overflow: hidden; }
        .stat-card h3 { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .stat-card .value { font-size: 2rem; font-weight: 600; color: var(--primary); }
        .stat-card .icon { position: absolute; right: 20px; bottom: 20px; font-size: 2.5rem; color: rgba(0,0,0,0.05); }

        /* Dashboard Bottom Grid */
        .dash-bottom-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .panel { background: var(--white); border-radius: 15px; padding: 25px; box-shadow: var(--shadow); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; }
        .panel-header h2 { font-size: 1.1rem; }

        /* Tables & Lists */
        .product-mini-list { list-style: none; }
        .product-mini-item { display: flex; align-items: center; gap: 15px; padding: 12px 0; border-bottom: 1px solid var(--border-color); }
        .product-mini-item:last-child { border-bottom: none; }
        .product-mini-item img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .product-mini-info { flex: 1; }
        .product-mini-info h4 { font-size: 0.9rem; font-weight: 600; }
        .product-mini-info p { font-size: 0.8rem; color: var(--text-muted); }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-views { background: #e3f2fd; color: #1976d2; }

        /* Categorized List */
        .cat-list { list-style: none; }
        .cat-item { display: flex; justify-content: space-between; padding: 10px 0; font-size: 0.9rem; border-bottom: 1px solid #f8f9fa; }

        /* Forms */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 0.9rem; }
        .form-group input, .form-group textarea, .form-group select { 
            width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 10px; 
            font-family: inherit; background: #fafafa;
        }
        .btn-action { 
            background: var(--primary); color: #fff; padding: 12px 25px; border: none; 
            border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.3s;
        }
        .btn-action:hover { opacity: 0.8; transform: translateY(-2px); }

        /* Tables */
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .data-table th { text-align: left; padding: 15px; border-bottom: 2px solid var(--border-color); font-size: 0.85rem; color: var(--text-muted); }
        .data-table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 0.9rem; }
        .data-table img { width: 60px; height: 60px; border-radius: 10px; object-fit: cover; }

        .actions-cell { display: flex; gap: 10px; }
        .btn-icon { width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; transition: 0.3s; }
        .btn-edit { background: #e3f2fd; color: #2196f3; }
        .btn-delete { background: #fdeaea; color: #e74c3c; }

        /* Custom Toggle Switch Style */
        .switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
        }

        .switch input { 
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--accent);
        }

        input:focus + .slider {
            box-shadow: 0 0 1px var(--accent);
        }

        input:checked + .slider:before {
            -webkit-transform: translateX(22px);
            -ms-transform: translateX(22px);
            transform: translateX(22px);
        }

        .toggle-label {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            cursor: pointer;
            margin-bottom: 5px;
        }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-success { background: #d4edda; color: #155724; }

        /* --- PREVIEW UI ENHANCEMENTS --- */
        
        /* Size Picker Pills */
        .size-picker {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .size-pill {
            position: relative;
            cursor: pointer;
        }

        .size-pill input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .size-label {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 50px;
            height: 40px;
            padding: 0 15px;
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--primary);
            transition: all 0.2s ease;
        }

        .size-pill:hover .size-label {
            border-color: var(--accent);
            background: #fdfaf6;
        }

        .size-pill input:checked + .size-label {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
            box-shadow: 0 4px 10px rgba(196, 154, 108, 0.2);
        }

        /* Toggle Switches */
        .toggle-group {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            padding: 20px;
            background: #fafafa;
            border-radius: 12px;
            border: 1px solid #f0f0f0;
            margin-top: 10px;
        }

        .toggle-item {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #e0e0e0;
            transition: .3s;
            border-radius: 34px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .toggle-switch input:checked + .toggle-slider {
            background-color: var(--accent);
        }

        .toggle-switch input:checked + .toggle-slider:before {
            transform: translateX(20px);
        }

        .toggle-text {
            font-size: 0.9rem;
            font-weight: 500;
            color: #444;
        }

        /* Select All Button */
        .btn-select-all {
            background: transparent;
            border: 1px solid var(--accent);
            color: var(--accent);
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            margin-left: 10px;
        }

        .btn-select-all:hover {
            background: var(--accent);
            color: #fff;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .alert-error {
            background: #fdeaea;
            color: #c0392b;
            border: 1px solid #f5c6cb;
        }

        .inline-action-form {
            display: inline;
            margin: 0;
        }

        .logout-btn {
            background: none;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-family: inherit;
            font-size: inherit;
            color: #ff7675;
            margin-top: 40px;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 992px) {
            .dash-bottom-grid { grid-template-columns: 1fr; }
            .sidebar { transform: translateX(-100%); width: 280px; }
            .sidebar.active { transform: translateX(0); }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .main-content { margin-left: 0; width: 100%; padding: 25px; }
            .mobile-admin-header { display: flex; }
            .close-sidebar { display: block; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
            .top-header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header h1 { font-size: 1.5rem; }
        }

    </style>
</head>
<body>

    <div class="mobile-admin-header">
        <div class="menu-toggle" onclick="toggleSidebar(true)">
            <i class="fas fa-bars"></i>
        </div>
        <div class="logo">
            <img src="logo_new1.png" alt="ZIYA">
        </div>
        <div class="user-icon">
            <i class="far fa-user"></i>
        </div>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar(false)"></div>

    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <a href="index.php"><img src="logo_new1.png" alt="ZIYA Designs"></a>
                <div class="close-sidebar" onclick="toggleSidebar(false)">
                    <i class="fas fa-times"></i>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="?tab=dashboard" class="nav-link <?= $active_tab == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="?tab=products" class="nav-link <?= $active_tab == 'products' ? 'active' : '' ?>"><i class="fas fa-shopping-bag"></i> Products</a></li>
                <li><a href="?tab=slider" class="nav-link <?= $active_tab == 'slider' ? 'active' : '' ?>"><i class="fas fa-image"></i> Hero Slider</a></li>
                <li><a href="?tab=enquiries" class="nav-link <?= $active_tab == 'enquiries' ? 'active' : '' ?>"><i class="fas fa-envelope"></i> Enquiries <small style="background: red; border-radius: 50%; padding: 2px 6px; font-size: 10px;"><?= (int)$unread_enquiries ?></small></a></li>
                <li><a href="?tab=reviews" class="nav-link <?= $active_tab == 'reviews' ? 'active' : '' ?>"><i class="fas fa-star"></i> Reviews <small style="background: var(--accent); color: #fff; border-radius: 50%; padding: 2px 6px; font-size: 10px;"><?= (int)$total_reviews ?></small></a></li>
                <li><a href="?tab=security" class="nav-link <?= $active_tab == 'security' ? 'active' : '' ?>"><i class="fas fa-shield-alt"></i> Security</a></li>
                <li><a href="index.php" class="nav-link" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> View Site</a></li>
                <li>
                    <form method="POST" style="margin: 0;">
                        <?= ziya_csrf_field() ?>
                        <button type="submit" name="logout" value="1" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</button>
                    </form>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-header">
                <h1><?= h(ucfirst($active_tab)) ?></h1>
                <div class="user-info">
                    <span>Welcome, <strong><?= h($_SESSION['admin_username'] ?? 'Admin') ?></strong></span>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= h($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= h($error) ?></div>
            <?php endif; ?>

            <?php if ($active_tab == 'dashboard'): ?>
                <!-- Dashboard Content -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Products</h3>
                        <div class="value"><?= $total_products ?></div>
                        <i class="fas fa-shopping-bag icon"></i>
                    </div>
                    <div class="stat-card">
                        <h3>Visitors (Today)</h3>
                        <div class="value"><?= $today_visitors ?></div>
                        <i class="fas fa-user-friends icon"></i>
                    </div>
                    <div class="stat-card">
                        <h3>Total Visitors</h3>
                        <div class="value"><?= $total_visitors ?></div>
                        <i class="fas fa-chart-line icon"></i>
                    </div>
                    <div class="stat-card">
                        <h3>Enquiries</h3>
                        <div class="value"><?= $total_enquiries ?></div>
                        <i class="fas fa-envelope icon"></i>
                    </div>
                </div>

                <div class="dash-bottom-grid">
                    <div class="panel">
                        <div class="panel-header">
                            <h2>Top Performing Products</h2>
                            <a href="?tab=products" style="font-size: 0.8rem; color: var(--accent);">View All</a>
                        </div>
                        <ul class="product-mini-list">
                            <?php foreach ($top_products as $tp): ?>
                                <li class="product-mini-item">
                                    <img src="<?= h(ziya_safe_url($tp['main_image'] ?? '')) ?>" alt="">
                                    <div class="product-info">
                                        <h4><?= h($tp['title']) ?></h4>
                                        <p>Custom Stitched</p>
                                    </div>
                                    <span class="badge badge-views"><?= (int)$tp['view_count'] ?> views</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="panel">
                        <div class="panel-header">
                            <h2>Category Breakdown</h2>
                        </div>
                        <ul class="cat-list">
                            <?php foreach (array_slice($cat_counts, 0, 8) as $cat => $count): ?>
                                <li class="cat-item">
                                    <span><?= htmlspecialchars($cat) ?></span>
                                    <strong><?= $count ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

            <?php elseif ($active_tab == 'products'): ?>
                <!-- Products Management -->
                <div class="panel" style="margin-bottom: 30px;">
                    <div class="panel-header">
                        <h2><?= $edit_product ? 'Edit Product' : 'Add New Product' ?></h2>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <?= ziya_csrf_field() ?>
                        <input type="hidden" name="handle_product" value="1">
                        <?php if($edit_product): ?><input type="hidden" name="product_id" value="<?= (int)$edit_product['id'] ?>"><?php endif; ?>
                        <input type="hidden" name="existing_main_image" value="<?= h(ziya_safe_url($edit_product['main_image'] ?? '')) ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" name="title" required maxlength="255" value="<?= h($edit_product['title'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Available Sizes <button type="button" onclick="selectAllSizes()" class="btn-select-all">Select All</button></label>
                                <div class="size-picker">
                                    <?php 
                                    $selected_sizes = $edit_product ? json_decode($edit_product['available_sizes'], true) : [];
                                    if (!is_array($selected_sizes)) $selected_sizes = [];
                                    foreach(['S', 'M', 'L', 'XL', 'XXL', 'Custom'] as $sz): 
                                    ?>
                                        <label class="size-pill">
                                            <input type="checkbox" class="size-cb" name="available_sizes[]" value="<?= $sz ?>" <?= in_array($sz, $selected_sizes) ? 'checked' : '' ?>>
                                            <span class="size-label"><?= $sz ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3"><?= htmlspecialchars($edit_product['description'] ?? '') ?></textarea>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Categories (One per line)</label>
                                <textarea name="categories" rows="2"><?php 
                                    if ($edit_product) {
                                        $cats = json_decode((string)$edit_product['categories'], true);
                                        if (is_array($cats)) echo h(implode("\n", $cats));
                                    }
                                ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Materials Used (One per line)</label>
                                <textarea name="materials" rows="2"><?php 
                                    if ($edit_product) {
                                        $mats = json_decode((string)$edit_product['materials'], true);
                                        if (is_array($mats)) echo h(implode("\n", $mats));
                                    }
                                ?></textarea>
                            </div>
                        </div>

                        <div class="form-grid" style="align-items: center;">
                            <div class="form-group">
                                <label>Main Image (JPG, PNG, WEBP, GIF — max 5 MB)</label>
                                <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <div class="form-group">
                                <label>Gallery Images (Select Multiple)</label>
                                <input type="file" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
                                <input type="hidden" name="existing_gallery" value="<?= h($edit_product['images'] ?? '[]') ?>">
                                <?php $gal_list = $edit_product ? json_decode((string)$edit_product['images'], true) : []; if (is_array($gal_list) && count($gal_list) > 0): ?>
                                    <small><?= count($gal_list) ?> images currently in gallery</small>
                                <?php endif; ?>
                            </div>
                        </div>

                         <div class="form-group">
                            <label>Collection Settings</label>
                            <div class="toggle-group">
                                <label class="toggle-item">
                                    <div class="toggle-switch">
                                        <input type="checkbox" name="is_occasional" value="1" <?= ($edit_product['is_occasional'] ?? 0) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </div>
                                    <span class="toggle-text">Occasional Collection</span>
                                </label>
                                <label class="toggle-item">
                                    <div class="toggle-switch">
                                        <input type="checkbox" name="is_top_collection" value="1" <?= ($edit_product['is_top_collection'] ?? 0) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </div>
                                    <span class="toggle-text">Top Collection</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn-action"><?= $edit_product ? 'Update' : 'Add' ?> Product</button>
                    </form>
                </div>

                <div class="panel">
                    <div class="panel-header" style="flex-wrap: wrap; gap: 15px;">
                        <h2>Existing Products</h2>
                        <div class="search-box" style="position: relative; min-width: 250px;">
                            <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #999; font-size: 0.85rem;"></i>
                            <input type="text" id="productSearch" placeholder="Search products..." 
                                style="width: 100%; padding: 8px 12px 8px 35px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; outline: none;"
                                onkeyup="filterProducts()">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Details</th>
                                    <th>Status</th>
                                    <th>Views</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                <?php foreach ($products as $p): 
                                    $cats = json_decode($p['categories'], true) ?: [];
                                    $mats = json_decode($p['materials'], true) ?: [];
                                    $search_keywords = strtolower($p['title'] . ' ' . implode(' ', $cats) . ' ' . implode(' ', $mats));
                                ?>
                                    <tr class="product-row" data-search="<?= h($search_keywords) ?>">
                                        <td><img src="<?= h(ziya_safe_url($p['main_image'] ?? '')) ?>" alt=""></td>
                                        <td>
                                            <strong><?= h($p['title']) ?></strong><br>
                                            <span style="color: var(--text-muted); font-size: 0.8rem;">Custom Stitched</span>
                                        </td>
                                        <td>
                                            <?php if($p['is_occasional']): ?><span class="badge" style="background:#fff3e0; color:#ef6c00;">Occasional</span><?php endif; ?>
                                            <?php if($p['is_top_collection']): ?><span class="badge" style="background:#e3f2fd; color:#1976d2;">Top</span><?php endif; ?>
                                        </td>
                                        <td><strong><?= (int)$p['view_count'] ?></strong></td>
                                        <td class="actions-cell">
                                            <a href="?tab=products&edit_product=<?= (int)$p['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                            <form method="POST" class="inline-action-form" onsubmit="return confirm('Delete this product?')">
                                                <?= ziya_csrf_field() ?>
                                                <input type="hidden" name="delete_product" value="<?= (int)$p['id'] ?>">
                                                <button type="submit" class="btn-icon btn-delete" title="Delete"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($active_tab == 'slider'): ?>
                <!-- Hero Slider Management -->
                <div class="panel" style="margin-bottom: 30px;">
                    <div class="panel-header">
                        <h2><?= $edit_slide ? 'Edit Slide' : 'Add New Slide' ?></h2>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <?= ziya_csrf_field() ?>
                        <input type="hidden" name="handle_slide" value="1">
                        <?php if($edit_slide): ?><input type="hidden" name="slide_id" value="<?= (int)$edit_slide['id'] ?>"><?php endif; ?>
                        <input type="hidden" name="existing_image" value="<?= h(ziya_safe_url($edit_slide['image_path'] ?? '')) ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" name="title" value="<?= htmlspecialchars($edit_slide['title'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Display Priority (Lower = First)</label>
                                <input type="number" name="order_rank" value="<?= $edit_slide['order_rank'] ?? '0' ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" value="<?= htmlspecialchars($edit_slide['description'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Custom Text Block (Extra Messaging)</label>
                            <textarea name="custom_text" rows="2" style="width: 100%; border: 1px solid var(--border-color); border-radius: 10px; padding: 10px; font-family: inherit;"><?= htmlspecialchars($edit_slide['custom_text'] ?? '') ?></textarea>
                        </div>

                        <div class="form-grid" style="align-items: center; background: #fafafa; padding: 20px; border-radius: 12px; border: 1px solid #f0f0f0; margin-bottom: 25px;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label style="margin-bottom: 12px;">Slide Customizations (On/Off)</label>
                                <div style="display: flex; gap: 40px; flex-wrap: wrap;">
                                    <label class="toggle-label">
                                        <div class="switch">
                                            <input type="checkbox" name="show_text" value="1" <?= ($edit_slide['show_text'] ?? 1) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </div>
                                        <span>Show Text Overlay</span>
                                    </label>
                                    <label class="toggle-label">
                                        <div class="switch">
                                            <input type="checkbox" name="show_search" value="1" <?= ($edit_slide['show_search'] ?? 1) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </div>
                                        <span>Show Search Bar</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Image URL (Remote https://)</label>
                                <input type="text" name="image_url" placeholder="https://..." value="<?= (strpos($edit_slide['image_path'] ?? '', 'http') === 0) ? h(ziya_safe_url($edit_slide['image_path'])) : '' ?>">
                            </div>
                            <div class="form-group">
                                <label>Or Upload Image (JPG, PNG, WEBP, GIF — max 5 MB)</label>
                                <input type="file" name="slide_file" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                        </div>

                        <button type="submit" class="btn-action"><?= $edit_slide ? 'Update' : 'Add' ?> Slide</button>
                    </form>
                </div>

                <div class="panel">
                    <div class="panel-header"><h2>Curent Slides</h2></div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Preview</th>
                                    <th>Title</th>
                                    <th>Order</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($slides as $s): ?>
                                    <tr>
                                        <td><img src="<?= h(ziya_safe_url($s['image_path'] ?? '')) ?>" style="width: 120px; height: 60px;"></td>
                                        <td><?= h($s['title']) ?></td>
                                        <td><?= (int)$s['order_rank'] ?></td>
                                        <td class="actions-cell">
                                            <a href="?tab=slider&edit_slide=<?= (int)$s['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                            <form method="POST" class="inline-action-form" onsubmit="return confirm('Delete this slide?')">
                                                <?= ziya_csrf_field() ?>
                                                <input type="hidden" name="delete_slide" value="<?= (int)$s['id'] ?>">
                                                <button type="submit" class="btn-icon btn-delete" title="Delete"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($active_tab == 'enquiries'): ?>
                <!-- Enquiries Management -->
                <div class="panel">
                    <div class="panel-header"><h2>Customer Enquiries</h2></div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enquiries as $e): ?>
                                    <tr style="<?= $e['status'] == 'Pending' ? 'background: #fffdf0;' : '' ?>">
                                        <td><?= date('d M Y', strtotime($e['created_at'])) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($e['name']) ?></strong><br>
                                            <small><?= htmlspecialchars($e['email']) ?></small><br>
                                            <small><?= htmlspecialchars($e['phone']) ?></small>
                                        </td>
                                        <td>
                                            <em><?= htmlspecialchars($e['subject']) ?></em><br>
                                            <p style="font-size: 0.8rem; max-width: 300px;"><?= htmlspecialchars($e['message']) ?></p>
                                        </td>
                                        <td>
                                            <span class="badge" style="background: <?= $e['status'] == 'Pending' ? '#fff9db' : '#e3f2fd' ?>; color: <?= $e['status'] == 'Pending' ? '#f08c00' : '#1976d2' ?>;">
                                                <?= h($e['status']) ?>
                                            </span>
                                        </td>
                                        <td class="actions-cell">
                                            <?php if($e['status'] == 'Pending'): ?>
                                                <form method="POST" class="inline-action-form">
                                                    <?= ziya_csrf_field() ?>
                                                    <input type="hidden" name="mark_replied" value="<?= (int)$e['id'] ?>">
                                                    <button type="submit" class="btn-icon btn-edit" title="Mark Replied"><i class="fas fa-check"></i></button>
                                                </form>
                                            <?php endif; ?>
                                            <?php $safe_email = filter_var($e['email'] ?? '', FILTER_VALIDATE_EMAIL); ?>
                                            <?php if ($safe_email): ?>
                                                <a href="mailto:<?= h($safe_email) ?>" class="btn-icon btn-edit" style="background: #e9ecef; color: #495057;" title="Reply by Email"><i class="fas fa-reply"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($active_tab == 'reviews'): ?>
                <!-- Customer Reviews Moderation -->
                <div class="panel">
                    <div class="panel-header"><h2>Customer Reviews (Site &amp; Products)</h2></div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Customer</th>
                                    <th>Rating</th>
                                    <th>Review</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reviews_all as $rv): ?>
                                    <tr>
                                        <td><?= $rv['created_at'] ? h(date('d M Y', strtotime($rv['created_at']))) : '-' ?></td>
                                        <td>
                                            <?php if (!empty($rv['product_id'])): ?>
                                                <a href="product.php?id=<?= (int)$rv['product_id'] ?>#reviews" target="_blank" rel="noopener noreferrer" style="color: var(--accent); text-decoration: none;">
                                                    <?= h($rv['product_title'] ?: ('Product #' . (int)$rv['product_id'])) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge" style="background: #f3ece1; color: #7a5c38;">Site Review</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= h($rv['customer_name']) ?></strong></td>
                                        <td style="color: #f5b400; white-space: nowrap;"><?= ziya_render_stars((float)$rv['rating']) ?></td>
                                        <td><p style="font-size: 0.85rem; max-width: 320px; margin: 0;"><?= nl2br(h($rv['comment'])) ?></p></td>
                                        <td>
                                            <span class="badge" style="background: <?= $rv['status'] === 'Approved' ? '#e8f7ee' : '#f1f3f5' ?>; color: <?= $rv['status'] === 'Approved' ? '#1f6b3a' : '#6c757d' ?>;">
                                                <?= h($rv['status']) ?>
                                            </span>
                                        </td>
                                        <td class="actions-cell">
                                            <form method="POST" class="inline-action-form">
                                                <?= ziya_csrf_field() ?>
                                                <input type="hidden" name="toggle_review_status" value="<?= (int)$rv['id'] ?>">
                                                <button type="submit" class="btn-icon btn-edit" title="<?= $rv['status'] === 'Approved' ? 'Hide Review' : 'Approve Review' ?>">
                                                    <i class="fas <?= $rv['status'] === 'Approved' ? 'fa-eye-slash' : 'fa-check' ?>"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline-action-form" onsubmit="return confirm('Delete this review permanently?')">
                                                <?= ziya_csrf_field() ?>
                                                <input type="hidden" name="delete_review" value="<?= (int)$rv['id'] ?>">
                                                <button type="submit" class="btn-icon btn-delete" title="Delete Review"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($reviews_all)): ?>
                                    <tr><td colspan="7" style="text-align: center; color: #999; padding: 30px;">No customer reviews yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($active_tab == 'security'): ?>
                <!-- Security / Admin Credentials Management -->
                <div class="panel" style="max-width: 600px;">
                    <div class="panel-header"><h2>Account Security</h2></div>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 20px;">
                        Update your administrator username or password. Passwords are stored securely with strong one-way hashing (bcrypt/Argon2).
                    </p>
                    <form method="POST" autocomplete="off">
                        <?= ziya_csrf_field() ?>
                        <input type="hidden" name="change_password" value="1">
                        <div class="form-group">
                            <label>Current Password *</label>
                            <input type="password" name="current_password" required maxlength="1024" autocomplete="current-password">
                        </div>
                        <div class="form-group">
                            <label>New Username (optional, leave blank to keep <strong><?= h($_SESSION['admin_username'] ?? '') ?></strong>)</label>
                            <input type="text" name="new_username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label>New Password (optional, min 10 characters)</label>
                            <input type="password" name="new_password" minlength="10" maxlength="1024" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" minlength="10" maxlength="1024" autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn-action">Update Credentials</button>
                    </form>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <script>
        function toggleSidebar(show) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (show) {
                sidebar.classList.add('active');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        // Select All Sizes Toggle
        function selectAllSizes() {
            const checkboxes = document.querySelectorAll('.size-cb');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
        }

        // Product Search Filter
        function filterProducts() {
            const input = document.getElementById('productSearch');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('.product-row');

            rows.forEach(row => {
                const searchData = row.getAttribute('data-search') || '';
                if (searchData.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
