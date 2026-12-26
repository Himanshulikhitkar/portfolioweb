<?php
// 1. Database & Header Connection
include 'db.php'; 
include 'header.php'; 

// 2. Helper Function (Safe Fetch)
function getSet($conn, $key, $default = '') {
    if(!$conn) return $default;
    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result();
    // Return DB value if exists, otherwise return default placeholder
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : $default;
}

// 3. Fetch Background Videos
$cta_bg = getSet($conn, 'cta_bg_video'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= getSet($conn, 'about_hero_title') ?> - Portfolio</title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700;900&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- 1. GLOBAL THEME --- */
    :root {
        --color-bg: #050505;
        --color-primary: #8E2DE2; 
        --color-secondary: #4A00E0; 
        --color-card-bg: rgba(20, 20, 30, 0.6); 
        --color-text-main: #e0d4ff;
        --color-text-muted: #aaa;
        --font-heading: 'Cinzel', serif;
        --font-body: 'Montserrat', sans-serif;
    }

    body {
        background-color: var(--color-bg);
        font-family: var(--font-body);
        color: var(--color-text-main);
        margin: 0; padding: 0;
        overflow-x: hidden;
    }

    /* --- UTILITIES --- */
    .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; position: relative; z-index: 2; }
    .section-padding { padding: 80px 0; }
    
    .badge-pill {
        padding: 8px 25px; border-radius: 50px; 
        background: rgba(142, 45, 226, 0.15); border: 1px solid var(--color-primary);
        color: var(--color-primary); font-size: 12px; font-weight: 700; 
        text-transform: uppercase; margin-bottom: 20px; display: inline-block;
    }
    
    .section-title { 
        font-family: var(--font-heading); font-size: 42px; line-height: 1.1;
        text-transform: uppercase; color: #fff; margin-bottom: 20px; 
    }
    .text-gradient { background: linear-gradient(135deg, #fff, var(--color-primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

    p.section-desc { color: var(--color-text-muted); line-height: 1.6; margin-bottom: 30px; }

    /* Buttons */
    .btn-hero {
        padding: 12px 35px; border-radius: 50px; text-decoration: none;
        font-weight: 600; text-transform: uppercase; letter-spacing: 1px; font-size: 12px;
        transition: all 0.4s ease; display: inline-block;
        border: 2px solid var(--color-primary); color: #fff; background: transparent; cursor: pointer;
    }
    .btn-hero:hover {
        background: var(--color-primary); box-shadow: 0 0 20px var(--color-primary); transform: translateY(-3px);
    }
    .btn-outline { border-color: #555; color: #ccc; }
    .btn-outline:hover { border-color: var(--color-primary); color: #fff; background: transparent; }
    
    .btn-main { background: var(--color-primary); color: #fff; padding: 14px 35px; border-radius: 50px; text-decoration: none; font-weight: 600; box-shadow: 0 0 20px rgba(142, 45, 226, 0.5); transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; border: 1px solid transparent; }
    .btn-main:hover { transform: translateY(-3px); box-shadow: 0 0 40px rgba(142, 45, 226, 0.9); background: transparent; border-color: var(--color-primary); color: var(--color-primary); }

    /* --- 2. HERO SECTION --- */
    .hero { 
        position: relative; overflow: hidden; min-height: 90vh; display: flex; 
        flex-direction: row; align-items: center; justify-content: space-between; padding-top: 40px; 
    }
    #hero-particles { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; pointer-events: none; }

    .particle {
        position: absolute; bottom: -10px;
        background: radial-gradient(circle, var(--color-primary) 0%, rgba(142, 45, 226, 0) 70%);
        border-radius: 50%; opacity: 0; box-shadow: 0 0 10px 2px rgba(142, 45, 226, 0.4);
        animation: floatUp linear infinite;
    }
    @keyframes floatUp {
        0% { transform: translateY(0) translateX(0); opacity: 0; }
        10% { opacity: 0.8; }
        90% { opacity: 0.6; }
        100% { transform: translateY(-100vh) translateX(20px); opacity: 0; }
    }

    .hero-text { width: 50%; padding-right: 20px; }
    .hero-text h1 { 
        font-family: var(--font-heading); font-size: 80px; line-height: 1; margin-bottom: 20px; 
        background: linear-gradient(135deg, #fff, #e0d4ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
    }
    
    .hero-img-scene { width: 45%; height: 550px; perspective: 1000px; position: relative; display: flex; justify-content: center; }
    .hero-card { width: 100%; height: 100%; position: relative; transform-style: preserve-3d; transition: transform 1s cubic-bezier(0.4, 0.2, 0.2, 1); border-radius: 30px; box-shadow: 0 20px 50px rgba(142, 45, 226, 0.4); }
    .hero-card.is-flipped { transform: rotateY(180deg); }
    .card-face { position: absolute; width: 100%; height: 100%; backface-visibility: hidden; border-radius: 30px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.1); }
    .card-face img { width: 100%; height: 100%; object-fit: cover; object-position: top center; filter: contrast(1.1) brightness(1.05); }
    .card-front { transform: rotateY(0deg); z-index: 2; }
    .card-back { transform: rotateY(180deg); }

    .social-sidebar { position: fixed; right: 30px; top: 50%; transform: translateY(-50%); display: flex; flex-direction: column; gap: 15px; z-index: 10; }
    .social-icon { width: 40px; height: 40px; border: 1px solid rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; transition: 0.3s; }
    .social-icon:hover { background: var(--color-primary); border-color: var(--color-primary); box-shadow: 0 0 10px var(--color-primary); }

    /* --- 3. DANCE STYLES --- */
    .focus-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 40px; }
    .focus-card { background: var(--color-card-bg); border: 1px solid rgba(255,255,255,0.05); border-radius: 20px; padding: 50px 20px; text-align: center; transition: all 0.5s ease; display: flex; flex-direction: column; align-items: center; overflow: hidden; position: relative; cursor: pointer; }
    .focus-card:hover, .focus-card.active { transform: translateY(-10px); border-color: var(--color-primary); background: linear-gradient(145deg, rgba(74,0,224,0.3), rgba(142,45,226,0.2)); }
    .card-icon { width: 70px; height: 70px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 20px; color: #fff; transition: 0.3s; position: relative; z-index: 1; }
    .focus-card.active .card-icon, .focus-card:hover .card-icon { background: #fff; color: var(--color-primary); transform: rotate(15deg); }
    .focus-card h3 { color: #fff; font-family: var(--font-heading); margin-bottom: 10px; position: relative; z-index: 1; }
    .focus-card p { font-size: 12px; color: #aaa; margin-bottom: 20px; line-height: 1.6; position: relative; z-index: 1; }
    .learn-link { font-size: 11px; color: #fff; text-decoration: none; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 5px; transition: color 0.3s; position: relative; z-index: 2; }
    .learn-link:hover { color: var(--color-primary); }

    /* --- 4. ABOUT & SKILLS --- */
    .about-wrapper { display: flex; gap: 60px; align-items: center; }
    .about-img { flex: 1; border-radius: 20px; overflow: hidden; height: 500px; position: relative; border: 1px solid rgba(255,255,255,0.1); transition: all 0.5s ease; }
    .about-img img { width: 100%; height: 100%; object-fit: cover; filter: brightness(0.85) contrast(1.1); transition: transform 0.8s cubic-bezier(0.25, 1, 0.5, 1), filter 0.5s ease; }
    .about-img:hover { box-shadow: 0 20px 50px rgba(142, 45, 226, 0.5); border-color: #8E2DE2; transform: translateY(-5px); }
    .about-img:hover img { transform: scale(1.1) rotate(2deg); filter: brightness(1.1) contrast(1); }
    .about-content { flex: 1; }
    .prog-group { margin-bottom: 25px; }
    .prog-head { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; font-weight: 600; color: #fff; }
    .prog-bg { background: rgba(255,255,255,0.1); height: 10px; border-radius: 10px; }
    .prog-fill { background: var(--color-primary); height: 100%; border-radius: 10px; transition: width 1.5s ease-out; width: 0; }
    .prog-fill[data-progress].animate { width: var(--progress-width); }
    .benefit-box { background: rgba(142, 45, 226, 0.1); border-left: 5px solid var(--color-primary); padding: 30px; border-radius: 10px; margin-top: 40px; }
    .benefit-box h4 { font-family: var(--font-heading); color: #fff; margin-bottom: 20px; font-size: 24px; }
    .check-list { list-style: none; padding: 0; display: grid; grid-template-columns: 1fr; gap: 15px; }
    .check-list li { font-size: 15px; display: flex; align-items: center; gap: 10px; color: #ddd; font-weight: 600; }
    .check-list li i { color: var(--color-primary); }

    /* --- 5. PORTFOLIO --- */
    .portfolio-wrapper { display: flex; gap: 40px; }
    .portfolio-left { flex: 1.3; } 
    .portfolio-right { flex: 0.7; display: flex; flex-direction: column; } 
    .portfolio-main-img { width: 100%; height: 350px; border-radius: 20px; position: relative; perspective: 1000px; }
    .portfolio-main-img img { width: 100%; height: 100%; object-fit: cover; border-radius: 20px; transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1); box-shadow: 0 0 0 rgba(142, 45, 226, 0); }
    .portfolio-main-img:hover img { transform: rotateX(10deg) rotateY(-10deg) scale(1.05) translateY(-10px); box-shadow: 20px 20px 60px rgba(142, 45, 226, 0.4); z-index: 2; }
    .competency-box { margin-top: 20px; }
    .competency-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
    .competency-item { display: flex; align-items: center; gap: 10px; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; color: #ddd; }
    .small-img-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 20px; }
    .small-img-grid img { width: 100%; height: 100px; object-fit: cover; border-radius: 10px; transition: filter 0.3s, transform 0.3s; filter: grayscale(100%); }
    .small-img-grid img:hover { filter: grayscale(0%); transform: translateY(-5px); box-shadow: 0 5px 15px rgba(142, 45, 226, 0.5); }
    .contact-box { background: rgba(20, 20, 30, 0.6); border: 1px solid rgba(142, 45, 226, 0.3); padding: 40px; border-radius: 20px; text-align: center; margin-top: auto; }
    .contact-box h3 { font-family: var(--font-heading); font-size: 24px; color: #fff; margin-bottom: 15px; }

    /* --- 6. MOSAIC SECTION (Versatility in Motion) --- */
    .mosaic-section { background: #080808; padding: 20px 0; }
    .grid-wrapper {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        grid-auto-rows: 320px; /* Fixed height for rows */
        gap: 20px;
        max-width: 1300px;
        margin: 0 auto;
        padding: 0 20px;
        grid-auto-flow: dense;
    }

    .m-card {
        position: relative;
        border-radius: 20px;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.1);
        cursor: pointer;
        transition: 0.4s ease;
        height: 100%; 
    }

    /* Asymmetrical Sizes */
    .m-card.large { grid-column: span 2; grid-row: span 2; }
    .m-card.wide { grid-column: span 2; }
    .m-card.tall { grid-row: span 1; }

    .m-card img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s ease; filter: grayscale(30%) brightness(0.7); }
    .m-card::before { content:''; position: absolute; inset: 0; background: linear-gradient(to top, #000 10%, transparent 80%); z-index: 1; opacity: 0.9; }
    
    .m-content { position: absolute; bottom: 0; left: 0; padding: 30px; z-index: 2; width: 100%; box-sizing: border-box; transform: translateY(20px); transition: 0.4s; }
    .m-cat { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: var(--color-primary); background: rgba(0,0,0,0.7); padding: 5px 12px; border-radius: 20px; display: inline-block; margin-bottom: 10px; opacity: 0; transform: translateY(10px); transition: 0.4s; border: 1px solid var(--color-primary); }
    .m-title { font-family: var(--font-heading); font-size: 2rem; font-weight: 700; margin: 0; color: #fff; line-height: 1; }
    .m-desc { font-size: 0.9rem; color: #ccc; margin-top: 10px; max-height: 0; overflow: hidden; transition: 0.4s; opacity: 0; }
    
    .play-icon-float {
        position: absolute; top: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%;
        background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);
        display: flex; align-items: center; justify-content: center; z-index: 3;
        color: #fff; border: 1px solid rgba(255,255,255,0.2);
        transition: 0.4s; opacity: 0; transform: scale(0.5) rotate(-45deg);
    }

    .m-card:hover { transform: translateY(-7px); border-color: var(--color-primary); box-shadow: 0 10px 40px rgba(142, 45, 226, 0.2); }
    .m-card:hover img { transform: scale(1.1); filter: grayscale(0%) brightness(1); }
    .m-card:hover .m-content { transform: translateY(0); }
    .m-card:hover .m-cat { opacity: 1; transform: translateY(0); }
    .m-card:hover .m-desc { max-height: 100px; opacity: 1; margin-top: 8px; }
    .m-card:hover .play-icon-float { opacity: 1; transform: scale(1) rotate(0deg); background: var(--color-primary); border-color: var(--color-primary); }

    /* --- 7. TESTIMONIALS --- */
    .testi-grid { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto; gap: 30px; }
    .testi-header { grid-column: 1 / 2; grid-row: 1 / 2; padding-right: 20px; display: flex; flex-direction: column; justify-content: center; }
    .review-card { background: var(--color-card-bg); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; display: flex; gap: 20px; align-items: center; transition: all 0.4s ease; }
    .review-card:hover { border-color: var(--color-primary); box-shadow: 0 10px 30px rgba(142, 45, 226, 0.4); transform: translateY(-5px); }
    .reviewer-img { width: 90px; height: 90px; border-radius: 15px; object-fit: cover; flex-shrink: 0; }
    .review-content h4 { font-family: var(--font-heading); margin-bottom: 5px; font-size: 18px; color: #fff; }
    .review-text { font-size: 13px; color: #aaa; line-height: 1.6; margin-bottom: 10px; }
    .role { font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--color-primary); }

    /* --- 8. CTA SECTION (VIDEO) --- */
    .cta-section { 
        position: relative; 
        padding: 120px 0; 
        text-align: center; 
        border-top: 1px solid #222; 
        overflow: hidden; 
        background: #000; 
    }
    .video-bg-wrapper { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; }
    .bg-video-element { width: 100%; height: 100%; object-fit: cover; margin-top: 1px; }
    .video-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 1; }

    /* --- 9. LIGHTBOX --- */
    .lightbox { display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); backdrop-filter: blur(10px); justify-content: center; align-items: center; animation: fadeIn 0.3s ease; }
    .lightbox-content { position: relative; max-width: 90%; max-height: 90vh; display: flex; justify-content: center; align-items: center; }
    .lightbox-content img, .lightbox-content video { max-width: 100%; max-height: 85vh; border-radius: 10px; border: 1px solid var(--color-primary); box-shadow: 0 0 50px rgba(142,45,226,0.3); }
    .close-lb { position: absolute; top: 20px; right: 30px; font-size: 3rem; color: #fff; cursor: pointer; transition: 0.3s; z-index: 10001; }
    .close-lb:hover { color: var(--color-primary); transform: rotate(90deg); }

    /* --- RESPONSIVE MEDIA QUERIES --- */
    @media (max-width: 992px) {
        .hero { flex-direction: column; padding-top: 100px; text-align: center; justify-content: center; }
        .hero-text { width: 100%; padding-right: 0; margin-bottom: 40px; }
        .hero-img-scene { width: 90%; height: 450px; margin: 0 auto; }
        .hero-text div { justify-content: center; }
        .social-sidebar { position: relative; top: auto; right: auto; left: auto; transform: none; flex-direction: row; justify-content: center; gap: 20px; width: 100%; margin-top: 30px; margin-bottom: 20px; z-index: 1; }
        .about-wrapper, .portfolio-wrapper { flex-direction: column; }
        .about-img, .portfolio-left, .portfolio-right { width: 100%; }
        .focus-grid { grid-template-columns: repeat(2, 1fr); }
        .testi-grid { grid-template-columns: 1fr; }
        .testi-header { grid-column: 1 / -1; margin-bottom: 30px; text-align: center; padding-right: 0; }
        .review-card { flex-direction: column; text-align: center; }
        
        .grid-wrapper { grid-template-columns: 1fr 1fr; grid-auto-rows: 350px; }
        .m-card.large, .m-card.wide { grid-column: span 2; }
    }

    @media (max-width: 768px) {
        .section-padding { padding: 60px 0; }
        .section-title { font-size: 32px; }
        .hero-text h1 { font-size: 50px; }
        .focus-grid { grid-template-columns: 1fr; }
        .competency-grid { grid-template-columns: 1fr; }
        .small-img-grid { grid-template-columns: 1fr 1fr; }
        
        .grid-wrapper { display: flex; flex-direction: column; gap: 20px; }
        .m-card { height: 300px !important; }
        .m-content { transform: translateY(0); }
        .m-cat { opacity: 1; transform: translateY(0); }
        .m-desc { opacity: 1; max-height: 100px; margin-top: 8px; }
    }
</style>
</head>
<body>

<div id="particle-container"></div>

<section class="hero" id="home">
    <div id="hero-particles"></div> 
    
    <div class="container" style="display: flex; flex-direction: inherit; width: 100%; align-items: center; justify-content: space-between;">
        
        <div class="hero-text">
            <span class="badge-pill"><?= getSet($conn, 'about_hero_badge') ?></span>
            <h1><?= getSet($conn, 'about_hero_title') ?></h1>
            <p class="section-desc" style="margin: 0 0 30px 0;"><?= getSet($conn, 'about_hero_desc') ?></p>
            <div style="display: flex; gap: 20px;">
                <a href="#portfolio" class="btn-hero">Watch Showreel</a>
                <a href="contact.php" class="btn-hero btn-outline">Brand Inquiries</a>
            </div>
        </div>
        
        <div class="hero-img-scene">
            <div class="hero-card" id="flip-card">
                <div class="card-face card-front">
                    <img id="img-front" src="<?= getSet($conn, 'about_hero_img_front') ?>" alt="Manya Front">
                </div>
                <div class="card-face card-back">
                    <img id="img-back" src="<?= getSet($conn, 'about_hero_img_back') ?>" alt="Manya Back">
                </div>
            </div>
        </div>

    </div>

   <div class="social-sidebar">
    <a href="<?= $g_insta ?>" target="_blank" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
    <a href="<?= $g_fb ?>" target="_blank" class="social-icon"><i class="fa-brands fa-facebook-f"></i></a>
    <a href="<?= $g_yt ?>" target="_blank" class="social-icon"><i class="fa-brands fa-youtube"></i></a>
    <a href="<?= $g_link ?>" target="_blank" class="social-icon"><i class="fa-brands fa-linkedin-in"></i></a>
</div>
</section>

<section class="section-padding" id="styles" style="text-align: center;">
    <div class="container">
        <span class="badge-pill"><?= getSet($conn, 'about_focus_badge') ?></span>
        <h2 class="section-title"><?= getSet($conn, 'about_focus_title') ?></h2>
        <p class="section-desc" style="margin: 0 auto;"><?= getSet($conn, 'about_focus_desc') ?></p>
        
        <div class="focus-grid">
            <?php 
            $res = $conn->query("SELECT * FROM focus_cards");
            if($res && $res->num_rows > 0){
                while($row = $res->fetch_assoc()) {
            ?>
            <div class="focus-card">
                <div class="card-icon"><i class="<?= $row['icon'] ?>"></i></div>
                <h3><?= $row['title'] ?></h3>
                <p><?= $row['description'] ?></p>
                <?php if($row['link']): ?>
                    <a href="<?= $row['link'] ?>" class="learn-link">View Projects <i class="fa-solid fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>
            <?php 
                }
            } 
            ?>
        </div>
    </div>
</section>

<section class="section-padding" id="about">
    <div class="container">
        <div class="about-wrapper">
            <div class="about-img">
                <img src="<?= getSet($conn, 'about_bio_img') ?>" alt="Manya Profile">
            </div>
            <div class="about-content">
                <span class="badge-pill"><?= getSet($conn, 'about_bio_badge') ?></span>
                <h2 class="section-title"><?= getSet($conn, 'about_bio_title') ?></h2>
                
                <p class="section-desc" style="max-width: 100%;">
                    <?= getSet($conn, 'about_bio_desc1') ?>
                </p>
                <p class="section-desc" style="max-width: 100%;">
                    <?= getSet($conn, 'about_bio_desc2') ?>
                </p>

                <h4 style="color:#fff; margin-bottom:20px; font-family:var(--font-heading);">Professional Strengths</h4>
                
                <?php 
                $skills = $conn->query("SELECT * FROM about_skills");
                if($skills){
                    while($skill = $skills->fetch_assoc()){ 
                ?>
                <div class="prog-group">
                    <div class="prog-head"><span><?= $skill['skill_name'] ?></span><span><?= $skill['percentage'] ?>%</span></div>
                    <div class="prog-bg"><div class="prog-fill" data-progress="<?= $skill['percentage'] ?>" style="--progress-width:<?= $skill['percentage'] ?>%;"></div></div>
                </div>
                <?php } } ?>

                <div class="benefit-box">
                    <h4>Open For</h4>
                    <ul class="check-list">
                        <?php 
                        $open = $conn->query("SELECT * FROM open_for");
                        if($open){
                            while($item = $open->fetch_assoc()){ 
                                echo "<li><i class='fa-solid fa-square-check'></i> {$item['text']}</li>";
                            } 
                        }
                        ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding" id="portfolio">
    <div class="container">
        <span class="badge-pill"><?= getSet($conn, 'about_port_badge') ?></span>
        <h2 class="section-title" style="margin-bottom: 40px;"><?= getSet($conn, 'about_port_title') ?></h2>
        
        <div class="portfolio-wrapper">
            <div class="portfolio-left">
                <div class="portfolio-main-img">
                    <img src="<?= getSet($conn, 'about_port_main_img') ?>" alt="Main Portfolio">
                </div>
                
                <div class="competency-box">
                    <span class="badge-pill">Milestones</span>
                    <div class="competency-grid">
                        <?php 
                        $miles = $conn->query("SELECT * FROM milestones");
                        if($miles){
                            while($m = $miles->fetch_assoc()){ 
                        ?>
                            <div class="competency-item"><i class="<?= $m['icon'] ?>" style="color:var(--color-primary);"></i> <?= $m['text'] ?></div>
                        <?php } } ?>
                    </div>
                </div>
            </div>

            <div class="portfolio-right">
                <div class="small-img-grid">
                    <img src="<?= getSet($conn, 'about_port_grid1') ?>" alt="Showcase 1">
                    <img src="<?= getSet($conn, 'about_port_grid2') ?>" alt="Showcase 2">
                    <img src="<?= getSet($conn, 'about_port_grid3') ?>" alt="Showcase 3">
                </div>
                
                <p style="color:#aaa; font-size:13px; line-height:1.7; margin-bottom:30px;">
                    <?= getSet($conn, 'about_port_desc') ?>
                </p>

                <div class="contact-box" id="contact">
                    <h3>Let's Create<br>Magic</h3>
                    <p style="color:#aaa; font-size:13px; margin-bottom:20px;">Open for Brand Deals & Artistic Projects.</p>
                    <a href="contact.php" class="btn-hero" style="background:var(--color-primary);">Contact Me</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mosaic-section">
    <div class="container" style="text-align: center; margin-bottom: 50px;">
        <span class="badge-pill">Repertoire</span>
        <h2 class="section-title"><?= getSet($conn, 'repertoire_title', 'Versatility in Motion'); ?></h2>
        <p class="section-desc"><?= getSet($conn, 'repertoire_desc', 'My art transcends boundaries. A visual collection of mastered styles.'); ?></p>
    </div>

    <div class="grid-wrapper">
        <?php
        $mosRes = $conn->query("SELECT * FROM mosaic");
        if ($mosRes) {
            while($row = $mosRes->fetch_assoc()){
        ?>
        <div class="m-card <?= $row['layout_class'] ?>" onclick="openLightbox('img', '<?= $row['image_path'] ?>')">
            <div class="play-icon-float"><i class="fa-solid fa-play"></i></div>
            <img src="<?= $row['image_path'] ?>" alt="<?= $row['title'] ?>">
            <div class="m-content">
                <span class="m-cat"><?= $row['category'] ?></span>
                <h3 class="m-title"><?= $row['title'] ?></h3>
                <p class="m-desc"><?= $row['description'] ?></p>
            </div>
        </div>
        <?php 
            }
        }
        ?>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="testi-grid">
            <div class="testi-header">
                <span class="badge-pill">Feedback</span>
                <h2 class="section-title">Community <span class="text-gradient">Love</span></h2>
                <p class="section-desc">My audience and fellow artists are my biggest motivation.</p>
            </div>
            
            <?php
            $testRes = $conn->query("SELECT * FROM testimonials LIMIT 3");
            if ($testRes) {
                while($row = $testRes->fetch_assoc()){
            ?>
            <div class="review-card">
                <img src="<?= $row['image_path'] ?>" class="reviewer-img" alt="Reviewer">
                <div class="review-content">
                    <div class="review-stars" style="color:#f1c40f;"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
                    <h4><?= $row['name'] ?></h4>
                    <p class="review-text">"<?= $row['review'] ?>"</p>
                    <span class="role"><?= $row['role'] ?></span>
                </div>
            </div>
            <?php 
                }
            }
            ?>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="video-bg-wrapper">
        <?php if($cta_bg): ?>
        <video autoplay muted loop playsinline class="bg-video-element">
            <source src="<?= $cta_bg ?>" type="video/mp4">
        </video>
        <?php else: ?>
            <div style="width:100%; height:100%; background:#333;"></div>
        <?php endif; ?>
    </div>
    <div class="video-overlay"></div>
    <div class="container" style="position: relative; z-index: 2;">
        <span class="badge-pill" style="border-color:#fff; color:#fff; background:rgba(255,255,255,0.1);">Connect</span>
        <h2 class="section-title" style="margin-top:15px; font-size: 2.5rem;"><?= getSet($conn, 'cta_title', 'Lets Collaborate'); ?></h2>
        <p style="color:#ddd; max-width:600px; margin:0 auto 40px auto;"><?= getSet($conn, 'cta_desc', 'Open for Brand Collabs, Group Projects, and Artistic Shoots.'); ?></p>
        <a href="contact.php" class="btn-main" style="background:#fff; color:#000; width: fit-content; margin: 0 auto; display: inline-flex;"><?= getSet($conn, 'cta_btn_text', 'Get in Touch'); ?></a>
    </div>
</section>

<div id="lightbox" class="lightbox" onclick="closeLightbox()">
    <span class="close-lb">&times;</span>
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <img id="lb-img" src="" style="display:none;">
        <video id="lb-vid" controls style="display:none;"></video>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // --- 1. Particle Animation ---
        const c = document.getElementById('particle-container');
        if(c) {
            for (let i = 0; i < 60; i++) {
                let p = document.createElement('div');
                p.className = 'particle';
                let size = Math.random() * 5 + 2;
                p.style.width = size + 'px'; p.style.height = size + 'px';
                p.style.left = Math.random() * 100 + 'vw';
                p.style.animationDuration = (Math.random() * 15 + 15) + 's';
                p.style.animationDelay = '-' + (Math.random() * 20) + 's';
                p.style.opacity = Math.random() * 0.5 + 0.3;
                c.appendChild(p);
            }
        }

        // --- 2. Skill Bar Animation on Scroll ---
        const skillSection = document.getElementById('about');
        const skillBars = document.querySelectorAll('.prog-fill[data-progress]');
        let animated = false;

        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !animated) {
                    skillBars.forEach(bar => {
                        const progress = bar.getAttribute('data-progress');
                        bar.style.setProperty('--progress-width', progress + '%');
                        bar.classList.add('animate');
                    });
                    animated = true; 
                }
            });
        }, { threshold: 0.5 });

        if(skillSection) observer.observe(skillSection);

        // --- 3. Smooth Scroll ---
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if(target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // --- 4. DYNAMIC 3D Flip Slideshow Logic ---
        // Fetch images from PHP/Database
        const dynamicImages = [
            "<?= getSet($conn, 'about_hero_img_front') ?>",
            "<?= getSet($conn, 'about_hero_img_back') ?>"
        ];

        let currentIndex = 0;
        const card = document.getElementById('flip-card');
        const imgFront = document.getElementById('img-front');
        const imgBack = document.getElementById('img-back');

        if (card && imgFront && imgBack && dynamicImages[0] !== "") {
            setInterval(() => {
                let nextIndex = (currentIndex + 1) % dynamicImages.length;

                // Flip logic: Swap sources based on flip state
                if (!card.classList.contains('is-flipped')) {
                    imgBack.src = dynamicImages[nextIndex];
                    card.classList.add('is-flipped');
                } else {
                    imgFront.src = dynamicImages[nextIndex];
                    card.classList.remove('is-flipped');
                }
                currentIndex = nextIndex;
            }, 3000); 
        }
    });

    // --- 5. Lightbox Logic ---
    const lightbox = document.getElementById('lightbox');
    const lbImg = document.getElementById('lb-img');
    const lbVid = document.getElementById('lb-vid');

    function openLightbox(type, src) {
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden'; 
        
        if(type === 'img') {
            lbImg.src = src;
            lbImg.style.display = 'block';
            lbVid.style.display = 'none';
            lbVid.pause();
        } else {
            lbVid.src = src;
            lbVid.style.display = 'block';
            lbImg.style.display = 'none';
            lbVid.play();
        }
    }

    function closeLightbox() {
        lightbox.style.display = 'none';
        document.body.style.overflow = 'auto';
        if (lbVid) {
            lbVid.pause();
            lbVid.src = "";
        }
    }
</script>

</body>
</html>