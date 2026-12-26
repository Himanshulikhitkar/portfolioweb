<?php
session_start();
include '../db.php'; // Database Connection

// =========================================================
// 1. AUTO-FIX DATABASE ISSUE (Password Reset Logic)
// =========================================================
// $fix_sql = "SELECT * FROM admin_users WHERE email='admin@manya.com'";
// $fix_res = $conn->query($fix_sql);

// if ($fix_res->num_rows > 0) {
//     $fix_row = $fix_res->fetch_assoc();
//     // Agar purana dummy password hai to update karo
//     if ($fix_row['password'] === '$2y$10$YourHashedPasswordHereOrUseCodeBelow') {
//         $real_hash = password_hash('admin123', PASSWORD_DEFAULT);
//         $conn->query("UPDATE admin_users SET password='$real_hash' WHERE email='admin@manya.com'");
//     }
// } else {
//     // Agar user nahi hai to create karo
//     $real_hash = password_hash('admin123', PASSWORD_DEFAULT);
//     $conn->query("INSERT INTO admin_users (email, password) VALUES ('admin@manya.com', '$real_hash')");
// }

// =========================================================
// 2. SECURITY CONFIGURATION
// =========================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg = '';
$msg_type = ''; 

// =========================================================
// 3. HANDLE LOGIN ONLY
// =========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $msg = "Security Alert: Invalid CSRF Token!";
        $msg_type = 'error';
    } 
    else {
        // A. LOGIN LOGIC
        if (isset($_POST['action']) && $_POST['action'] == 'login') {
            $email = $conn->real_escape_string($_POST['email']);
            $password = $_POST['password'];

            $res = $conn->query("SELECT * FROM admin_users WHERE email = '$email'");
            
            if ($res->num_rows > 0) {
                $row = $res->fetch_assoc();

                if ($row['lockout_time'] && strtotime($row['lockout_time']) > time()) {
                    $time_left = round((strtotime($row['lockout_time']) - time()) / 60);
                    $msg = "Locked! Try again in $time_left mins.";
                    $msg_type = 'error';
                } else {
                    if (password_verify($password, $row['password'])) {
                        $conn->query("UPDATE admin_users SET login_attempts = 0, lockout_time = NULL WHERE email = '$email'");
                        session_regenerate_id(true);
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_email'] = $row['email'];
                        header("Location: resume.php");
                        exit();
                    } else {
                        $attempts = $row['login_attempts'] + 1;
                        if ($attempts >= 3) {
                            $locktime = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                            $sql = "UPDATE admin_users SET login_attempts = 0, lockout_time = '$locktime' WHERE email = '$email'";
                            $msg = "Too many failed attempts! Locked for 15 mins.";
                        } else {
                            $sql = "UPDATE admin_users SET login_attempts = $attempts WHERE email = '$email'";
                            $remaining = 3 - $attempts;
                            $msg = "Wrong Password! $remaining attempts left.";
                        }
                        $conn->query($sql);
                        $msg_type = 'error';
                    }
                }
            } else {
                $msg = "Email not found!";
                $msg_type = 'error';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Login | Manya</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Manrope:wght@300;400;600&family=Italiana&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #d08cff;
            --accent: #9d46ff;
            --dark-bg: #050208;
            --glass: rgba(10, 5, 20, 0.75);
            --border: rgba(208, 140, 255, 0.3);
        }

        body {
            margin: 0; height: 100vh;
            background-color: var(--dark-bg);
            overflow: hidden;
            display: flex; justify-content: center; align-items: center;
            font-family: 'Manrope', sans-serif;
            perspective: 1000px;
        }

        /* --- DESKTOP ONLY ASSETS --- */
        #bg-video, #magicCursor, .video-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            object-fit: cover;
        }
        #bg-video { z-index: -2; filter: grayscale(40%) contrast(1.2) brightness(0.6); }
        .video-overlay { z-index: -1; background: radial-gradient(circle, rgba(160, 32, 240, 0.2) 0%, rgba(5, 2, 8, 0.8) 90%); }
        #magicCursor { z-index: 1; pointer-events: none; }

        /* --- 3D CONTAINER (Desktop) --- */
        .tilt-box {
            position: relative;
            width: 420px; height: 500px; /* Adjusted height since back face is gone */
            transform-style: preserve-3d;
            transition: transform 0.1s;
            z-index: 10;
        }

        .card-wrapper {
            width: 100%; height: 100%;
            position: relative;
            transform-style: preserve-3d;
        }
        
        /* Shake Animation */
        .tilt-box.shake { animation: shake 0.5s cubic-bezier(.36,.07,.19,.97) both; }
        @keyframes shake {
            10%, 90% { transform: translate3d(-2px, 0, 0); }
            20%, 80% { transform: translate3d(4px, 0, 0); }
            30%, 50%, 70% { transform: translate3d(-6px, 0, 0); }
            40%, 60% { transform: translate3d(6px, 0, 0); }
        }

        /* --- CARD FACE (Glass Style) --- */
        .face {
            position: absolute; width: 100%; height: 100%;
            border-radius: 20px;
            background: var(--glass);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(0,0,0,0.8), 0 0 40px rgba(160, 32, 240, 0.3);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 40px; box-sizing: border-box;
            transform: translateZ(20px); 
        }

        /* --- ELEMENTS --- */
        .dancer-logo {
            width: 90px; height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a0b2e, #3a1c5e);
            border: 2px solid var(--primary);
            display: flex; justify-content: center; align-items: center;
            box-shadow: 0 0 25px var(--accent);
            margin-bottom: 20px;
            transform: translateZ(30px);
        }
        .dancer-logo i { font-size: 40px; color: #fff; }

        h2 {
            font-family: 'Cinzel Decorative', serif; font-size: 2rem; color: #fff; margin: 10px 0;
            text-shadow: 0 0 10px rgba(208, 140, 255, 0.8); transform: translateZ(25px); text-align: center;
        }
        .subtitle {
            font-family: 'Italiana', serif; color: #ccc; font-size: 1rem; margin-bottom: 30px;
            transform: translateZ(20px); text-align: center;
        }

        /* Inputs */
        .input-box { position: relative; width: 100%; margin-bottom: 20px; transform: translateZ(20px); }
        .input-box i { position: absolute; left: 15px; top: 14px; color: var(--primary); }
        .field {
            width: 100%; padding: 14px 15px 14px 45px;
            background: rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 50px; color: #fff; font-size: 1rem;
            transition: all 0.3s ease; box-sizing: border-box;
        }
        .field:focus { outline: none; border-color: var(--primary); background: rgba(0,0,0,0.7); box-shadow: 0 0 15px rgba(208, 140, 255, 0.4); }

        /* Button */
        .btn-stage {
            width: 100%; padding: 14px;
            background: linear-gradient(90deg, #5b1e96, #b054ff);
            border: none; border-radius: 50px;
            color: #fff; font-size: 1rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 2px;
            cursor: pointer; margin-top: 20px;
            box-shadow: 0 10px 20px rgba(91, 30, 150, 0.4);
            transform: translateZ(30px); transition: 0.3s;
        }
        .btn-stage:hover { transform: translateZ(35px) translateY(-2px); box-shadow: 0 15px 30px rgba(176, 84, 255, 0.6); }

        /* Alerts */
        .msg-box {
            width: 100%; padding: 12px; border-radius: 10px;
            font-size: 0.85rem; margin-bottom: 20px; text-align: left;
            display: flex; align-items: center; gap: 10px;
            transform: translateZ(25px); box-sizing: border-box;
        }
        .msg-error { background: rgba(255, 50, 50, 0.2); border: 1px solid #ff4d4d; color: #ff9999; }
        .msg-success { background: rgba(50, 255, 100, 0.2); border: 1px solid #00e676; color: #ccffdd; }

        /* ========================================================= */
        /* MOBILE OPTIMIZATIONS (SIMPLE LOOK) */
        /* ========================================================= */
        @media (max-width: 768px) {
            /* 1. Hide Heavy Animations */
            #bg-video, #magicCursor, .video-overlay { display: none !important; }
            
            /* 2. Set Simple Static Background */
            body {
                background: linear-gradient(135deg, #050208 0%, #1a0b2e 100%);
                perspective: none; 
            }

            /* 3. Simplify Container */
            .tilt-box {
                width: 90%; max-width: 380px; height: auto; min-height: 450px;
                transform: none !important; 
                transition: none;
            }
            .card-wrapper {
                box-shadow: 0 10px 30px rgba(0,0,0,0.5);
                border-radius: 20px;
            }

            /* 4. Flatten Elements */
            .face {
                transform: none !important;
                background: rgba(20, 10, 30, 0.95); 
                border: 1px solid rgba(255,255,255,0.1);
                box-shadow: none;
                padding: 30px 25px;
                height: auto;
            }

            .dancer-logo, h2, .subtitle, .input-box, .btn-stage, .msg-box {
                transform: none !important;
            }

            /* 5. Mobile Font Adjustments */
            h2 { font-size: 1.8rem; }
            .dancer-logo { width: 70px; height: 70px; }
            .dancer-logo i { font-size: 30px; }
            .field { font-size: 16px; }
        }

    </style>
</head>
<body>

    <canvas id="magicCursor"></canvas>
    <video autoplay muted loop playsinline id="bg-video">
        <source src="https://assets.mixkit.co/videos/preview/mixkit-silhouette-of-a-female-dancer-moving-arms-40456-large.mp4" type="video/mp4">
    </video>
    <div class="video-overlay"></div>

    <div class="tilt-box" id="tiltBox">
        <div class="card-wrapper" id="cardWrapper">
            
            <div class="face">
                <div class="dancer-logo"><i class="fa-solid fa-person-rays"></i></div>
                <h2>Backstage Login</h2>
                <div class="subtitle">Manya Rajoriya Portfolio</div>

                <?php if($msg && $msg_type): ?>
                    <div class="msg-box msg-<?= $msg_type ?>">
                        <i class="fa-solid <?= ($msg_type=='error')?'fa-triangle-exclamation':'fa-check-circle' ?>"></i>
                        <?= $msg ?>
                    </div>
                <?php endif; ?>

                <form method="POST" style="width:100%;">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="input-box">
                        <i class="fa-solid fa-envelope"></i>
                        <input type="email" name="email" class="field" placeholder="Admin Email" required autocomplete="off">
                    </div>
                    <div class="input-box">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" class="field" placeholder="Secret Key" required>
                    </div>

                    <button type="submit" class="btn-stage">Enter Stage</button>
                </form>
            </div>

        </div>
    </div>

    <script>
        // --- 1. MAGIC CURSOR (Desktop Only) ---
        if (window.innerWidth > 768) {
            const canvas = document.getElementById('magicCursor');
            const ctx = canvas.getContext('2d');
            let width, height;
            let particles = [];

            function resize() {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            }
            window.addEventListener('resize', resize);
            resize();

            class Particle {
                constructor(x, y) {
                    this.x = x; this.y = y;
                    this.size = Math.random() * 4 + 1;
                    this.speedX = Math.random() * 3 - 1.5;
                    this.speedY = Math.random() * 3 - 1.5;
                    this.color = Math.random() > 0.5 ? '#d08cff' : '#ffd700'; 
                }
                update() {
                    this.x += this.speedX; this.y += this.speedY;
                    if (this.size > 0.1) this.size -= 0.1; 
                }
                draw() {
                    ctx.fillStyle = this.color;
                    ctx.shadowBlur = 10; ctx.shadowColor = this.color;
                    ctx.beginPath(); ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                    ctx.fill(); ctx.shadowBlur = 0;
                }
            }

            window.addEventListener('mousemove', (e) => {
                for(let i=0; i<3; i++) particles.push(new Particle(e.clientX, e.clientY));
            });

            function animate() {
                ctx.clearRect(0, 0, width, height);
                for (let i = 0; i < particles.length; i++) {
                    particles[i].update();
                    particles[i].draw();
                    if (particles[i].size <= 0.3) { particles.splice(i, 1); i--; }
                }
                requestAnimationFrame(animate);
            }
            animate();
        }

        // --- 2. 3D TILT (Desktop Only) ---
        const box = document.getElementById('tiltBox');
        window.addEventListener('mousemove', (e) => {
            if(window.innerWidth > 768) {
                const x = e.clientX;
                const y = e.clientY;
                const midX = window.innerWidth / 2;
                const midY = window.innerHeight / 2;
                const offsetX = ((x - midX) / midX) * 15; 
                const offsetY = ((y - midY) / midY) * 15; 
                box.style.transform = `rotateY(${offsetX}deg) rotateX(${-offsetY}deg)`;
            }
        });

        // --- 3. AUTO ACTIONS ---
        // Agar error ho to shake kare
        <?php if($msg_type == 'error'): ?>
            box.classList.add('shake');
            setTimeout(() => { box.classList.remove('shake'); }, 500);
        <?php endif; ?>
    </script>

</body>
</html>