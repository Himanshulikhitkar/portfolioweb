<?php
// 1. GLOBAL SETTINGS FETCH
// (Database connection is assumed to be included in the parent file like index.php)
if(isset($conn)) {
    $global_social = $conn->query("SELECT * FROM contact_settings WHERE id=1")->fetch_assoc();
} else {
    // Fallback if connection missing
    $global_social = [];
}

// 2. DEFINE VARIABLES (Safe Fallback)
$g_insta = $global_social['instagram'] ?? '#';
$g_fb    = $global_social['facebook'] ?? '#';
$g_yt    = $global_social['youtube'] ?? '#';
$g_link  = $global_social['linkedin'] ?? '#';
$g_phone = $global_social['phone'] ?? '';
$g_email = $global_social['email'] ?? '';
$g_addr  = $global_social['address'] ?? '';

// 3. CURRENT PAGE HIGHLIGHT
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manya Rajoriya Portfolio</title>
<link rel="icon" type="image/png" href="uploads/manyafav.png">

<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* ---------------- ROOT THEME ---------------- */
:root {
    --primary: #a020f0;
    --bg-dark: #050505;
    --text: #fff;
    --muted: #cfcfcf;
    --header-bg-scroll: rgba(5, 5, 5, 0.95);
    --font-head: 'Cinzel', serif;
    --transition: 0.4s ease;
}

/* RESET */
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }
html { scroll-behavior: smooth; }

/* BODY */
body { background: var(--bg-dark); color: var(--text); overflow-x: hidden; min-height: 200vh; }

/* ---------------- HEADER ---------------- */
header {
    position: fixed;
    top: 0; width: 100%;
    padding: 15px 5%;
    background: transparent;
    display: flex; 
    justify-content: space-between; 
    align-items: center;
    z-index: 1000;
    transition: all 0.4s ease;
    border-bottom: 1px solid transparent;
}

header.scrolled {
    background: var(--header-bg-scroll);
    backdrop-filter: blur(15px) saturate(180%);
    padding: 10px 5%;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
}

/* PROGRESS BAR */
.progress-container {
    position: absolute; bottom: 0; left: 0;
    width: 0%; height: 3px;
    background: var(--primary);
    box-shadow: 0 0 10px var(--primary);
    transition: width 0.1s linear;
    z-index: 1001;
}

/* LOGO */
.logo {
    font-family: var(--font-head); font-size: 24px; font-weight: 900;
    letter-spacing: 1px; text-transform: uppercase;
    display: flex; align-items: center; gap: 8px;
    cursor: pointer; transition: var(--transition);
    z-index: 1002;
    color: #fff; text-decoration: none;
}
.logo span { color: var(--primary); text-shadow: 0 0 15px rgba(160, 32, 240, 0.4); }

/* NAVIGATION */
nav ul { list-style: none; display: flex; gap: 30px; }
nav ul li a {
    text-decoration: none; color: var(--muted);
    font-weight: 600; letter-spacing: 1px; text-transform: uppercase;
    position: relative; padding: 6px 0; transition: 0.3s; font-size: 14px;
}

nav ul li a::after {
    content:''; position: absolute; left: 0; bottom: 0; width: 0%; height: 2px;
    background: var(--primary); transition: 0.3s cubic-bezier(0.25, 1, 0.5, 1);
}
nav ul li a:hover, nav ul li a.active { color: var(--text); }
nav ul li a:hover::after, nav ul li a.active::after { width: 100%; }

/* BUTTON */
.btn-contact {
    padding: 10px 24px; border: 2px solid var(--primary);
    color: #fff; background: transparent; border-radius: 50px;
    text-decoration: none; font-weight: 700; text-transform: uppercase;
    font-size: 13px; letter-spacing: 1px;
    transition: var(--transition);
}
.btn-contact:hover {
    background: var(--primary);
    box-shadow: 0 0 25px rgba(160, 32, 240, 0.6);
    transform: translateY(-2px);
}

/* HAMBURGER ICON */
.menu-toggle { 
    font-size: 26px; 
    cursor: pointer; 
    color: var(--text); 
    transition: 0.3s;
    z-index: 1002;
    padding: 10px;
}

/* ============================================== */
/* MOBILE RESPONSIVE CSS                         */
/* ============================================== */
.pc-only { display: block !important; }
.mobile-only { display: none !important; }

@media(max-width: 900px) {
    .pc-only { display: none !important; }
    .mobile-only { display: block !important; }

    header { padding: 15px 20px; } 
    header.scrolled { padding: 12px 20px; } 
    
    .menu-toggle { margin-left: auto; }

    /* MENU DRAWER */
    nav ul {
        position: fixed; top: 0; right: -100%;
        width: 100%; height: 100vh;
        background: rgba(0, 0, 0, 0.98);
        backdrop-filter: blur(10px);
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 30px;
        transition: right 0.4s cubic-bezier(0.77, 0, 0.175, 1);
        z-index: 9999; 
        padding-bottom: 50px;
    }
    
    nav ul.show { right: 0; }

    nav ul li a { 
        font-size: 22px; color: #fff; font-weight: 700;
        display: block; padding: 10px;
    }

    nav ul li .btn-contact {
        margin-top: 15px; display: inline-block;
        font-size: 16px; padding: 12px 35px;
    }
    
    /* CLOSE BUTTON */
    .close-item {
        position: absolute;
        top: 20px;
        right: 20px;
        list-style: none;
    }
    
    #closeMenuBtn {
        font-size: 35px;
        color: var(--muted);
        cursor: pointer;
        padding: 15px;
        transition: 0.3s;
        display: block;
    }
    
    #closeMenuBtn:hover {
        color: var(--primary);
        transform: rotate(90deg);
    }
}
</style>
</head>

<body>

<header id="mainHeader">
    <a href="index.php" class="logo">
        <i class="fa-solid fa-layer-group" style="color:var(--primary);"></i>
        Manya<span>.</span>
    </a>

    <nav>
        <ul id="mainMenu">
            <li class="mobile-only close-item">
                <i class="fa-solid fa-xmark" id="closeMenuBtn"></i>
            </li>

            <li><a href="index.php" class="<?= ($current_page=='index.php')?'active':'' ?>">Home</a></li>
            <li><a href="about.php" class="<?= ($current_page=='about.php')?'active':'' ?>">About Us</a></li>
            <li><a href="gallery.php" class="<?= ($current_page=='gallery.php')?'active':'' ?>">Gallery</a></li>
            <li><a href="resume.php" class="<?= ($current_page=='resume.php')?'active':'' ?>">Resume</a></li>
            <li><a href="achievements.php" class="<?= ($current_page=='achievements.php')?'active':'' ?>">Achievements</a></li>

            <li class="mobile-only">
                <a href="contact.php" class="btn-contact">Get in Touch</a>
            </li>
        </ul>
    </nav>

    <a href="contact.php" class="btn-contact pc-only">Get in Touch</a>

    <div class="menu-toggle mobile-only" id="menuToggle">
        <i class="fa-solid fa-bars"></i>
    </div>

    <div class="progress-container" id="progressBar"></div>
</header>

<script>
// ---------- 1. SCROLL EFFECT ----------
const header = document.getElementById("mainHeader");
const progressBar = document.getElementById("progressBar");

window.addEventListener("scroll", () => {
    let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    if (scrollTop > 50) header.classList.add("scrolled");
    else header.classList.remove("scrolled");

    let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
    let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    let scrolled = (winScroll / height) * 100;
    if(progressBar) progressBar.style.width = scrolled + "%";
});

// ---------- 2. MOBILE MENU LOGIC ----------
const menuBtn = document.getElementById("menuToggle");
const closeBtn = document.getElementById("closeMenuBtn");
const menu = document.getElementById("mainMenu");

if(menuBtn){
    menuBtn.addEventListener("click", () => {
        menu.classList.add("show");
    });
}

if(closeBtn){
    closeBtn.addEventListener("click", () => {
        menu.classList.remove("show");
    });
}

// Close menu when clicking any link
document.querySelectorAll("#mainMenu a").forEach(link => {
    link.addEventListener("click", () => {
        if (window.innerWidth < 900) {
            menu.classList.remove("show");
        }
    });
});
</script>