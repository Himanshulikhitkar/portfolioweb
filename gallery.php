<?php
// Ensure this is at the top of your file
include 'db.php'; 
include 'header.php'; 
// Fetch Hero Banner Data from ID 1
$heroQuery = $conn->query("SELECT * FROM hero_settings WHERE id=1");
$hero = $heroQuery->fetch_assoc();
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<style>
    /* --- BRAND COLORS --- */
    :root {
        --bg-dark: #050505;
        --card-radius: 15px;
        --primary-purple: #8E2DE2;       
        --secondary-purple: #4A00E0;     
        --text-white: #ffffff;
        --text-muted: #b3b3b3;
        --glow-color: rgba(142, 45, 226, 0.6);
    }

    body {
        background-color: var(--bg-dark);
        font-family: 'Montserrat', sans-serif;
        margin: 0; padding: 0;
        color: var(--text-white);
        overflow-x: hidden;
    }

    /* --- Hero Banner --- */
    .main-hero-banner {
    width: 100%;
    height: 60vh;
    position: relative;
    overflow: hidden;
    margin-bottom: 30px;
}

/* Container to control image properly */
.banner-container {
    position: relative;
    width: 100%;
    height: 100%;
}

/* Hero Image */
.banner-img {
    width: 100%;
    height: 100%;
    object-fit: cover;               /* Image fill properly */
    object-position: center center;  /* Image FIXED */
    filter: brightness(0.4);
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
}

/* Text Overlay */
.banner-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    color: #ffffff;
    z-index: 2;
    width: 85%;
    padding: 0 15px;
}

/* Heading */
.banner-text h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.2rem, 6vw, 5rem);
    text-transform: uppercase;
    margin: 0;
    background: linear-gradient(to right, #ffffff, #e0c3fc);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 0 30px rgba(255,255,255,0.3);
}

/* Subtitle */
.banner-text p {
    font-size: clamp(1rem, 2vw, 1.3rem);
    letter-spacing: 2px;
    margin-top: 12px;
    color: rgba(255,255,255,0.85);
}

/* Mobile Optimization */
@media (max-width: 768px) {
    .main-hero-banner {
        height: 50vh;
    }

    .banner-text {
        width: 95%;
    }

    .banner-text p {
        letter-spacing: 1px;
    }
}


    /* --- Controls & Tabs --- */
    .gallery-controls { display: flex; justify-content: center; gap: 20px; margin: 50px 0; }
    .tab-btn {
        background: transparent; 
        border: 2px solid var(--primary-purple);
        color: var(--text-white); 
        padding: 12px 45px; border-radius: 50px;
        font-size: 16px; cursor: pointer; text-transform: uppercase; font-weight: 700; transition: 0.3s;
        letter-spacing: 1px;
    }
    .tab-btn.active, .tab-btn:hover { 
        background: var(--primary-purple); 
        box-shadow: 0 0 25px var(--glow-color); 
    }

    /* --- Filter Section --- */
    .filter-section {
        background-color: var(--bg-dark); padding: 20px 20px 40px; text-align: center;
    }
    .filter-heading {
        font-family: 'Playfair Display', serif; font-size: 3rem; text-transform: uppercase;
        color: var(--primary-purple); margin-bottom: 15px; display: inline-block; letter-spacing: 2px;
        background: linear-gradient(to right, var(--primary-purple), #c471ed);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .heading-underline {
        width: 100px; height: 3px; 
        background: linear-gradient(90deg, transparent, var(--primary-purple), transparent);
        margin: 0 auto 40px auto; opacity: 0.8;
        box-shadow: 0 0 10px var(--glow-color);
    }
    .filter-buttons { display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; }
    
    .filter-btn {
        padding: 12px 35px; border-radius: 50px; font-size: 1rem; font-weight: 600; cursor: pointer;
        transition: all 0.3s ease; 
        border: 1px solid rgba(142, 45, 226, 0.4); 
        color: var(--text-white); background: rgba(255,255,255,0.05);
    }
    .filter-btn.active-filter {
        background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
        border-color: transparent; box-shadow: 0 0 20px var(--glow-color);
    }
    .filter-btn:hover { border-color: var(--primary-purple); background: rgba(142, 45, 226, 0.2); }

    /* --- GRID SYSTEM --- */
    .creative-gallery { padding: 0 40px 80px; min-height: 100vh; }
    .gallery-container { max-width: 1400px; margin: 0 auto; }
    
    .gallery-grid {
        display: grid;
        /* Strictly 3 Columns */
        grid-template-columns: repeat(3, 1fr); 
        column-gap: 30px; 
        /* Increased row gap to accommodate the shift without overlap */
        row-gap: 100px; 
        /* Padding top to allow the first center item to move up without cutting off */
        padding-top: 80px; 
        width: 100%;
        transition: all 0.3s ease;
    }

    /* --- CARD STYLING --- */
    .gallery-card {
        position: relative; 
        border-radius: var(--card-radius); 
        overflow: hidden; 
        cursor: zoom-in;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
        transition: transform 0.5s cubic-bezier(0.25, 1, 0.5, 1), box-shadow 0.4s ease; /* Smooth movement */
        background: #111;
        width: 100%;
        height: 550px;
        display: block; /* Default display */
    }

    .gallery-card img, .gallery-card video { 
        width: 100%; height: 100%; 
        object-fit: cover; object-position: center;
        display: block; transition: transform 0.6s ease; 
    }

    /* --- CLASS FOR HIDDEN ITEMS --- */
    /* We use !important to override any other display rules */
    .gallery-card.hidden {
        display: none !important;
    }

    /* --- CENTER SHIFT CLASS (Applied via JS) --- */
    /* Only on Desktop */
    @media (min-width: 1024px) {
        .gallery-card.shift-up {
            transform: translateY(-80px); /* Move UP by 80px */
            border: 1px solid rgba(142, 45, 226, 0.3); /* Subtle highlight */
            z-index: 5;
        }

        /* Hover Effects */
        .gallery-card:hover {
            z-index: 10;
            box-shadow: 0 20px 50px rgba(142, 45, 226, 0.3), 0 0 20px var(--glow-color);
            border-color: var(--primary-purple);
        }

        /* Hover specific to Shifted items (Maintain height + lift) */
        .gallery-card.shift-up:hover {
            transform: translateY(-90px);
        }
        
        /* Hover specific to Normal items */
        .gallery-card:not(.shift-up):hover {
            transform: translateY(-10px);
        }
    }

    .gallery-card:hover img, .gallery-card:hover video { transform: scale(1.05); }
    
    .image-overlay {
        position: absolute; bottom: 0; left: 0; width: 100%; padding: 20px;
        background: linear-gradient(to top, rgba(0,0,0,0.95), transparent); color: white;
        transform: translateY(100%); transition: 0.4s ease;
        text-align: left; box-sizing: border-box;
    }
    .gallery-card:hover .image-overlay { transform: translateY(0); }
    .image-overlay h3 { 
        font-family: 'Playfair Display', serif; color: var(--primary-purple);
        margin: 0 0 5px 0; font-size: 1.3rem; letter-spacing: 1px;
    }
    .image-overlay p { color: #ccc; font-size: 0.9rem; margin: 0; }
    
    .play-icon {
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
        font-size: 40px; color: #fff; pointer-events: none;
        background: rgba(142, 45, 226, 0.8); width: 60px; height: 60px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 0 20px var(--glow-color); opacity: 0.8; transition: 0.3s;
        backdrop-filter: blur(5px);
    }
    .gallery-card:hover .play-icon { opacity: 1; transform: translate(-50%, -50%) scale(1.1); }

    /* --- Lightbox --- */
    .lightbox {
        display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%;
        background-color: rgba(0, 0, 0, 0.95); backdrop-filter: blur(5px);
        justify-content: center; align-items: center;
    }
    .lightbox-content img, .lightbox-content video {
        max-width: 90vw; max-height: 85vh; border-radius: 15px;
        box-shadow: 0 0 50px var(--glow-color); border: 1px solid var(--primary-purple);
        object-fit: contain;
    }
    .close-btn {
        position: absolute; top: 30px; right: 40px; color: #fff; font-size: 50px; cursor: pointer; transition: 0.3s; z-index: 10000;
    }
    .close-btn:hover { transform: rotate(90deg); color: var(--primary-purple); }

    /* --- RESPONSIVE RESET --- */
    @media (max-width: 1024px) {
        .gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 20px; row-gap: 20px; padding-top: 0; }
        .gallery-card { height: 300px; }
        /* JS logic will check window width, but CSS prevents display issues too */
    }

    @media (max-width: 768px) {
        .creative-gallery { padding: 0 20px 50px; }
        .gallery-grid { grid-template-columns: 1fr; gap: 20px; row-gap: 20px; padding-top: 0; }
        .gallery-card { height: 280px; }
    }
</style>

<section class="main-hero-banner">
    <div class="banner-container">
        <img 
            src="<?php echo $hero['hero_image']; ?>" 
            alt="<?php echo $hero['hero_title']; ?>" 
            class="banner-img"
        >

        <div class="banner-text">
            <h1><?php echo $hero['hero_title']; ?></h1>
            <p><?php echo $hero['hero_subtitle']; ?></p>
        </div>
    </div>
</section>

<div class="gallery-controls">
    <button class="tab-btn active" onclick="switchTab('images')" id="tab-img"><i class="fa-regular fa-image"></i> Stills</button>
    <button class="tab-btn" onclick="switchTab('videos')" id="tab-vid"><i class="fa-solid fa-play"></i> Motion</button>
</div>

<?php
// Function to fetch all items for a type
function getGalleryItems($conn, $type) {
    $items = [];
    $sql = "SELECT * FROM gallery_items WHERE type='$type' ORDER BY id DESC"; 
    $result = $conn->query($sql);
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
    return $items;
}

$imgItems = getGalleryItems($conn, 'img');
$vidItems = getGalleryItems($conn, 'vid');
?>

<section class="creative-gallery" id="image-gallery-section">
    <div class="gallery-container">
        <section class="filter-section">
            <h2 class="filter-heading">Visual Gallery</h2>
            <div class="heading-underline"></div>
            <div class="filter-buttons" id="img-filters">
                <button class="filter-btn active-filter" onclick="filterGallery('all', 'img', this)">All</button>
                <button class="filter-btn" onclick="filterGallery('editorial', 'img', this)">Editorial</button>
                <button class="filter-btn" onclick="filterGallery('performance', 'img', this)">Live Performance</button>
                <button class="filter-btn" onclick="filterGallery('concept', 'img', this)">Concept Art</button>
                <button class="filter-btn" onclick="filterGallery('commercial', 'img', this)">Brand Shoots</button>
            </div>
        </section>

        <div class="gallery-grid" id="img-grid">
            <?php if(!empty($imgItems)): foreach($imgItems as $item): ?>
                <div class="gallery-card img-item" data-category="<?php echo $item['category']; ?>" onclick="openLightbox('img', '<?php echo $item['file_path']; ?>')">
                    <img src="<?php echo $item['file_path']; ?>" alt="<?php echo $item['title']; ?>">
                    <div class="image-overlay"><h3><?php echo $item['title']; ?></h3><p><?php echo $item['subtitle']; ?></p></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<section class="creative-gallery video-section" id="video-gallery-section" style="display: none;">
    <div class="gallery-container">
        <section class="filter-section">
            <h2 class="filter-heading">Motion Art</h2>
            <div class="heading-underline"></div>
            <div class="filter-buttons" id="vid-filters">
                <button class="filter-btn active-filter" onclick="filterGallery('all', 'vid', this)">All</button>
                <button class="filter-btn" onclick="filterGallery('commercial', 'vid', this)">Commercials</button>
                <button class="filter-btn" onclick="filterGallery('concept', 'vid', this)">Music Videos</button>
                <button class="filter-btn" onclick="filterGallery('social', 'vid', this)">Social Art</button>
            </div>
        </section>

        <div class="gallery-grid" id="vid-grid">
            <?php if(!empty($vidItems)): foreach($vidItems as $item): ?>
                <div class="gallery-card video-card vid-item" data-category="<?php echo $item['category']; ?>" onclick="openLightbox('vid', '<?php echo $item['file_path']; ?>')">
                    <video src="<?php echo $item['file_path']; ?>" autoplay loop muted playsinline></video>
                    <div class="image-overlay"><h3><?php echo $item['title']; ?></h3><p><?php echo $item['subtitle']; ?></p></div>
                    <div class="play-icon"><i class="fa-solid fa-play"></i></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<div id="lightbox-modal" class="lightbox" onclick="closeLightbox()">
    <span class="close-btn">&times;</span>
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <img id="lightbox-img" src="" alt="Full Screen">
        <video id="lightbox-vid" controls style="display:none;"></video>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
    // --- MAIN JAVASCRIPT LOGIC ---

    // 1. Initial Load
    document.addEventListener("DOMContentLoaded", function() {
        updateLayout('img-grid');
        updateLayout('vid-grid');

        // Check for URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab === 'videos') {
            switchTab('videos');
        } else {
            switchTab('images');
        }
    });

    // 2. Tab Switching
    function switchTab(tabName) {
        const imgSection = document.getElementById('image-gallery-section');
        const vidSection = document.getElementById('video-gallery-section');
        const imgBtn = document.getElementById('tab-img');
        const vidBtn = document.getElementById('tab-vid');

        if (tabName === 'images') {
            imgSection.style.display = 'block'; vidSection.style.display = 'none';
            imgBtn.classList.add('active'); vidBtn.classList.remove('active');
            updateLayout('img-grid'); // Force layout update
        } else {
            imgSection.style.display = 'none'; vidSection.style.display = 'block';
            imgBtn.classList.remove('active'); vidBtn.classList.add('active');
            updateLayout('vid-grid'); // Force layout update
        }
    }

    // 3. Filter Function
    function filterGallery(category, type, btnElement) {
        let containerId = (type === 'img') ? 'img-filters' : 'vid-filters';
        let gridId = (type === 'img') ? 'img-grid' : 'vid-grid';
        let itemClass = (type === 'img') ? '.img-item' : '.vid-item';

        // Update Buttons
        let buttons = document.querySelectorAll(`#${containerId} .filter-btn`);
        buttons.forEach(btn => btn.classList.remove('active-filter'));
        btnElement.classList.add('active-filter');

        // Toggle Items
        let items = document.querySelectorAll(itemClass);
        items.forEach(item => {
            let itemCategory = item.getAttribute('data-category');
            
            // Remove shift class BEFORE changing display
            item.classList.remove('shift-up');

            if (category === 'all' || itemCategory === category) {
                item.classList.remove('hidden');
            } else {
                item.classList.add('hidden');
            }
        });

        // RE-CALCULATE LAYOUT
        updateLayout(gridId);
    }

    // 4. THE CORE LOGIC: Dynamic Layout Calculation
    function updateLayout(gridId) {
        const grid = document.getElementById(gridId);
        if (!grid) return;

        // Get all visible children only
        // We use !classList.contains('hidden') because CSS display:none might be delayed by animations
        const visibleCards = Array.from(grid.children).filter(card => !card.classList.contains('hidden'));

        // Apply shift to every 2nd card (Index: 1, 4, 7, 10...)
        visibleCards.forEach((card, index) => {
            // Formula: If index divided by 3 has a remainder of 1, it's the middle column.
            if (index % 3 === 1) {
                card.classList.add('shift-up');
            } else {
                card.classList.remove('shift-up');
            }
        });
    }

    // 5. Lightbox Logic
    const lightbox = document.getElementById('lightbox-modal');
    const lbImg = document.getElementById('lightbox-img');
    const lbVid = document.getElementById('lightbox-vid');
    function openLightbox(type, src) {
        lightbox.style.display = "flex"; document.body.style.overflow = "hidden";
        if (type === 'img') {
            lbImg.style.display = "block"; lbVid.style.display = "none";
            lbVid.pause(); lbImg.src = src;
        } else if (type === 'vid') {
            lbImg.style.display = "none"; lbVid.style.display = "block";
            lbVid.src = src; lbVid.play();
        }
    }
    function closeLightbox() {
        lightbox.style.display = "none"; document.body.style.overflow = "auto";
        lbVid.pause(); lbVid.src = "";
    }
</script>