<?php 
// 1. Include Header & Database Connection
include 'db.php'; 
include 'header.php';

// 2. Helper Function
function getSettingVal($conn, $key, $default = "") {
    if(!$conn) return $default;
    $sql = "SELECT setting_value FROM site_settings WHERE setting_key='$key'";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['setting_value'];
    }
    return $default;
}

$cta_bg = getSettingVal($conn, 'cta_bg_video', '');       
$vid_bg = getSettingVal($conn, 'video_sec_bg_video', ''); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSettingVal($conn, 'hero_subtitle', 'Manya Rajoriya'); ?> | Artist & Performer</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;700&family=Montserrat:wght@400;600;700;800&family=Playfair+Display:ital,wght@1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* --- GLOBAL THEME --- */
        :root {
            --bg-black: #050505;
            --card-bg: #121212;
            --text-white: #ffffff;
            --theme-purple: #8E2DE2; 
            --glass-border: rgba(142, 45, 226, 0.3);
            --color-primary: var(--theme-purple);
            --color-card-bg: var(--card-bg);
            --font-heading: 'Montserrat', sans-serif;
        }

        body {
            background-color: var(--bg-black) !important;
            font-family: 'Outfit', sans-serif;
            color: var(--text-white);
            margin: 0; padding: 0;
            overflow-x: hidden;
        }

        /* --- HERO SECTION --- */
        .dancer-hero {
            display: flex; justify-content: center; align-items: center;
            min-height: 95vh; padding: 0 5%; position: relative;
            background: radial-gradient(circle at 50% 30%, rgba(74, 0, 224, 0.2) 0%, rgba(5,5,5,1) 70%);
            overflow: hidden;
        }
        #hero-particles { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; pointer-events: none; }
        .h-particle { position: absolute; background: var(--theme-purple); border-radius: 50%; opacity: 0.3; animation: floatUp 10s infinite linear; }
        .hero-grid { display: grid; grid-template-columns: 1fr 1.2fr 0.5fr; align-items: center; width: 100%; max-width: 1300px; position: relative; z-index: 2; }
        .hero-left { padding-right: 20px; animation: slideInLeft 1s ease; }
        .hero-title { font-family: 'Montserrat', sans-serif; font-size: 5rem; font-weight: 800; line-height: 1; margin-bottom: 10px; text-shadow: 0 0 25px rgba(142, 45, 226, 0.6); }
        .hero-subtitle { display: inline-block; border-top: 3px solid var(--theme-purple); padding-top: 10px; margin-top: 10px; color: #d8b4fe; font-size: 1.2rem; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; }
        .hero-desc { color: #ccc; margin: 25px 0 35px; max-width: 450px; line-height: 1.7; font-size: 1rem; }
        .btn-group { display: flex; gap: 20px; margin-bottom: 40px; }
        .btn-main { background: var(--theme-purple); color: #fff; padding: 14px 35px; border-radius: 50px; text-decoration: none; font-weight: 600; box-shadow: 0 0 20px rgba(142, 45, 226, 0.5); transition: 0.3s; display: flex; align-items: center; gap: 8px; border: 1px solid transparent; }
        .btn-main:hover { transform: translateY(-3px); box-shadow: 0 0 40px rgba(142, 45, 226, 0.9); background: transparent; border-color: var(--theme-purple); color: var(--theme-purple); }
        .btn-outline { background: transparent; color: #fff; padding: 14px 35px; border-radius: 50px; text-decoration: none; font-weight: 600; border: 1px solid rgba(255,255,255,0.3); display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-outline:hover { background: rgba(255,255,255,0.1); border-color: #fff; }
        .hero-center { position: relative; display: flex; justify-content: center; align-items: flex-end; height: 100%; animation: fadeIn 1.5s ease; }
        .person-img { height: 600px; width: auto; max-width: 100%; object-fit: contain; filter: drop-shadow(0 0 30px rgba(142, 45, 226, 0.4)); mask-image: linear-gradient(to bottom, black 85%, transparent 100%); transition: transform 0.5s; margin-top: 50px; }
        .person-img:hover { transform: scale(1.03); }
        .purple-glow { position: absolute; width: 500px; height: 500px; background: var(--theme-purple); filter: blur(140px); opacity: 0.5; z-index: -1; top: 20%; left: 50%; transform: translateX(-50%); }
        .hero-right { display: flex; flex-direction: column; justify-content: center; align-items: flex-end; text-align: right; gap: 40px; animation: slideInRight 1s ease; margin-top: 50px; }
        .stat-box h2 { font-size: 3.5rem; margin: 0; font-weight: 700; color: transparent; -webkit-text-stroke: 1px #fff; position: relative; }
        .stat-box h2::after { content: attr(data-text); position: absolute; left: 0; top: 0; width: 100%; height: 100%; color: var(--theme-purple); opacity: 0.8; clip-path: inset(0 0 50% 0); }
        .stat-box p { color: var(--text-grey); font-size: 0.9rem; margin: 5px 0 0; text-transform: uppercase; letter-spacing: 1px; }
        .social-col { display: flex; flex-direction: column; gap: 15px; margin-top: 30px; align-items: flex-end; }
        .social-col a { color: #fff; width: 45px; height: 45px; border: 1px solid rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: 0.3s; font-size: 1.1rem; }
        .social-col a:hover { background: var(--theme-purple); border-color: var(--theme-purple); box-shadow: 0 0 15px var(--theme-purple); transform: scale(1.1); }

        /* --- MOSAIC SECTION --- */
        .mosaic-section { background: #080808; padding: 60px 0; }
        .grid-wrapper { display: grid; grid-template-columns: repeat(4, 1fr); grid-auto-rows: 320px; gap: 20px; max-width: 1300px; margin: 0 auto; padding: 0 20px; grid-auto-flow: dense; }
        .m-card { position: relative; border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); cursor: pointer; transition: 0.4s ease; height: 100%; }
        .m-card.large { grid-column: span 2; grid-row: span 2; }
        .m-card.wide { grid-column: span 2; }
        .m-card.tall { grid-row: span 1; }
        .m-card img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s ease; filter: grayscale(30%) brightness(0.7); }
        .m-card::before { content:''; position: absolute; inset: 0; background: linear-gradient(to top, #000 10%, transparent 80%); z-index: 1; opacity: 0.9; }
        .m-content { position: absolute; bottom: 0; left: 0; padding: 30px; z-index: 2; width: 100%; box-sizing: border-box; transform: translateY(20px); transition: 0.4s; }
        .m-cat { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: var(--theme-purple); background: rgba(0,0,0,0.7); padding: 5px 12px; border-radius: 20px; display: inline-block; margin-bottom: 10px; opacity: 0; transform: translateY(10px); transition: 0.4s; border: 1px solid var(--theme-purple); }
        .m-title { font-family: 'Montserrat', sans-serif; font-size: 2rem; font-weight: 700; margin: 0; color: #fff; line-height: 1; }
        .m-desc { font-size: 0.9rem; color: #ccc; margin-top: 10px; max-height: 0; overflow: hidden; transition: 0.4s; opacity: 0; }
        .play-icon-float { position: absolute; top: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%; background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); display: flex; align-items: center; justify-content: center; z-index: 3; color: #fff; border: 1px solid rgba(255,255,255,0.2); transition: 0.4s; opacity: 0; transform: scale(0.5) rotate(-45deg); }
        .m-card:hover { transform: translateY(-7px); border-color: var(--theme-purple); box-shadow: 0 10px 40px rgba(142, 45, 226, 0.2); }
        .m-card:hover img { transform: scale(1.1); filter: grayscale(0%) brightness(1); }
        .m-card:hover .m-content { transform: translateY(0); }
        .m-card:hover .m-cat { opacity: 1; transform: translateY(0); }
        .m-card:hover .m-desc { max-height: 100px; opacity: 1; margin-top: 8px; }
        .m-card:hover .play-icon-float { opacity: 1; transform: scale(1) rotate(0deg); background: var(--theme-purple); border-color: var(--theme-purple); }

        /* --- ABOUT SECTION --- */
        .bio-section { padding: 50px 40px; position: relative; background: #080808; }
        .container { max-width: 1300px; margin: 0 auto; padding: 0 20px; }
        .bio-wrapper { display: flex; gap: 80px; align-items: center; }
        .bio-img-box { flex: 1; position: relative; height: 600px; border-radius: 20px; overflow: hidden; border: 1px solid var(--glass-border); }
        .bio-img-box img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; filter: grayscale(20%); }
        .bio-img-box:hover img { filter: grayscale(0%); transform: scale(1.05); }
        .bio-content { flex: 1.1; }
        .bio-badge { color: var(--theme-purple); border: 1px solid var(--theme-purple); padding: 5px 15px; border-radius: 20px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; background: rgba(142, 45, 226, 0.05); }
        .bio-heading { font-size: 3.5rem; font-weight: 700; margin: 25px 0; font-family: 'Playfair Display', serif; line-height: 1.2; }
        .skill-bar-box { margin-top: 40px; }
        .skill-item { margin-bottom: 25px; }
        .skill-info { display: flex; justify-content: space-between; margin-bottom: 8px; font-weight: 600; font-size: 1rem; color: #fff; }
        .skill-track { width: 100%; height: 8px; background: rgba(255,255,255,0.1); border-radius: 10px; overflow: hidden; }
        .skill-progress { height: 100%; background: var(--theme-purple); width: 0; transition: width 1.5s ease; box-shadow: 0 0 15px var(--theme-purple); }
        .benefit-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px; }
        .benefit-item { display: flex; align-items: center; gap: 10px; font-size: 0.95rem; color: #ccc; }
        .benefit-item i { color: var(--theme-purple); font-size: 1.2rem; }

        /* --- JOURNEY SECTION --- */
        .h-journey-section { padding: 20px 0; position: relative; background: linear-gradient(to bottom, #050505, #0a0015, #050505); overflow: hidden; }
        .h-header { text-align: center; margin-bottom: 60px; padding: 0 20px; }
        .h-title { font-family: 'Playfair Display', serif; font-size: 3.5rem; font-style: italic; color: #fff; margin-bottom: 10px; }
        .h-title span { color: var(--theme-purple); }
        .h-timeline-wrapper { position: relative; width: 100%; overflow-x: auto; overflow-y: hidden; white-space: nowrap; padding-bottom: 50px; padding-top: 40px; scrollbar-width: thin; scrollbar-color: var(--theme-purple) #111; cursor: grab; }
        .h-timeline-wrapper::-webkit-scrollbar { height: 6px; }
        .h-timeline-wrapper::-webkit-scrollbar-track { background: #111; }
        .h-timeline-wrapper::-webkit-scrollbar-thumb { background: var(--theme-purple); border-radius: 10px; }
        .h-line-track { display: flex; align-items: center; padding: 0 5vw; position: relative; width: max-content; }
        .h-line-track::before { content: ''; position: absolute; top: 60px; left: 0; width: 100%; height: 2px; background: linear-gradient(90deg, transparent, var(--theme-purple), transparent); opacity: 0.5; z-index: 0; }
        .h-item { display: inline-block; width: 350px; margin-right: 60px; position: relative; white-space: normal; vertical-align: top; transition: transform 0.4s ease; }
        .h-item:hover { transform: translateY(-10px); }
        .h-top-meta { position: relative; height: 80px; display: flex; flex-direction: column; align-items: flex-start; justify-content: flex-end; padding-bottom: 20px; }
        .h-year { font-size: 4rem; font-weight: 900; font-family: 'Montserrat', sans-serif; color: transparent; -webkit-text-stroke: 1px rgba(255, 255, 255, 0.46); position: absolute; top: -30px; left: 0; z-index: 1; transition: 0.3s; }
        .h-item:hover .h-year { color: rgba(142, 45, 226, 0.1); -webkit-text-stroke: 1px var(--theme-purple); }
        .h-dot { width: 16px; height: 16px; background: #000; border: 2px solid var(--theme-purple); border-radius: 50%; position: absolute; bottom: 12px; left: 20px; z-index: 2; box-shadow: 0 0 10px var(--theme-purple); transition: 0.3s; }
        .h-item:hover .h-dot { background: var(--theme-purple); box-shadow: 0 0 25px var(--theme-purple); transform: scale(1.3); }
        .h-card { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-top: 3px solid var(--theme-purple); padding: 25px; border-radius: 0 20px 20px 20px; position: relative; transition: 0.3s; }
        .h-item:hover .h-card { border-color: rgba(142, 45, 226, 0.5); box-shadow: 0 10px 40px rgba(0,0,0,0.5); background: rgba(30, 30, 30, 0.8); }
        .h-card::before { content: ''; position: absolute; top: -20px; left: 26px; width: 2px; height: 20px; background: var(--theme-purple); opacity: 0.5; }
        .h-cat { display: inline-block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; background: rgba(142, 45, 226, 0.2); color: #d8b4fe; padding: 4px 10px; border-radius: 4px; margin-bottom: 12px; }
        .h-proj-title { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin: 0 0 5px 0; color: #fff; }
        .h-role { color: #bbb; font-style: italic; font-size: 0.95rem; margin-bottom: 10px; }
        .h-desc { color: #777; font-size: 0.85rem; line-height: 1.5; }
        .scroll-hint { text-align: center; color: #ffffffff; font-size: 0.9rem; margin-top: 40px; margin-bottom: 20px; animation: blink 2s infinite; }
        @keyframes blink { 0%,100% {opacity: 0.4;} 50% {opacity: 1;} }

        /* --- CAROUSEL SECTION --- */
        .carousel-section { padding: 30px 0; position: relative; overflow: hidden; }
        .section-header { text-align: center; margin-bottom: 50px; }
        .sec-title { font-size: 2.5rem; font-family: 'Montserrat', sans-serif; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }
        .sec-title span { color: var(--theme-purple); }
        
        /* CONTAINER FOR FIXED BUTTONS */
        .carousel-container { position: relative; width: 100%; max-width: 100%; }

        .slider-wrapper { 
            position: relative; 
            width: 100%; 
            overflow-x: hidden; 
            padding: 20px 0; 
            white-space: nowrap;
            mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent); 
            -webkit-mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent); 
            scroll-behavior: auto;
            cursor: grab;
        }
        .slider-wrapper:active { cursor: grabbing; }

        .slider-track { display: flex; gap: 20px; width: max-content; animation: none !important; }

        /* FIXED BUTTONS */
        .nav-btn { 
            position: absolute; 
            top: 50%; 
            transform: translateY(-50%); 
            z-index: 50; 
            width: 50px; 
            height: 50px; 
            border-radius: 50%; 
            background: rgba(0,0,0,0.6); 
            border: 1px solid rgba(255,255,255,0.2); 
            color: #fff; 
            font-size: 1.2rem; 
            cursor: pointer; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            transition: 0.3s; 
            backdrop-filter: blur(5px); 
        }
        .nav-btn:hover { background: var(--theme-purple); border-color: var(--theme-purple); box-shadow: 0 0 20px var(--theme-purple); transform: translateY(-50%) scale(1.1); }
        .prev-btn { left: 20px; }
        .next-btn { right: 20px; }

        .scroll-card { flex-shrink: 0; position: relative; border-radius: 20px; overflow: hidden; border: 1px solid #333; cursor: pointer; transition: 0.4s; }
        .scroll-card:hover { border-color: var(--theme-purple); transform: scale(1.05); box-shadow: 0 10px 30px rgba(142,45,226,0.3); z-index: 5; }
        .scroll-card img, .scroll-card video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .card-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; opacity: 0; transition: 0.3s; }
        .scroll-card:hover .card-overlay { opacity: 1; }
        .card-overlay i { font-size: 3rem; color: #fff; filter: drop-shadow(0 0 10px var(--theme-purple)); }
        .img-card { width: 300px; height: 450px; }
        .vid-card { width: 260px; height: 460px; }

        /* --- VIDEO SECTION --- */
        .video-section { position: relative; padding: 10px 0; overflow: hidden; background: #000; }
        .bg-video { position: absolute; top: 30px; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; opacity: 0.3; }
        
        /* --- TESTIMONIALS --- */
        .section-padding { padding: 30px 0; position: relative; }
        .testi-grid { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto; gap: 30px; max-width: 1300px; margin: 0 auto; padding: 0 20px; }
        .testi-header { grid-column: 1 / 2; grid-row: 1 / 2; padding-right: 20px; display: flex; flex-direction: column; justify-content: center; }
        .badge-pill { display: inline-block; padding: 5px 15px; border: 1px solid var(--theme-purple); border-radius: 20px; color: var(--theme-purple); font-size: 0.85rem; text-transform: uppercase; margin-bottom: 15px; width: fit-content; }
        .section-title { font-size: 3rem; font-weight: 700; margin-bottom: 15px; font-family: 'Playfair Display', serif; }
        .text-gradient { color: var(--theme-purple); }
        .section-desc { color: #aaa; margin-bottom: 30px; line-height: 1.6; }
        .review-card { background: var(--color-card-bg); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; display: flex; gap: 20px; align-items: center; transition: all 0.4s ease; }
        .review-card:hover { border-color: var(--color-primary); box-shadow: 0 10px 30px rgba(142, 45, 226, 0.4); transform: translateY(-5px); }
        .reviewer-img { width: 90px; height: 90px; border-radius: 15px; object-fit: cover; flex-shrink: 0; }
        .review-content h4 { font-family: var(--font-heading); margin-bottom: 5px; font-size: 18px; color: #fff; margin-top: 5px; }
        .review-text { font-size: 13px; color: #aaa; line-height: 1.6; margin-bottom: 10px; }
        .role { font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--color-primary); }

        /* CTA */
        .cta-section { position: relative; padding: 120px 0; text-align: center; border-top: 1px solid #222; overflow: hidden; background: #000; }
        .video-bg-wrapper { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; }
        .bg-video-element { width: 100%; height: 100%; object-fit: cover; margin-top: 1px; }
        .video-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 1; }

        /* --- LIGHTBOX --- */
        .lightbox { display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); backdrop-filter: blur(10px); justify-content: center; align-items: center; animation: fadeIn 0.3s ease; }
        .lightbox-content { position: relative; max-width: 90%; max-height: 90vh; display: flex; justify-content: center; align-items: center; }
        .lightbox-content img, .lightbox-content video { max-width: 100%; max-height: 85vh; border-radius: 10px; border: 1px solid var(--theme-purple); box-shadow: 0 0 50px rgba(142,45,226,0.3); }
        .close-lb { position: absolute; top: 20px; right: 30px; font-size: 3rem; color: #fff; cursor: pointer; transition: 0.3s; z-index: 10001; }
        .close-lb:hover { color: var(--theme-purple); transform: rotate(90deg); }

        @keyframes floatUp { 0% { transform: translateY(0); opacity: 0; } 50% { opacity: 0.5; } 100% { transform: translateY(-100px); opacity: 0; } }
        @keyframes slideInLeft { from { transform: translateX(-50px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideInRight { from { transform: translateX(50px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* Responsive */
        @media (max-width: 1024px) {
            .grid-wrapper { grid-template-columns: 1fr 1fr; grid-auto-rows: 350px; }
            .m-card.large, .m-card.wide { grid-column: span 2; }
            .hero-grid { grid-template-columns: 1fr 1fr; }
            .hero-right { display: none; }
            .hero-title { font-size: 4rem; }
            .bio-wrapper { flex-direction: column; }
            .bio-img-box { width: 100%; height: 400px; }
            .testi-grid { grid-template-columns: 1fr; }
            .testi-header { grid-column: 1 / -1; margin-bottom: 30px; text-align: center; padding-right: 0; }
        }
        @media (max-width: 768px) {
            .grid-wrapper { display: flex; flex-direction: column; gap: 20px; }
            .m-card { height: 300px !important; }
            .hero-grid { grid-template-columns: 1fr; text-align: center; }
            .hero-left { order: 1; padding: 0; }
            .hero-center { order: 0; margin-bottom: 30px; }
            .person-img { max-width: 320px; height: auto; }
            .btn-group { justify-content: center; }
            .hero-title { font-size: 3rem; }
            .img-card { width: 250px; height: 350px; }
            .bio-section { padding: 30px 20px; }
            .bio-heading { font-size: 2.5rem; }
            .section-title { font-size: 2.2rem; }
            .review-card { flex-direction: column; text-align: center; }
            .nav-btn { width: 35px; height: 35px; font-size: 0.8rem; }
        }
    </style>
</head>
<body>

    <section class="dancer-hero">
        <div id="hero-particles"></div> 
        <div class="hero-grid">
            <div class="hero-left">
                <h1 class="hero-title"><?= getSettingVal($conn, 'hero_title', 'Visual Artist'); ?></h1>
                <span class="hero-subtitle"><?= getSettingVal($conn, 'hero_subtitle', 'Manya Rajoriya'); ?></span>
                <p class="hero-desc"><?= getSettingVal($conn, 'hero_desc', 'Expressing stories through movement.'); ?></p>
                <div class="btn-group">
                    <a href="<?= getSettingVal($conn, 'hero_btn_link', '#bio'); ?>" class="btn-main">
                        <?= getSettingVal($conn, 'hero_btn_text', 'About Me'); ?> <i class="fa-solid fa-user"></i>
                    </a>
                    <a href="<?= getSettingVal($conn, 'hero_btn2_link', '#videos'); ?>" class="btn-outline">
                        <?= getSettingVal($conn, 'hero_btn2_text', 'Watch Content'); ?> <i class="fa-brands fa-youtube"></i>
                    </a>
                </div>
            </div>
            
            <div class="hero-center">
                <div class="purple-glow"></div>
                <img src="<?php echo getSettingVal($conn, 'hero_img_path', 'img/manya-rajoriya-home/manya-rajoriya-hero-portrait.png'); ?>" alt="Hero" class="person-img">
            </div>
            
            <div class="hero-right">
                <div class="stat-box">
                    <h2 data-text="<?= getSettingVal($conn, 'stat_years', '07+'); ?>"><?= getSettingVal($conn, 'stat_years', '07+'); ?></h2>
                    <p>Years of Art</p>
                </div>
                <div class="stat-box">
                    <h2 data-text="<?= getSettingVal($conn, 'stat_videos', '100+'); ?>"><?= getSettingVal($conn, 'stat_videos', '100+'); ?></h2>
                    <p>Videos Created</p>
                </div>
                <div class="stat-box"><h2 data-text="Multi">Multi</h2><p>Dance Styles</p></div>
                
               <div class="social-col">
    <?php if(isset($g_insta) && $g_insta != '#'): ?><a href="<?= $g_insta ?>" target="_blank"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
    <?php if(isset($g_fb) && $g_fb != '#'): ?><a href="<?= $g_fb ?>" target="_blank"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
    <?php if(isset($g_yt) && $g_yt != '#'): ?><a href="<?= $g_yt ?>" target="_blank"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
    <?php if(isset($g_link) && $g_link != '#'): ?><a href="<?= $g_link ?>" target="_blank"><i class="fa-brands fa-linkedin-in"></i></a><?php endif; ?>
</div>
            </div>
        </div>
    </section>

    <section class="bio-section" id="bio">
        <div class="container">
            <div class="bio-wrapper">
                <div class="bio-img-box">
                    <img src="<?php echo getSettingVal($conn, 'bio_img_path', 'img/manya-rajoriya-home/manya-rajoriya-hero-portrait.png'); ?>" alt="Manya Artistic Profile">
                </div>
                <div class="bio-content">
                    <span class="bio-badge">The Artist</span>
                    <h2 class="bio-heading"><?= getSettingVal($conn, 'bio_heading', 'Creating Visual Poetry.'); ?></h2>
                    <p style="color: #aaa; line-height: 1.6; margin-bottom: 20px;">
                        <?= getSettingVal($conn, 'bio_text', 'Hello, I am Manya Rajoriya...'); ?>
                    </p>
                    <div class="skill-bar-box">
                        <div class="skill-item">
                            <div class="skill-info"><span><?= getSettingVal($conn, 'skill1_name', 'Group Coordination'); ?></span><span><?= getSettingVal($conn, 'skill1_val', '98'); ?>%</span></div>
                            <div class="skill-track"><div class="skill-progress" style="width: <?= getSettingVal($conn, 'skill1_val', '98'); ?>%"></div></div>
                        </div>
                        <div class="skill-item">
                            <div class="skill-info"><span><?= getSettingVal($conn, 'skill2_name', 'Expression & Acting'); ?></span><span><?= getSettingVal($conn, 'skill2_val', '95'); ?>%</span></div>
                            <div class="skill-track"><div class="skill-progress" style="width: <?= getSettingVal($conn, 'skill2_val', '95'); ?>%"></div></div>
                        </div>
                        <div class="skill-item">
                            <div class="skill-info"><span><?= getSettingVal($conn, 'skill3_name', 'Content Direction'); ?></span><span><?= getSettingVal($conn, 'skill3_val', '90'); ?>%</span></div>
                            <div class="skill-track"><div class="skill-progress" style="width: <?= getSettingVal($conn, 'skill3_val', '90'); ?>%"></div></div>
                        </div>
                    </div>
                    <div class="benefit-grid">
                        <?php
                        $benRes = $conn->query("SELECT * FROM benefits");
                        if ($benRes) {
                            while($row = $benRes->fetch_assoc()){
                                echo "<div class='benefit-item'><i class='{$row['icon']}' style='color:var(--theme-purple)'></i> {$row['text']}</div>";
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="carousel-section" id="gallery">
        <div class="section-header">
            <h2 class="sec-title"><?= getSettingVal($conn, 'gallery_title', 'Visual Diary'); ?></h2>
            <p style="color:#888;"><?= getSettingVal($conn, 'gallery_desc', 'Glimpses of my shoots.'); ?></p>
        </div>

        <div class="carousel-container">
            <button class="nav-btn prev-btn"><i class="fa-solid fa-chevron-left"></i></button>
            <button class="nav-btn next-btn"><i class="fa-solid fa-chevron-right"></i></button>
            
            <div class="slider-wrapper" id="img-slider">
                <div class="slider-track" id="track-img">
                    <?php
                    $sql_img = "SELECT * FROM gallery_items WHERE type='img' ORDER BY id DESC LIMIT 15";
                    $res_img = $conn->query($sql_img);
                    if ($res_img && $res_img->num_rows > 0) {
                        while($row = $res_img->fetch_assoc()) {
                    ?>
                        <div class="scroll-card img-card" onclick="openLightbox('img', '<?= $row['file_path'] ?>')">
                            <img src="<?= $row['file_path'] ?>" alt="Gallery Image">
                            <div class="card-overlay"><i class="fa-solid fa-magnifying-glass-plus"></i></div>
                        </div>
                    <?php 
                        }
                    } else {
                        echo "<p style='color:#666; padding:20px;'>No images found. Upload from Admin Panel.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>

    <div style="text-align: center; margin-top: 40px;">
        <a href="gallery.php?tab=images" class="btn-outline" style="display: inline-flex; width: auto; justify-content: center;">
            View All Photos <i class="fa-solid fa-images"></i>
        </a>
    </div>

    <section class="video-section" id="videos">
        <?php if($vid_bg): ?>
        <video autoplay muted loop class="bg-video">
            <source src="<?= $vid_bg; ?>" type="video/mp4">
        </video>
        <?php endif; ?>

        <section class="carousel-section" style="background: transparent; border:none;">
            <div class="section-header">
                <h2 class="sec-title"><?= getSettingVal($conn, 'video_title', 'Latest Content'); ?></h2>
                <p style="color:#ccc;"><?= getSettingVal($conn, 'video_desc', 'My recent performances.'); ?></p>
            </div>

            <div class="carousel-container">
                <button class="nav-btn prev-btn"><i class="fa-solid fa-chevron-left"></i></button>
                <button class="nav-btn next-btn"><i class="fa-solid fa-chevron-right"></i></button>

                <div class="slider-wrapper" id="vid-slider">
                    <div class="slider-track" id="track-vid">
                        <?php
                        $sql_vid = "SELECT * FROM gallery_items WHERE type='vid' ORDER BY id DESC LIMIT 50";
                        $res_vid = $conn->query($sql_vid);
                        if ($res_vid && $res_vid->num_rows > 0) {
                            while($row = $res_vid->fetch_assoc()) {
                        ?>
                            <div class="scroll-card vid-card" onclick="openLightbox('vid', '<?= $row['file_path'] ?>')">
                                <video src="<?= $row['file_path'] ?>" muted loop autoplay playsinline></video>
                                <div class="card-overlay"><i class="fa-solid fa-play"></i></div>
                            </div>
                        <?php 
                            }
                        } else {
                            echo "<p style='color:#ccc; padding:20px;'>No videos found. Upload from Admin Panel > Gallery.</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 40px; position: relative; z-index: 2;">
                <a href="gallery.php?tab=videos" class="btn-outline" style="display: inline-flex; width: auto; justify-content: center; background: rgba(0,0,0,0.6); border-color: var(--theme-purple);">
                    View All Videos <i class="fa-solid fa-film"></i>
                </a>
            </div>
        </section>
    </section>

    <div id="index-lightbox" style="display:none; position:fixed; z-index:9999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); justify-content:center; align-items:center;">
        <span onclick="closeIndexLightbox()" style="position:absolute; top:20px; right:30px; color:#fff; font-size:40px; cursor:pointer;">&times;</span>
        <img id="idx-lb-img" style="max-width:90%; max-height:85vh; border-radius:10px; display:none;">
        <video id="idx-lb-vid" controls style="max-width:90%; max-height:85vh; border-radius:10px; display:none;"></video>
    </div>

    <section class="h-journey-section">
        <div class="h-header">
            <h2 class="h-title"><?= getSettingVal($conn, 'timeline_title', 'Artistic Timeline'); ?></h2>
            <p class="scroll-hint"><i class="fa-solid fa-arrow-right"></i> Scroll to see my journey <i class="fa-solid fa-arrow-right"></i></p>
        </div>
        <div class="h-timeline-wrapper" id="hScroll">
            <div class="h-line-track">
                <?php
                // UPDATED: Changed DESC to ASC so it starts from 2018
                $timeRes = $conn->query("SELECT * FROM timeline ORDER BY year ASC");
                if ($timeRes) {
                    while($row = $timeRes->fetch_assoc()){
                ?>
                <div class="h-item">
                    <div class="h-top-meta"><span class="h-year"><?= $row['year'] ?></span><div class="h-dot"></div></div>
                    <div class="h-card">
                        <span class="h-cat"><?= $row['category'] ?></span>
                        <h3 class="h-proj-title"><?= $row['title'] ?></h3>
                        <p class="h-role"><?= $row['role'] ?></p>
                        <p class="h-desc"><?= $row['description'] ?></p>
                    </div>
                </div>
                <?php 
                    }
                }
                ?>
            </div>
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

    <section class="mosaic-section">
        <div class="container" style="text-align: center; margin-bottom: 50px;">
            <span class="badge-pill">Repertoire</span>
            <h2 class="section-title"><?= getSettingVal($conn, 'repertoire_title', 'Versatility in Motion'); ?></h2>
            <p class="section-desc"><?= getSettingVal($conn, 'repertoire_desc', 'My art transcends boundaries. A visual collection of mastered styles.'); ?></p>
        </div>

        <div class="grid-wrapper">
            <?php
            $mosRes = $conn->query("SELECT * FROM mosaic");
            if ($mosRes) {
                while($row = $mosRes->fetch_assoc()){
            ?>
            <div class="m-card <?= $row['layout_class'] ?>">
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
        <h2 class="section-title" style="margin-top:15px; font-size: 2.5rem;"><?= getSettingVal($conn, 'cta_title', 'Lets Collaborate'); ?></h2>
        <p style="color:#ddd; max-width:600px; margin:0 auto 40px auto;"><?= getSettingVal($conn, 'cta_desc', 'Open for Brand Collabs, Group Projects, and Artistic Shoots.'); ?></p>
        <a href="contact.php" class="btn-main" style="background:#fff; color:#000; width: fit-content; margin: 0 auto; display: inline-flex;"><?= getSettingVal($conn, 'cta_btn_text', 'Get in Touch'); ?></a>
    </div>
</section>

    <?php include 'footer.php'; ?>
    
    <script>
        // --- 1. GLOBAL LIGHTBOX LOGIC ---
        const idxLightbox = document.getElementById('index-lightbox');
        const idxImg = document.getElementById('idx-lb-img');
        const idxVid = document.getElementById('idx-lb-vid');

        function openLightbox(type, src) {
            idxLightbox.style.display = 'flex';
            if(type === 'img'){
                idxImg.src = src; idxImg.style.display = 'block'; idxVid.style.display = 'none'; idxVid.pause();
            } else {
                idxVid.src = src; idxVid.style.display = 'block'; idxImg.style.display = 'none'; idxVid.play();
            }
        }

        function closeIndexLightbox() { idxLightbox.style.display = 'none'; idxVid.pause(); idxVid.src = ""; }

        // --- 2. INFINITE SCROLL with FIXED BUTTONS ---
        function initInfiniteSlider(wrapperId, speed = 1) {
            const wrapper = document.getElementById(wrapperId);
            if (!wrapper) return;

            const track = wrapper.querySelector('.slider-track');
            
            // A. Duplicate content for loop
            track.innerHTML += track.innerHTML;

            // B. Variables
            let isHovered = false;
            
            // C. Auto Scroll Function (Loop)
            function autoScrollLoop() {
                if (!isHovered) {
                    wrapper.scrollLeft += speed; 
                    if (wrapper.scrollLeft >= (wrapper.scrollWidth / 2)) {
                        wrapper.scrollLeft = 0;
                    }
                }
                requestAnimationFrame(autoScrollLoop);
            }
            
            // Start the loop
            autoScrollLoop();

            // E. Pause on Hover
            wrapper.addEventListener('mouseenter', () => isHovered = true);
            wrapper.addEventListener('mouseleave', () => isHovered = false);

            // F. Button Logic
            const parent = wrapper.parentElement;
            const prevBtn = parent.querySelector('.prev-btn');
            const nextBtn = parent.querySelector('.next-btn');

            if(nextBtn) {
                nextBtn.addEventListener('click', () => {
                    wrapper.scrollBy({ left: 350, behavior: 'smooth' });
                });
            }

            if(prevBtn) {
                prevBtn.addEventListener('click', () => {
                    wrapper.scrollBy({ left: -350, behavior: 'smooth' });
                });
            }
        }

        // --- 3. INITIALIZATION ---
        document.addEventListener('DOMContentLoaded', () => {
            // Particles
            const heroP = document.getElementById('hero-particles');
            if(heroP) {
                for(let i=0; i<20; i++) {
                    let p = document.createElement('div');
                    p.className = 'h-particle';
                    let size = Math.random() * 5 + 2;
                    p.style.width = size+'px'; p.style.height = size+'px';
                    p.style.left = Math.random()*100 + '%';
                    p.style.top = Math.random()*100 + '%';
                    p.style.animationDuration = (Math.random()*10 + 10)+'s';
                    p.style.animationDelay = '-'+(Math.random()*10)+'s';
                    heroP.appendChild(p);
                }
            }

            // Init Sliders
            initInfiniteSlider('img-slider', 1);
            initInfiniteSlider('vid-slider', 1);
            
            // --- UPDATED TIMELINE SCROLL LOGIC ---
            // Horizontal scroll until end, then allow vertical page scroll
            const tContainer = document.getElementById("hScroll");
            if (tContainer) {
                tContainer.addEventListener("wheel", (evt) => {
                    // Maximum possible scroll to the right
                    const maxScrollLeft = tContainer.scrollWidth - tContainer.clientWidth;
                    
                    // Check if user is at the very right edge
                    const atRightEdge = (tContainer.scrollLeft + tContainer.clientWidth) >= (tContainer.scrollWidth - 1);
                    // Check if user is at the very left edge
                    const atLeftEdge = tContainer.scrollLeft <= 1;

                    if (evt.deltaY > 0) {
                        // User scrolling DOWN (Mouse wheel towards self) -> Should move timeline RIGHT
                        if (!atRightEdge) {
                            evt.preventDefault(); // Stop page from going down
                            tContainer.scrollLeft += evt.deltaY * 3; // Move timeline
                        }
                        // If atRightEdge is true, we do NOT preventDefault, so page scrolls down
                    } else {
                        // User scrolling UP (Mouse wheel away) -> Should move timeline LEFT
                        if (!atLeftEdge) {
                            evt.preventDefault(); // Stop page from going up
                            tContainer.scrollLeft += evt.deltaY * 3; // Move timeline
                        }
                        // If atLeftEdge is true, we do NOT preventDefault, so page scrolls up
                    }
                }, { passive: false }); // Important for preventDefault to work
            }
        });
    </script>
</body>
</html>