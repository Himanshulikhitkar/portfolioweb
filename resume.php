<?php 
// 1. Database Connection
if (file_exists('db.php')) { include 'db.php'; }
else { 
    $conn = new mysqli("localhost", "root", "", "manya_portfolio"); 
}

include 'header.php'; 

// =========================================================
// 2. DYNAMIC DATA FETCHING (UPDATED)
// =========================================================

// A. Fetch Physical Stats from Database
$physical_stats = [];
$stat_res = $conn->query("SELECT * FROM resume_physical_stats");
if ($stat_res) {
    while($row = $stat_res->fetch_assoc()){
        // Database se data lekar array banaya ja raha hai
        // Format: ['Age' => '29', 'Height' => '6.0 ft' ...]
        $physical_stats[$row['label']] = $row['value'];
    }
}
// Fallback: Agar database khali ho toh ye dikhega
if (empty($physical_stats)) {
    $physical_stats = ['Status' => 'No Data Found (Add from Admin)'];
}

// B. Fetch Languages from Database
$languages = [];
$lang_res = $conn->query("SELECT * FROM resume_languages");
if ($lang_res) {
    while($row = $lang_res->fetch_assoc()){
        // Format: ['Hindi' => 'Fluent', 'English' => 'Basic' ...]
        $languages[$row['language']] = $row['proficiency'];
    }
}
// Fallback
if (empty($languages)) {
    $languages = ['Languages' => 'Not listed'];
}

// Helper Function
function getSet($conn, $key) {
    $res = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = '$key'");
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : '';
}

// General Data Fetching Function
function fetchData($conn, $table) {
    $data = [];
    $res = $conn->query("SELECT * FROM $table");
    if($res) {
        while($row = $res->fetch_assoc()) { $data[] = $row; }
    }
    return $data;
}

// --- Fetching Other Data ---
$stats_data = fetchData($conn, 'resume_stats');
$skills_data = fetchData($conn, 'resume_skills');
$timeline_data = fetchData($conn, 'resume_timeline');
$gallery_data = fetchData($conn, 'resume_gallery'); 
$awards_data = fetchData($conn, 'resume_awards');
$repertoire_data = fetchData($conn, 'mosaic'); // Dance Names for PDF

$res = $conn->query("SELECT * FROM contact_settings WHERE id=1");
$settings = ($res->num_rows > 0) ? $res->fetch_assoc() : [
    'phone'=>'', 'email'=>'', 'address'=>'', 
    'instagram'=>'', 'youtube'=>'', 'facebook'=>'', 'whatsapp'=>''
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume - <?= getSet($conn, 'hero_title') ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Manrope:wght@200;400;600&family=Italiana&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        :root {
            --theme-color: #d08cff;
            --theme-dim: #7a1fa2;
            --black: #050208;
            --dark-grey: #120c16;
            --text-main: #e0e0e0;
            --text-muted: #9b8da0;
            --font-title: 'Cinzel Decorative', cursive;
            --font-body: 'Manrope', sans-serif;
            --font-elegant: 'Italiana', serif;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--black);
            font-family: var(--font-body);
            color: var(--text-main);
            margin: 0; padding: 0;
            overflow-x: hidden;
        }

        /* ---------------- HERO ---------------- */
        .hero-wrapper {
            height: 100vh; display: flex; align-items: center; position: relative; overflow: hidden;
        }
        .hero-bg-img {
            position: absolute; top: 0; right: 0; width: 60%; height: 100%;
            background: url('<?= getSet($conn, 'resume_hero_bg') ?>') no-repeat center/cover;
            mask-image: linear-gradient(to right, transparent 0%, var(--black) 50%);
            -webkit-mask-image: linear-gradient(to right, transparent 0%, var(--black) 50%);
            filter: grayscale(100%) contrast(1.2) sepia(20%) hue-rotate(220deg);
            transition: 1s; z-index: 0;
        }
        .hero-wrapper:hover .hero-bg-img { filter: grayscale(0%) contrast(1); }
        .hero-content { width: 50%; padding-left: 8%; position: relative; z-index: 2; }
        .hero-subtitle {
            font-family: var(--font-body); letter-spacing: 5px; text-transform: uppercase;
            color: var(--theme-color); font-size: 0.9rem; margin-bottom: 20px; display: block;
            opacity: 0; animation: fadeUp 1s ease forwards 0.5s;
        }
        .hero-title {
            font-family: var(--font-title); font-size: 6rem; line-height: 0.9; color: #fff;
            margin: 0; opacity: 0; animation: fadeUp 1s ease forwards 0.8s;
            text-shadow: 0 0 20px rgba(122, 31, 162, 0.3);
        }
        .hero-role {
            font-family: var(--font-elegant); font-size: 2rem; color: #888; margin-top: 10px;
            opacity: 0; animation: fadeUp 1s ease forwards 1s;
        }
        .hero-actions { margin-top: 40px; display: flex; gap: 20px; opacity: 0; animation: fadeUp 1s ease forwards 1.2s; }
        
        .btn-theme {
            padding: 15px 40px; background: transparent; border: 1px solid var(--theme-color);
            color: var(--theme-color); font-family: var(--font-body); text-transform: uppercase;
            letter-spacing: 2px; font-size: 0.8rem; transition: 0.4s; position: relative; overflow: hidden;
            text-decoration: none; display: inline-block; cursor: pointer;
        }
        .btn-theme::before {
            content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
            background: var(--theme-color); transition: 0.4s; z-index: -1;
        }
        .btn-theme:hover::before { left: 0; }
        .btn-theme:hover { color: #000; box-shadow: 0 0 20px var(--theme-color); }

        /* ---------------- STATS STRIP ---------------- */
        .stats-strip {
            background: var(--dark-grey); border-top: 1px solid #333; border-bottom: 1px solid #333;
            padding: 40px 0; display: flex; justify-content: space-around; flex-wrap: wrap;
            position: relative; z-index: 5; margin-top: -50px; width: 90%; margin-left: 5%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .stat-item { text-align: center; padding: 0 20px; }
        .stat-val { font-family: var(--font-title); font-size: 1.5rem; color: #fff; display: block; }
        .stat-label { font-size: 0.75rem; color: var(--theme-color); }

        /* ---------------- SECTION ---------------- */
        .section-padding { padding: 40px 8%; }
        .section-title {
            font-family: var(--font-title); font-size: 3.5rem; text-align: center; margin-bottom: 60px;
            color: transparent; -webkit-text-stroke: 1px rgba(255,255,255,0.2);
        }
        .section-title span { color: var(--theme-color); -webkit-text-stroke: 0; }

        /* ---------------- SKILLS ---------------- */
        .skills-masonry { display: flex; flex-wrap: wrap; justify-content: center; gap: 30px; }
        .art-card {
            width: 250px; height: 250px; border: 1px solid rgba(255,255,255,0.1);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            transition: 0.5s; position: relative;
        }
        .art-card::after {
            content: ''; position: absolute; inset: 10px; border: 1px solid var(--theme-color);
            opacity: 0; transition: 0.5s; transform: scale(0.9);
        }
        .art-card:hover { background: #1a0f20; transform: translateY(-10px); border-color: var(--theme-dim); }
        .art-card:hover::after { opacity: 1; transform: scale(1); }
        .art-icon { font-size: 2.5rem; color: var(--theme-color); margin-bottom: 20px; }
        .art-name { font-family: var(--font-elegant); font-size: 1.5rem; color: #fff; }
        .art-desc { font-size: 0.8rem; color: var(--text-muted); }

        /* ---------------- TIMELINE ---------------- */
        .timeline-container { max-width: 1000px; margin: 0 auto; position: relative; }
        .timeline-line {
            position: absolute; left: 50%; top: 0; width: 1px; height: 100%;
            background: linear-gradient(to bottom, transparent, var(--theme-color), transparent);
        }
        .path-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 60px; }
        .path-row.reverse { flex-direction: row-reverse; }
        .path-content {
            width: 45%; background: var(--dark-grey); padding: 30px;
            border-left: 3px solid var(--theme-color); transition: 0.3s; position: relative;
        }
        .path-row.reverse .path-content { border-left: none; border-right: 3px solid var(--theme-color); text-align: right; }
        .path-content:hover { transform: scale(1.02); background: #1f1426; }
        .path-year {
            font-size: 3rem; color: rgba(255,255,255,0.05); position: absolute;
            top: 10px; right: 20px; font-family: var(--font-title);
        }
        .path-row.reverse .path-year { left: 20px; right: auto; }
        .path-title { font-size: 1.3rem; color: #fff; }
        .path-inst { color: var(--theme-color); font-size: 0.9rem; }
        .path-desc { color: var(--text-muted); }

        /* ---------------- GALLERY ---------------- */
        .gallery-strip { display: grid; grid-template-columns: repeat(4, 1fr); height: 400px; width: 100%; }
        .gallery-item { position: relative; height: 100%; overflow: hidden; filter: grayscale(100%); transition: 0.5s; }
        .gallery-item:hover { filter: grayscale(0%); }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: 0.7s; }
        .gallery-item:hover img { transform: scale(1.1); }
        .gallery-overlay {
            position: absolute; bottom: 0; left: 0; width: 100%; padding: 20px;
            background: linear-gradient(to top, var(--black), transparent);
            opacity: 0; transition: 0.3s;
        }
        .gallery-item:hover .gallery-overlay { opacity: 1; }

        /* ---------------- FOOTER ---------------- */
        .footer-awards {
            text-align: center; padding: 60px 0; border-top: 1px solid #222;
            background-color: #0b050f;
        }
        .award-list { display: flex; justify-content: center; gap: 40px; flex-wrap: wrap; margin-top: 40px; margin-bottom: 50px; }
        .award-badge {
            border: 1px solid #333; padding: 20px 40px; border-radius: 50px;
            transition: 0.3s; display: flex; align-items: center; gap: 10px;
        }
        .award-badge i { color: var(--theme-color); }
        .award-badge:hover { border-color: var(--theme-color); background: rgba(208, 140, 255, 0.05); }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .hero-bg-img { width: 100%; opacity: 0.3; mask-image: none; }
            .hero-content { width: 100%; padding: 20px; text-align: center; }
            .hero-title { font-size: 3.5rem; }
            .hero-actions { justify-content: center; }
            .timeline-line { left: 0; }
            .path-row, .path-row.reverse {
                flex-direction: column; align-items: flex-start;
                margin-left: 20px; border-left: 1px solid #333; padding-left: 20px;
            }
            .path-content { width: 100%; border: none; padding: 0; margin-bottom: 30px; text-align: left !important; }
            .gallery-strip { grid-template-columns: 1fr; height: auto; }
        }
    </style>
</head>
<body>

    <div class="hero-wrapper">
        <div class="hero-content">
            <span class="hero-subtitle"><?= getSet($conn, 'resume_hero_subtitle') ?></span>
            <h1 class="hero-title"><?= getSet($conn, 'resume_hero_title') ?></h1>
            <div class="hero-role"><?= getSet($conn, 'resume_hero_role') ?></div>
            <div class="hero-actions">
                <a href="contact.php" class="btn-theme">Collaborate</a>
                <button id="downloadPdfBtn" class="btn-theme" style="border-color:#fff; color:#fff;">Download Resume</button>
            </div>
        </div>
        <div class="hero-bg-img"></div>
    </div>

    <div class="stats-strip">
        <?php foreach($stats_data as $row){ ?>
        <div class="stat-item"><span class="stat-val"><?= $row['value'] ?></span><span class="stat-label"><?= $row['label'] ?></span></div>
        <?php } ?>
    </div>

    <div class="section-padding">
        <div style="max-width: 800px; margin: 0 auto; text-align: center;">
            <i class="fa-solid fa-quote-left" style="color:var(--theme-color); font-size: 2rem;"></i>
            <p style="font-family: var(--font-elegant); font-size: 1.8rem; color: #ddd;">
                "<?= getSet($conn, 'resume_bio_quote') ?>"
            </p>
            <p style="color: var(--text-muted); margin-top: 30px; line-height: 1.8;">
                <?= getSet($conn, 'resume_bio_desc') ?>
            </p>
        </div>
    </div>

    <div class="section-padding" style="background: #0f0814;">
        <h2 class="section-title">Artistic <span>Focus</span></h2>
        <div class="skills-masonry">
            <?php foreach($skills_data as $row){ ?>
            <div class="art-card">
                <i class="art-icon <?= $row['icon'] ?>"></i>
                <span class="art-name"><?= $row['name'] ?></span>
                <span class="art-desc"><?= $row['description'] ?></span>
            </div>
            <?php } ?>
        </div>
    </div>

    <div class="section-padding">
        <h2 class="section-title">Artistic <span>Journey</span></h2>
        <div class="timeline-container">
            <div class="timeline-line"></div>
            <?php 
            $counter = 0;
            foreach($timeline_data as $row){ 
                $class = ($counter % 2 != 0) ? 'reverse' : ''; 
            ?>
            <div class="path-row <?= $class ?>">
                <div class="path-content">
                    <span class="path-year"><?= $row['year'] ?></span>
                    <h3 class="path-title"><?= $row['title'] ?></h3>
                    <span class="path-inst"><?= $row['subtitle'] ?></span>
                    <p class="path-desc"><?= $row['description'] ?></p>
                </div>
                <div style="width:45%;"></div>
            </div>
            <?php $counter++; } ?>
        </div>
    </div>

    <div id="work">
        <div class="gallery-strip">
            <?php foreach($gallery_data as $row){ ?>
            <div class="gallery-item">
                <img src="<?= $row['image_path'] ?>">
                <div class="gallery-overlay"><h4 style="color:#fff;"><?= $row['title'] ?></h4></div>
            </div>
            <?php } ?>
        </div>
    </div>

    <div class="footer-awards">
        <h3 style="font-size:2rem;color:#fff;font-family:var(--font-title);">Recognition</h3>
        <div class="award-list">
            <?php foreach($awards_data as $row){ ?>
            <div class="award-badge"><i class="<?= $row['icon'] ?>"></i> <?= $row['text'] ?></div>
            <?php } ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>


    <div id="pdf-hidden-template" style="position: absolute; top: -10000px; left: -10000px; width: 900px;">
        <style>
            #pdf-content { font-family: 'Manrope', sans-serif; background-color: #120c16; color: #f5f5f5; line-height: 1.5; padding: 40px; width: 100%; }
            #pdf-content * { box-sizing: border-box; }
            
            #pdf-content .pdf-header {
                background: linear-gradient(135deg, #050208 0%, #1a0f20 100%); padding-bottom: 20px; 
                border-bottom: 2px solid rgba(208, 140, 255, 0.4); display: flex; align-items: center; gap: 30px;
            }
            #pdf-content .pdf-photo {
                width: 140px; height: 140px; border-radius: 10px; border: 3px solid #d08cff; object-fit: cover;
            }
            #pdf-content .pdf-name {
                font-family: 'Cinzel Decorative', serif; font-size: 2.5rem; color: #d08cff; 
                text-transform: uppercase; margin: 0; line-height: 1;
            }
            #pdf-content .pdf-role { font-family: 'Italiana', serif; color: #ccc; font-size: 1.1rem; margin-bottom: 15px; margin-top:5px; }
            #pdf-content .pdf-contact {
                display: grid; grid-template-columns: 1fr 1fr; gap: 5px 20px; font-size: 0.85rem; color: #aaa;
            }
            #pdf-content .pdf-contact i { color: #d08cff; width: 20px; }
            
            #pdf-content .pdf-body { display: flex; margin-top: 30px; gap: 30px; }
            #pdf-content .pdf-sidebar { width: 32%; }
            #pdf-content .pdf-main { width: 68%; }

            #pdf-content .pdf-title {
                font-family: 'Cinzel Decorative', serif; font-size: 1.2rem; color: #d08cff;
                border-bottom: 1px solid rgba(208, 140, 255, 0.4); padding-bottom: 5px; margin-bottom: 15px;
            }

            /* Physical Stats & Languages */
            #pdf-content .pdf-stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px; }
            #pdf-content .pdf-stat-cell {
                font-size: 0.8rem; border-bottom: 1px solid #333; padding-bottom: 3px; display:flex; justify-content: space-between;
            }
            #pdf-content .pdf-stat-key { color: #888; }
            #pdf-content .pdf-stat-val { color: #d08cff; font-weight: 600; }
            #pdf-content .pdf-lang-row {
                display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.85rem; border-bottom: 1px solid #222; padding-bottom: 4px;
            }

            /* Skills */
            #pdf-content .pdf-pill {
                background: rgba(208, 140, 255, 0.1); color: #d08cff; font-size: 0.75rem; 
                padding: 3px 8px; border-radius: 4px; display: inline-block; margin: 2px;
                border: 1px solid rgba(208, 140, 255, 0.2);
            }

            /* Experience */
            #pdf-content .pdf-exp-item { margin-bottom: 20px; padding-left: 15px; border-left: 2px solid #d08cff; }
            #pdf-content .pdf-exp-role { font-size: 1rem; font-weight: 600; color: #fff; }
            #pdf-content .pdf-exp-meta { font-size: 0.8rem; color: #d08cff; margin-bottom: 5px; }
            #pdf-content .pdf-exp-desc { font-size: 0.85rem; color: #bbb; text-align: justify; }

            /* REPERTOIRE (DANCE NAMES FROM ADMIN) */
            #pdf-content .pdf-rep-grid {
                display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;
            }
            #pdf-content .pdf-rep-card {
                background: rgba(255,255,255,0.03); border-left: 3px solid #d08cff; padding: 8px 12px;
            }
            #pdf-content .pdf-rep-title { font-size: 0.9rem; font-weight: bold; color: #fff; }
            #pdf-content .pdf-rep-cat { font-size: 0.75rem; color: #d08cff; margin-top: 2px; font-style: italic; }
        </style>

        <div id="pdf-content">
            <div class="pdf-header">
                <?php $p_img = getSet($conn, 'resume_photo'); if(!$p_img) $p_img = getSet($conn, 'resume_hero_bg'); ?>
                <img src="<?= $p_img ?>" class="pdf-photo">
                
                <div style="flex:1;">
                    <h1 class="pdf-name"><?= getSet($conn, 'resume_hero_title') ?></h1>
                    <div class="pdf-role"><?= getSet($conn, 'resume_hero_role') ?></div>
                    <div class="pdf-contact">
                        <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($settings['phone']); ?></div>
                        <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($settings['email']); ?></div>
                        <div><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($settings['address']); ?></div>
                        <div><i class="fab fa-instagram"></i> <?php echo htmlspecialchars($settings['instagram']); ?></div>
                    </div>
                </div>
            </div>

            <div class="pdf-body">
                <div class="pdf-sidebar">
                    <div class="pdf-title">Physical Stats</div>
                    <div class="pdf-stat-grid">
                        <?php foreach($physical_stats as $key => $val){ ?>
                        <div class="pdf-stat-cell" style="<?= ($key == 'Physique') ? 'grid-column: span 2;' : '' ?>">
                            <span class="pdf-stat-key"><?= $key ?></span>
                            <span class="pdf-stat-val"><?= $val ?></span>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="pdf-title">Languages</div>
                    <?php foreach($languages as $lang => $level){ ?>
                    <div class="pdf-lang-row">
                        <span style="color:#eee;"><?= $lang ?></span>
                        <span style="color:#d08cff; font-size:0.75rem;"><?= $level ?></span>
                    </div>
                    <?php } ?>
                    <br>

                    <div class="pdf-title">Skills</div>
                    <div>
                        <?php foreach($skills_data as $row){ ?>
                        <span class="pdf-pill"><?= $row['name'] ?></span>
                        <?php } ?>
                    </div>
                    
                    <br>
                    <div class="pdf-title">Recognition</div>
                    <?php foreach($awards_data as $row){ ?>
                    <div style="font-size:0.8rem; margin-bottom:5px; color:#ccc;">
                        <i class="<?= $row['icon'] ?>" style="color:#d08cff"></i> <?= $row['text'] ?>
                    </div>
                    <?php } ?>
                </div>

                <div class="pdf-main">
                    <div class="pdf-title">Summary</div>
                    <p style="font-size:0.9rem; color:#ccc; margin-bottom:20px;">
                        <?= getSet($conn, 'resume_bio_desc') ?>
                    </p>

                    <div class="pdf-title">Experience</div>
                    <?php foreach($timeline_data as $row){ ?>
                    <div class="pdf-exp-item">
                        <div class="pdf-exp-role"><?= $row['title'] ?></div>
                        <div class="pdf-exp-meta"><?= $row['year'] ?> | <?= $row['subtitle'] ?></div>
                        <div class="pdf-exp-desc"><?= $row['description'] ?></div>
                    </div>
                    <?php } ?>

                    <div class="pdf-title">Dance Repertoire</div>
                    <div class="pdf-rep-grid">
                        <?php foreach($repertoire_data as $row){ ?>
                        <div class="pdf-rep-card">
                            <div class="pdf-rep-title"><?= $row['title'] ?></div>
                            <div class="pdf-rep-cat"><?= $row['category'] ?></div>
                        </div>
                        <?php } ?>
                    </div>
                    
                </div>
            </div>
            
            <div style="text-align:center; font-size:0.7rem; color:#555; margin-top:30px; border-top:1px solid #333; padding-top:10px;">
                © 2025 <?= getSet($conn, 'hero_title') ?>.
            </div>
        </div>
    </div>

    <script>
    document.getElementById('downloadPdfBtn').addEventListener('click', function(e) {
        e.preventDefault();
        const btn = this;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        
        const element = document.getElementById('pdf-content');
        const width = element.offsetWidth;
        const height = element.scrollHeight; 

        const opt = {
            margin:       0,
            filename:     'Resume_<?= str_replace(" ", "_", getSet($conn, "resume_hero_title")) ?>.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, scrollY: 0 },
            jsPDF:        { unit: 'px', format: [width, height], orientation: 'portrait' }
        };

        html2pdf().set(opt).from(element).save().then(function(){
            btn.innerHTML = originalText;
        });
    });
    </script>

</body>
</html>