<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Reviews | ZIYA Designs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #000; --accent: #c49a6c; --bg-soft: #fbfbfb; }
        body { font-family: 'Inter', sans-serif; margin: 0; background: var(--bg-soft); color: #1a1a1a; }
        .header { background: #fff; padding: 20px; text-align: center; border-bottom: 1px solid #eee; position: sticky; top: 0; z-index: 100; }
        .header a { color: #000; text-decoration: none; font-weight: 600; text-transform: uppercase; letter-spacing: 2px; }
        .reviews-hero { padding: 80px 20px; text-align: center; }
        .reviews-hero h1 { font-family: 'Cormorant Garamond', serif; font-size: 3.5rem; margin-bottom: 15px; }
        .reviews-hero p { color: #666; font-size: 1.1rem; letter-spacing: 1px; text-transform: uppercase; }
        .masonry-grid { column-count: 3; column-gap: 30px; max-width: 1200px; margin: 0 auto; padding: 0 20px 80px; }
        .review-card { background: #fff; padding: 30px; margin-bottom: 30px; break-inside: avoid; border: 1px solid #eee; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .stars { color: var(--accent); margin-bottom: 15px; font-size: 0.9rem; }
        .review-text { font-family: 'Cormorant Garamond', serif; font-size: 1.25rem; font-style: italic; line-height: 1.6; margin-bottom: 20px; color: #333; }
        .customer-name { font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; }
        @media (max-width: 900px) { .masonry-grid { column-count: 2; } }
        @media (max-width: 600px) { .masonry-grid { column-count: 1; } .reviews-hero h1 { font-size: 2.5rem; } }
    </style>
</head>
<body>
    <div class="header"><a href="index.php">ZIYA Designs</a></div>
    <div class="reviews-hero">
        <p>Let customers speak for us</p>
        <h1>A Legacy of Elegance</h1>
    </div>
    <div class="masonry-grid">
        <div class="review-card">
            <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
            <div class="review-text">"The craftsmanship is unparalleled. I felt like royalty wearing my customized Anarkali. Truly a masterpiece!"</div>
            <div class="customer-name">- Aishwarya R.</div>
        </div>
        <div class="review-card">
            <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
            <div class="review-text">"Beautiful detailing and premium fabrics. ZIYA has become my go-to for all occasion wear."</div>
            <div class="customer-name">- Meera S.</div>
        </div>
        <div class="review-card">
            <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
            <div class="review-text">"The attention to detail is evident in every stitch. Worth every penny for such luxury."</div>
            <div class="customer-name">- Priya K.</div>
        </div>
        <div class="review-card">
            <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
            <div class="review-text">"Elegant, timeless, and perfectly fitted. The support team is also incredibly helpful!"</div>
            <div class="customer-name">- Nivedita V.</div>
        </div>
    </div>
</body>
</html>
