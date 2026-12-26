<?php
// 1. Session Start (Agar pehle se start nahi hai to)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Security Check: Agar Admin Logged In nahi hai, to Login page par bhejo
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// 3. Database Connection (Global Include)
// Isse har admin page par DB connection available rahega
if (file_exists('./db.php')) {
    include './db.php';
}

// 4. Current Page Name (Active Menu Highlight ke liye)
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manya Admin Panel</title>

    <link rel="icon" type="image/png" href="../uploads/manyafav.png">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { 
            font-family: 'Montserrat', sans-serif; 
            background: #f4f4f4; 
            margin: 0; 
            display: flex; 
            min-height: 100vh; 
        }
        
        /* Sidebar Style */
        .sidebar { 
            width: 260px; 
            background: #1a1a1a; 
            color: #fff; 
            padding: 20px; 
            position: fixed; 
            height: 100%; 
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar h2 { 
            color: #d08cff; /* Theme Purple */
            text-align: center; 
            margin-bottom: 30px; 
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .sidebar a { 
            display: flex; 
            align-items: center;
            padding: 15px; 
            color: #ccc; 
            text-decoration: none; 
            margin-bottom: 8px; 
            border-radius: 8px; 
            transition: 0.3s; 
            font-size: 0.9rem;
            font-weight: 500;
        }

        .sidebar a:hover { 
            background: rgba(255,255,255,0.1); 
            color: #fff; 
            transform: translateX(5px);
        }

        /* Active Menu Item */
        .sidebar a.active { 
            background: linear-gradient(90deg, #7a1fa2, #d08cff); 
            color: #fff; 
            box-shadow: 0 4px 15px rgba(208, 140, 255, 0.3);
        }

        .sidebar i { 
            margin-right: 15px; 
            width: 20px; 
            text-align: center; 
        }
        
        /* Bottom Links (Website & Logout) */
        .sidebar-bottom {
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid #333;
        }

        .btn-logout {
            background: rgba(255, 0, 0, 0.1) !important;
            color: #ff6b6b !important;
            border: 1px solid rgba(255, 0, 0, 0.3);
        }
        .btn-logout:hover {
            background: #ff6b6b !important;
            color: #fff !important;
        }

        /* Main Content Area */
        .content { 
            margin-left: 300px; /* Sidebar Width + Extra Space */
            padding: 40px; 
            width: calc(100% - 300px);
        }

        /* Common Cards & Forms Styling */
        .card { 
            background: #fff; 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); 
            margin-bottom: 30px; 
        }

        h3 { 
            border-bottom: 2px solid #d08cff; 
            padding-bottom: 15px; 
            margin-top: 0; 
            color: #333;
        }
        
        input, textarea, select { 
            width: 100%; 
            padding: 12px; 
            margin: 10px 0 20px 0; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            box-sizing: border-box; 
            font-family: inherit;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #d08cff;
        }

        .btn-save { 
            background: #d08cff; 
            color: #fff; 
            border: none; 
            padding: 12px 25px; 
            cursor: pointer; 
            border-radius: 6px; 
            font-weight: bold; 
            transition: 0.3s;
        }
        .btn-save:hover { 
            background: #7a1fa2; 
            box-shadow: 0 4px 10px rgba(122, 31, 162, 0.3);
        }
        
        @media(max-width: 768px) {
            .sidebar { width: 70px; padding: 10px; }
            .sidebar h2, .sidebar span { display: none; }
            .sidebar i { margin-right: 0; font-size: 1.2rem; }
            .content { margin-left: 70px; width: calc(100% - 70px); padding: 20px; }
            .sidebar a { justify-content: center; padding: 15px 0; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Manya Admin</h2>
    
    <a href="resume.php" class="<?= ($current_page == 'resume.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-file-pdf"></i> <span>Resume Settings</span>
    </a>
    
    <a href="index.php" class="<?= ($current_page == 'index.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-home"></i> <span>Home Hero</span>
    </a>
    
    <a href="about.php" class="<?= ($current_page == 'about.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-user"></i> <span>About Us</span>
    </a>
    
    <a href="gallery.php" class="<?= ($current_page == 'gallery.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-images"></i> <span>Main Gallery</span>
    </a>
    
    <a href="achievements.php" class="<?= ($current_page == 'achievements.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-trophy"></i> <span>Achievements</span>
    </a>
    
    <a href="contact.php" class="<?= ($current_page == 'contact.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-envelope"></i> <span>Contact Info</span>
    </a>

    <div class="sidebar-bottom">
        <a href="../index.php" target="_blank" style="background: #333; color: #fff;">
            <i class="fa-solid fa-globe"></i> <span>View Website</span>
        </a>
        <a href="logout.php" class="btn-logout">
            <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
        </a>
    </div>
</div>
<div class="content">