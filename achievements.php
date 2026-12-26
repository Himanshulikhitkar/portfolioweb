<?php 
// 1. Include Database & Header
include 'db.php'; 
include 'header.php'; 

// 2. Helper Function for Single Values (Hero/CTA)
function getSet($conn, $key) {
    $res = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = '$key'");
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : '';
}
?>

<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Manrope:wght@200;400;600&family=Italiana&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- LUXURY PURPLE THEME --- */
    :root {
        --neon-purple: #A56CFF;
        --deep-violet: #5A00C8;
        --royal-purple: #8E2DE2;
        --dark-bg: #05010a;
        --glass-bg: rgba(20, 10, 30, 0.4);
        --glass-border: rgba(165, 108, 255, 0.2);
        --gold-accent: #ffd700;
        --text-white: #ffffff;
        --text-gray: #b3a0c0;
        
        --font-title: 'Cinzel Decorative', cursive;
        --font-body: 'Manrope', sans-serif;
        --font-elegant: 'Italiana', serif;
    }

    body {
        background-color: var(--dark-bg);
        background-image: radial-gradient(circle at 10% 20%, rgba(90, 0, 200, 0.15) 0%, transparent 40%),
                          radial-gradient(circle at 90% 80%, rgba(142, 45, 226, 0.1) 0%, transparent 40%);
        font-family: var(--font-body); color: var(--text-white); margin: 0; padding: 0; overflow-x: hidden;
    }
    html { scroll-behavior: smooth; }
    ::selection { background: var(--neon-purple); color: #fff; }

    /* ANIMATIONS */
    @keyframes textReveal { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes glowPulse { 0% { box-shadow: 0 0 10px var(--deep-violet); } 50% { box-shadow: 0 0 25px var(--neon-purple); } 100% { box-shadow: 0 0 10px var(--deep-violet); } }
    @keyframes floatCard { 0% { transform: translateY(0px); } 50% { transform: translateY(-15px); } 100% { transform: translateY(0px); } }

    .fade-in-up { animation: textReveal 0.8s ease forwards; }

    /* HERO */
    .achieve-hero { position: relative; height: 100vh; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .hero-bg { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-position: center; background-size: cover; background-repeat: no-repeat; filter: brightness(0.4) contrast(1.2) sepia(0.3) hue-rotate(240deg); z-index: 0; transition: transform 10s ease; }
    .achieve-hero:hover .hero-bg { transform: scale(1.05); }
    .hero-overlay { position: absolute; inset: 0; background: radial-gradient(circle, transparent 20%, var(--dark-bg) 90%); z-index: 1; }
    .hero-content { position: relative; z-index: 3; text-align: center; padding: 0 20px; }
    .hero-eyebrow { font-family: var(--font-elegant); color: var(--neon-purple); letter-spacing: 6px; text-transform: uppercase; font-size: 1rem; margin-bottom: 20px; display: block; animation: textReveal 1s ease forwards; }
    .hero-title { font-family: var(--font-title); font-size: 5rem; background: linear-gradient(to right, #fff, #E0C3FC, #fff); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin: 0; text-shadow: 0 0 30px rgba(165, 108, 255, 0.5); animation: textReveal 1s ease forwards 0.3s; opacity: 0; }
    .hero-sub { font-size: 1.2rem; color: var(--text-gray); margin-top: 15px; font-weight: 200; letter-spacing: 1px; animation: textReveal 1s ease forwards 0.6s; opacity: 0; }
    .ring-graphic { position: absolute; border: 1px solid rgba(165, 108, 255, 0.3); border-radius: 50%; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 2; pointer-events: none; }
    .r1 { width: 400px; height: 400px; animation: glowPulse 4s infinite; }
    .r2 { width: 550px; height: 550px; border-color: rgba(90, 0, 200, 0.2); }

    /* STATS */
    .stats-section { position: relative; z-index: 5; margin-top: -80px; display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; padding: 0 5%; }
    .stat-crystal { width: 200px; padding: 30px 20px; background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-top: 1px solid rgba(165, 108, 255, 0.4); border-radius: 20px; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.5); transition: 0.4s; }
    .stat-crystal:hover { transform: translateY(-10px); background: rgba(142, 45, 226, 0.1); box-shadow: 0 20px 50px rgba(142, 45, 226, 0.2); }
    .stat-num { font-family: var(--font-title); font-size: 2.5rem; color: #fff; display: block; }
    .stat-lbl { color: var(--neon-purple); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-top: 5px; }

    /* COMMON */
    .page-section { padding: 30px 8%; position: relative; }
    .sec-head { margin-bottom: 60px; text-align: center; position: relative; }
    .sec-head h2 { font-family: var(--font-title); font-size: 3rem; margin: 0; color: #fff; }
    .sec-head span { color: var(--neon-purple); }
    .sec-head::after { content: ''; width: 60px; height: 3px; background: var(--royal-purple); display: block; margin: 20px auto 0; border-radius: 2px; box-shadow: 0 0 10px var(--neon-purple); }

    /* AWARDS */
    .awards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 40px; perspective: 1000px; }
    .award-card { background: linear-gradient(145deg, rgba(255,255,255,0.05) 0%, rgba(20,10,30,0.6) 100%); backdrop-filter: blur(10px); border: 1px solid var(--glass-border); padding: 40px 30px; border-radius: 16px; position: relative; overflow: hidden; transition: 0.4s; animation: floatCard 6s ease-in-out infinite; display: flex; flex-direction: column; align-items: center; }
    .award-card:nth-child(2) { animation-delay: 2s; } .award-card:nth-child(3) { animation-delay: 4s; }
    .award-card:hover { animation-play-state: paused; transform: translateY(-10px) scale(1.02); border-color: #fff; box-shadow: 0 0 40px rgba(165, 108, 255, 0.5); }
    .award-icon { font-size: 3rem; color: var(--gold-accent); margin-bottom: 20px; transition: 0.3s; }
    .award-card:hover .award-icon { transform: scale(1.2) rotate(10deg); color: #fff; }
    .award-year { position: absolute; top: 20px; right: 20px; font-family: var(--font-body); font-size: 0.8rem; color: rgba(255,255,255,0.3); border: 1px solid rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 20px; }
    .award-title { font-family: var(--font-elegant); font-size: 1.8rem; margin: 0 0 10px; color: #fff; text-align: center; }
    .award-desc { color: var(--text-gray); font-size: 0.9rem; line-height: 1.6; text-align: center; margin-bottom: 20px; }
    .award-actions { display: flex; gap: 15px; margin-top: auto; width: 100%; justify-content: center; }
    .aw-btn { background: rgba(255,255,255,0.05); border: 1px solid var(--neon-purple); color: #fff; padding: 8px 15px; border-radius: 20px; cursor: pointer; font-size: 0.8rem; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
    .aw-btn:hover { background: var(--neon-purple); color: #000; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(165, 108, 255, 0.4); }

    /* PRAISE */
    .praise-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; }
    .praise-card { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1); padding: 30px; border-radius: 15px; position: relative; transition: 0.4s; animation: floatCard 7s ease-in-out infinite reverse; }
    .praise-card:nth-child(2) { animation-delay: 1.5s; }
    .praise-card:hover { animation-play-state: paused; background: linear-gradient(to bottom right, rgba(142,45,226,0.2), rgba(0,0,0,0.8)); border-color: var(--neon-purple); box-shadow: 0 10px 30px rgba(142, 45, 226, 0.2); transform: translateY(-5px); }
    .praise-quote { font-family: var(--font-elegant); font-size: 1.2rem; line-height: 1.5; color: #ddd; margin-bottom: 20px; font-style: italic; }
    .praise-auth { display: flex; align-items: center; gap: 15px; }
    .praise-auth img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid var(--neon-purple); }
    .praise-name { font-weight: bold; color: var(--neon-purple); display: block; }
    .praise-role { font-size: 0.8rem; color: var(--text-gray); }

    /* STAGE SCROLL */
    .stage-section-wrapper { position: relative; padding: 20px 0; margin: 20px 0; background: linear-gradient(90deg, transparent 0%, rgba(90,0,200,0.05) 50%, transparent 100%); perspective: 1500px; }
    .scroll-btn { position: absolute; top: 55%; transform: translateY(-50%); width: 50px; height: 50px; border-radius: 50%; background: rgba(0,0,0,0.6); border: 1px solid var(--neon-purple); color: #fff; font-size: 1.2rem; cursor: pointer; z-index: 10; display: flex; align-items: center; justify-content: center; transition: 0.3s; backdrop-filter: blur(5px); }
    .scroll-btn:hover { background: var(--neon-purple); box-shadow: 0 0 20px var(--neon-purple); transform: translateY(-50%) scale(1.1); }
    .btn-left { left: 20px; } .btn-right { right: 20px; }
    .performance-scroll { display: flex; gap: 40px; overflow-x: hidden; padding: 20px 0; white-space: nowrap; }
    .stage-card { min-width: 300px; height: 450px; position: relative; border-radius: 20px; overflow: hidden; cursor: pointer; transform: rotateY(15deg) scale(0.9); transform-origin: center left; transition: all 0.6s cubic-bezier(0.25, 0.8, 0.25, 1); border: 1px solid rgba(255,255,255,0.1); background: #000; box-shadow: 0 15px 30px rgba(0,0,0,0.6); opacity: 0.7; flex-shrink: 0; }
    .stage-card img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s ease; filter: grayscale(100%); }
    .stage-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, var(--deep-violet) 0%, transparent 60%); opacity: 0.8; transition: 0.4s; }
    .stage-info { position: absolute; bottom: 20px; left: 20px; right: 20px; z-index: 2; transform: translateY(20px); transition: 0.4s; opacity: 0; white-space: normal; }
    .s-loc { display: inline-block; padding: 4px 10px; border-radius: 20px; background: var(--neon-purple); color: #000; font-size: 0.7rem; font-weight: bold; margin-bottom: 8px; }
    .s-title { font-family: var(--font-elegant); font-size: 1.6rem; color: #fff; margin: 0; }
    .stage-card:hover { transform: rotateY(0deg) scale(1.1); opacity: 1; z-index: 5; border-color: var(--neon-purple); box-shadow: 0 0 30px rgba(165, 108, 255, 0.4); }
    .stage-card:hover img { filter: grayscale(0%); }
    .stage-card:hover .stage-info { transform: translateY(0); opacity: 1; }

    /* TIMELINE */
    .timeline-wrap { position: relative; max-width: 1000px; margin: 0 auto; padding: 40px 0; }
    .timeline-line { position: absolute; left: 50%; top: 0; width: 4px; height: 100%; background: linear-gradient(to bottom, transparent, var(--neon-purple), var(--deep-violet), transparent); box-shadow: 0 0 15px var(--deep-violet); transform: translateX(-50%); }
    .t-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 80px; position: relative; }
    .t-item:nth-child(even) { flex-direction: row-reverse; }
    .t-dot { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); width: 20px; height: 20px; background: var(--dark-bg); border: 2px solid var(--neon-purple); border-radius: 50%; z-index: 2; box-shadow: 0 0 15px var(--neon-purple); transition: 0.3s; }
    .t-item:hover .t-dot { background: var(--neon-purple); box-shadow: 0 0 30px var(--neon-purple); scale: 1.3; }
    .t-content { width: 45%; background: rgba(255, 255, 255, 0.02); border-left: 3px solid var(--neon-purple); padding: 25px; border-radius: 0 10px 10px 0; position: relative; transition: 0.3s; }
    .t-item:nth-child(even) .t-content { border-left: none; border-right: 3px solid var(--neon-purple); text-align: right; border-radius: 10px 0 0 10px; }
    .t-content:hover { background: rgba(90, 0, 200, 0.1); transform: scale(1.02); }
    .t-date { font-family: var(--font-title); font-size: 2rem; color: rgba(255,255,255,0.05); position: absolute; top: -20px; right: 20px; font-weight: bold; }
    .t-item:nth-child(even) .t-date { right: auto; left: 20px; }
    .t-head { font-family: var(--font-elegant); font-size: 1.4rem; color: #fff; margin-bottom: 5px; }
    .t-txt { color: var(--text-gray); font-size: 0.9rem; }

    /* PRESS GRID */
    .media-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; grid-auto-rows: 200px; }
    .media-item { position: relative; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
    .media-item.large { grid-column: span 2; grid-row: span 2; }
    .media-item.wide { grid-column: span 2; }
    .media-item img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(100%); transition: 0.5s; }
    .media-item:hover img { filter: grayscale(0%); transform: scale(1.05); }
    .media-tag { position: absolute; top: 15px; left: 15px; background: var(--neon-purple); color: #000; padding: 4px 10px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; }

    /* LIGHTBOX & CTA */
    .lightbox { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(5, 1, 10, 0.95); display: flex; align-items: center; justify-content: center; z-index: 10000; opacity: 0; pointer-events: none; transition: 0.3s; }
    .lightbox.active { opacity: 1; pointer-events: all; }
    .lightbox img { max-width: 90%; max-height: 85vh; border: 2px solid var(--neon-purple); box-shadow: 0 0 50px rgba(142, 45, 226, 0.5); border-radius: 10px; transform: scale(0.9); transition: 0.3s; }
    .lightbox.active img { transform: scale(1); }
    .close-lb { position: absolute; top: 30px; right: 40px; font-size: 3rem; color: #fff; cursor: pointer; transition: 0.3s; }
    .close-lb:hover { color: var(--neon-purple); transform: rotate(90deg); }
    .cta-glass { margin: 0 8%; padding: 80px; text-align: center; background: linear-gradient(135deg, rgba(142,45,226,0.1), rgba(5,1,10,0.8)); border: 1px solid var(--neon-purple); border-radius: 30px; position: relative; overflow: hidden; box-shadow: 0 0 50px rgba(90,0,200,0.2); }
    .cta-btn { display: inline-block; padding: 18px 50px; background: linear-gradient(90deg, var(--deep-violet), var(--royal-purple)); color: #fff; font-family: var(--font-body); text-transform: uppercase; letter-spacing: 2px; text-decoration: none; border-radius: 50px; font-weight: 600; margin-top: 30px; transition: 0.3s; border: 1px solid rgba(255,255,255,0.2); box-shadow: 0 5px 20px rgba(0,0,0,0.5); cursor: pointer; }
    .cta-btn:hover { background: linear-gradient(90deg, var(--royal-purple), var(--gold-accent)); box-shadow: 0 0 30px var(--royal-purple); color: #000; }

    @media (max-width: 768px) {
        .hero-title { font-size: 2rem; }
        .timeline-line { left: 20px; }
        .t-dot { left: 20px; }
        .t-item, .t-item:nth-child(even) { flex-direction: column; align-items: flex-start; margin-left: 40px; }
        .t-content, .t-item:nth-child(even) .t-content { width: 100%; border-left: 2px solid var(--neon-purple); border-right: none; text-align: left; border-radius: 0 10px 10px 0; }
        .media-grid { grid-template-columns: 1fr; grid-auto-rows: 250px; }
        .media-item.large, .media-item.wide { grid-column: span 1; }
    }
</style>

<section class="achieve-hero">
    <div class="hero-bg" style="background-image: url('<?= getSet($conn, 'achieve_hero_bg') ?>');"></div>
    <div class="hero-overlay"></div>
    <div class="ring-graphic r1"></div><div class="ring-graphic r2"></div>
    <div class="hero-content">
        <span class="hero-eyebrow"><?= getSet($conn, 'achieve_hero_eyebrow') ?></span>
        <h1 class="hero-title"><?= getSet($conn, 'achieve_hero_title') ?></h1>
        <p class="hero-sub"><?= getSet($conn, 'achieve_hero_sub') ?></p>
    </div>
</section>

<div class="stats-section">
    <?php 
    $stats = $conn->query("SELECT * FROM achieve_stats");
    if($stats) {
        while($row = $stats->fetch_assoc()){ 
    ?>
        <div class="stat-crystal">
            <span class="stat-num"><?= $row['number'] ?></span>
            <span class="stat-lbl"><?= $row['label'] ?></span>
        </div>
    <?php 
        } 
    }
    ?>
</div>

<section class="page-section">
    <div class="sec-head"><h2>Awards & <span>Recognition</span></h2></div>
    <div class="awards-grid" id="awardsGrid">
        <?php 
        $awards = $conn->query("SELECT * FROM achieve_awards");
        if($awards) {
            while($row = $awards->fetch_assoc()){ 
        ?>
        <div class="award-card">
            <span class="award-year"><?= $row['year'] ?></span>
            <i class="<?= $row['icon'] ?> award-icon"></i>
            <h3 class="award-title"><?= $row['title'] ?></h3>
            <p class="award-desc"><?= $row['description'] ?></p>
            <div class="award-actions">
                <?php if(!empty($row['image_path'])): ?>
                <button class="aw-btn" onclick="viewImage('<?= $row['image_path'] ?>')"><i class="fa-solid fa-image"></i> View Proof</button>
                <?php endif; ?>
            </div>
        </div>
        <?php 
            } 
        }
        ?>
    </div>
</section>

<section class="page-section" style="background: rgba(255,255,255,0.02);">
    <div class="sec-head"><h2>Voices of <span>Respect</span></h2></div>
    <div class="praise-grid">
        <?php 
        $testi = $conn->query("SELECT * FROM achieve_testimonials");
        if($testi) {
            while($row = $testi->fetch_assoc()){ 
        ?>
        <div class="praise-card">
            <p class="praise-quote">"<?= $row['quote'] ?>"</p>
            <div class="praise-auth">
                <img src="<?= $row['image_path'] ?>" alt="Author">
                <div>
                    <span class="praise-name"><?= $row['name'] ?></span>
                    <span class="praise-role"><?= $row['role'] ?></span>
                </div>
            </div>
        </div>
        <?php 
            } 
        }
        ?>
    </div>
</section>

<div class="stage-section-wrapper" id="stageSection">
    <div class="sec-head"><h2>Global <span>Footprint</span></h2><p style="color:var(--text-gray); font-size: 0.9rem; margin-top: 10px;">Memorable Performances Across The Map</p></div>
    <button class="scroll-btn btn-left" onclick="manualScroll(-1)"><i class="fa-solid fa-chevron-left"></i></button>
    <button class="scroll-btn btn-right" onclick="manualScroll(1)"><i class="fa-solid fa-chevron-right"></i></button>
    
    <div class="performance-scroll" id="galleryScroll">
        <?php 
        $stage = $conn->query("SELECT * FROM achieve_stage");
        if($stage) {
            while($row = $stage->fetch_assoc()){ 
        ?>
        <div class="stage-card" onclick="openLightbox(this)">
            <img src="<?= $row['image_path'] ?>" alt="Stage">
            <div class="stage-info">
                <span class="s-loc"><?= $row['location'] ?></span>
                <h3 class="s-title"><?= $row['title'] ?></h3>
            </div>
        </div>
        <?php 
            } 
        }
        ?>
    </div>
</div>

<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <span class="close-lb">&times;</span>
    <img id="lightbox-img" src="" alt="Full Screen">
</div>

<section class="page-section">
    <div class="sec-head"><h2>Success <span>Timeline</span></h2></div>
    <div class="timeline-wrap">
        <div class="timeline-line"></div>
        <?php 
        $timeline = $conn->query("SELECT * FROM achieve_timeline ORDER BY year DESC");
        if($timeline) {
            while($row = $timeline->fetch_assoc()){ 
        ?>
        <div class="t-item">
            <div class="t-dot"></div>
            <div class="t-content">
                <span class="t-date"><?= $row['year'] ?></span>
                <h4 class="t-head"><?= $row['title'] ?></h4>
                <p class="t-txt"><?= $row['description'] ?></p>
            </div>
        </div>
        <?php 
            } 
        }
        ?>
    </div>
</section>

<section class="page-section">
    <div class="sec-head"><h2>In The <span>Press</span></h2></div>
    <div class="media-grid">
        <?php 
        $press = $conn->query("SELECT * FROM achieve_press");
        if($press) {
            while($row = $press->fetch_assoc()){ 
        ?>
        <div class="media-item <?= $row['layout_class'] ?>">
            <span class="media-tag"><?= $row['tag'] ?></span>
            <img src="<?= $row['image_path'] ?>">
        </div>
        <?php 
            } 
        }
        ?>
    </div>
</section>

<section style="padding-bottom: 100px;">
    <div class="cta-glass">
        <h2 style="font-family: var(--font-title); font-size: 2.5rem; margin-bottom: 10px;"><?= getSet($conn, 'achieve_cta_title') ?></h2>
        <p style="color: #ccc; max-width: 600px; margin: 0 auto;"><?= getSet($conn, 'achieve_cta_desc') ?></p>
        <a href="contact.php" class="cta-btn">Inquire Now</a>
    </div>
</section>

<script>
    // Animations Trigger
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.t-content, .stat-crystal, .media-item, .praise-card').forEach((el) => {
        el.style.opacity = '0'; el.style.transform = 'translateY(30px)'; el.style.transition = 'all 0.8s ease';
        observer.observe(el);
    });

    // Infinite Scroll Logic
    const gallery = document.getElementById('galleryScroll');
    if(gallery){
        let isPaused = false;
        const galleryContent = gallery.innerHTML;
        // Duplicate content for smooth loop
        gallery.innerHTML = galleryContent + galleryContent; 
        
        function autoScrollLoop() {
            if (!isPaused) {
                gallery.scrollLeft += 1; 
                // Reset smoothly when halfway
                if(gallery.scrollLeft >= (gallery.scrollWidth / 2)) {
                    gallery.scrollLeft = 0;
                }
            }
            requestAnimationFrame(autoScrollLoop);
        }
        autoScrollLoop();
        gallery.addEventListener('mouseenter', () => isPaused = true);
        gallery.addEventListener('mouseleave', () => isPaused = false);
    }

    function manualScroll(direction) {
        const amount = 350; 
        if (direction === 1) { gallery.scrollLeft += amount; } else { gallery.scrollLeft -= amount; }
    }

    // Lightbox Logic
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightbox-img');

    function openLightbox(element) {
        const img = element.querySelector('img');
        lightboxImg.src = img.src;
        lightbox.classList.add('active');
    }

    function viewImage(url) {
        lightboxImg.src = url;
        lightbox.classList.add('active');
    }

    function closeLightbox() {
        lightbox.classList.remove('active');
    }
</script>

<?php include 'footer.php'; ?>