<?php 
// 1. Database Connection
include 'db.php'; 
include 'header.php'; 

// 2. Fetch Settings
$res = $conn->query("SELECT * FROM contact_settings WHERE id=1");
$settings = ($res->num_rows > 0) ? $res->fetch_assoc() : [
    'phone'=>'', 'phone_label'=>'', 'email'=>'', 'email_label'=>'', 
    'address'=>'', 'address_label'=>'', 'map_url'=>'', 
    'instagram'=>'', 'youtube'=>'', 'facebook'=>'', 'whatsapp'=>''
];

// 3. Handle Form Submission
$trigger_whatsapp = false;
$wa_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_enquiry'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $subject = $conn->real_escape_string($_POST['subject']);
    $message = $conn->real_escape_string($_POST['message']);

    $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES ('$name', '$email', '$subject', '$message')";
    
    if($conn->query($sql)){
        $trigger_whatsapp = true;
        $wa_data = [
            'name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message,
            'phone' => $settings['whatsapp']
        ];
    }
}
?>

<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Outfit:wght@200;400;600&family=Italiana&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* 1. THEME CONFIGURATION */
    :root {
        --neon-purple: #A56CFF;
        --deep-violet: #5A00C8;
        --royal-purple: #8E2DE2;
        --dark-bg: #05010a;
        --glass-bg: rgba(20, 10, 30, 0.4);
        --glass-border: rgba(165, 108, 255, 0.3);
        --gold-accent: #ffd700;
        --text-white: #ffffff;
        
        --font-title: 'Cinzel Decorative', cursive;
        --font-body: 'Outfit', sans-serif;
        --font-elegant: 'Italiana', serif;
    }

    /* 2. GLOBAL STYLES */
    body {
        margin: 0; padding: 0;
        background-color: var(--dark-bg);
        color: var(--text-white);
        font-family: var(--font-body);
        overflow-x: hidden;
    }

    /* 3. BANNER SECTION */
    .portfolio-banner {
        background: radial-gradient(circle at center, #1a0b2e 0%, #000000 100%);
        min-height: 500px; 
        display: flex; justify-content: center; align-items: center;
        position: relative; overflow: hidden; padding: 20px;
    }
    .portfolio-banner::before {
        content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='0.05'/%3E%3C/svg%3E");
        pointer-events: none;
    }
    .portfolio-content { position: relative; text-align: center; z-index: 1; }
    
    .sub-heading {
        color: var(--neon-purple); font-size: 1rem; text-transform: uppercase;
        letter-spacing: 4px; position: absolute; top: -25px; left: 5px;
        font-weight: 500; text-shadow: 0 0 10px rgba(165, 108, 255, 0.5);
    }
    .main-heading {
        font-family: var(--font-title); font-size: clamp(3rem, 10vw, 8rem);
        font-weight: 900; margin: 0; line-height: 1;
        background: linear-gradient(to bottom, #ffffff 0%, #E0C3FC 50%, #8E2DE2 100%);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        display: flex; align-items: center; justify-content: center; gap: 5px;
        filter: drop-shadow(0 0 15px rgba(142, 45, 226, 0.3));
    }
    .glowing-orb {
        width: 0.6em; height: 0.6em;
        background: radial-gradient(circle, #E0C3FC, #8E2DE2);
        border-radius: 50%; display: inline-block;
        box-shadow: 0 0 30px 10px rgba(142, 45, 226, 0.6), 0 0 60px 20px rgba(90, 0, 200, 0.4);
        position: relative; top: 10px;
        animation: pulseOrb 3s infinite ease-in-out;
    }
    @keyframes pulseOrb {
        0%, 100% { transform: scale(1); box-shadow: 0 0 30px 10px rgba(142, 45, 226, 0.6); }
        50% { transform: scale(1.1); box-shadow: 0 0 50px 20px rgba(165, 108, 255, 0.8); }
    }
    .signature {
        font-family: var(--font-signature); color: var(--gold-accent);
        font-size: 2.5rem; position: absolute; bottom: -30px; right: 0;
        transform: rotate(-5deg); text-shadow: 0 0 10px rgba(255, 215, 0, 0.3);
    }

    /* 4. BACKGROUND ELEMENTS */
    .contact-bg-wrapper {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;
        background: radial-gradient(circle at 15% 50%, rgba(90, 0, 200, 0.2), transparent 50%),
                    radial-gradient(circle at 85% 30%, rgba(142, 45, 226, 0.15), transparent 50%);
        overflow: hidden;
    }
    .orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; animation: floatOrb 10s infinite alternate; }
    .orb-1 { top: 10%; left: 20%; width: 300px; height: 300px; background: var(--deep-violet); }
    .orb-2 { bottom: 10%; right: 10%; width: 400px; height: 400px; background: var(--royal-purple); animation-delay: -5s; }
    @keyframes floatOrb { 0% { transform: translate(0, 0); } 100% { transform: translate(30px, -50px); } }
    @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }

    /* 5. LAYOUT */
    .contact-container { max-width: 1200px; margin: 0 auto; padding: 100px 20px; position: relative; z-index: 2; }

    /* FLIP CARDS */
    .flip-cards-row { display: flex; justify-content: center; gap: 40px; flex-wrap: wrap; margin-bottom: 100px; }
    .flip-card-scene { width: 300px; height: 200px; perspective: 1000px; animation: float 6s ease-in-out infinite; }
    .flip-card-scene:nth-child(2) { animation-delay: 1s; }
    .flip-card-scene:nth-child(3) { animation-delay: 2s; }
    .flip-card-inner {
        width: 100%; height: 100%; position: relative;
        transition: transform 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        transform-style: preserve-3d; cursor: pointer;
    }
    .flip-card-scene:hover .flip-card-inner { transform: rotateY(180deg); }
    .fc-face {
        position: absolute; width: 100%; height: 100%;
        backface-visibility: hidden; border-radius: 20px;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        border: 1px solid var(--glass-border); box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }
    .fc-front { background: linear-gradient(135deg, rgba(255,255,255,0.03), rgba(20,10,30,0.6)); backdrop-filter: blur(10px); }
    .fc-icon { font-size: 3rem; color: var(--neon-purple); text-shadow: 0 0 15px var(--deep-violet); margin-bottom: 10px; }
    .fc-label { font-family: var(--font-elegant); font-size: 1.2rem; letter-spacing: 2px; }
    .fc-back { background: linear-gradient(135deg, var(--deep-violet), #000); transform: rotateY(180deg); border-color: var(--neon-purple); }
    .fc-detail { font-size: 1.1rem; color: #fff; font-weight: 600; text-align: center; padding: 0 10px;}
    .fc-action { font-size: 0.8rem; color: var(--gold-accent); margin-top: 5px; text-transform: uppercase; letter-spacing: 1px; }

    /* MAIN GRID (FORM & MAP) */
    .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: start; }
    
    .crystal-form {
        background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(20px);
        border: 1px solid var(--glass-border); border-radius: 30px; padding: 40px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.5); position: relative; overflow: hidden;
    }
    .crystal-form::before {
        content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.03), transparent);
        transform: rotate(45deg); pointer-events: none;
    }
    .form-group { position: relative; margin-bottom: 30px; }
    .form-input {
        width: 100%; padding: 15px 20px; box-sizing: border-box;
        background: rgba(0,0,0,0.3); border: 1px solid rgba(165, 108, 255, 0.2);
        border-radius: 12px; color: #fff; font-family: var(--font-body); font-size: 1rem;
        outline: none; transition: 0.3s;
    }
    .form-input:focus {
        border-color: var(--neon-purple); box-shadow: 0 0 15px rgba(165, 108, 255, 0.3);
        background: rgba(0,0,0,0.6);
    }
    .form-label {
        position: absolute; left: 20px; top: 15px;
        color: #888; pointer-events: none; transition: 0.3s; font-size: 0.9rem;
    }
    .form-input:focus ~ .form-label,
    .form-input:not(:placeholder-shown) ~ .form-label {
        top: -12px; left: 10px; font-size: 0.75rem; color: var(--neon-purple);
        background: var(--dark-bg); padding: 0 5px;
    }
    .submit-btn {
        width: 100%; padding: 18px; border: none; outline: none;
        background: linear-gradient(90deg, var(--deep-violet), var(--royal-purple));
        color: #fff; font-family: var(--font-body); font-weight: 600; letter-spacing: 3px;
        text-transform: uppercase; border-radius: 50px; cursor: pointer;
        position: relative; overflow: hidden; transition: 0.3s;
        box-shadow: 0 10px 20px rgba(90, 0, 200, 0.3);
    }
    .submit-btn:hover { letter-spacing: 5px; box-shadow: 0 0 30px var(--neon-purple); }
    .ripple {
        position: absolute; border-radius: 50%; transform: scale(0);
        animation: ripple 0.6s linear; background: rgba(255, 255, 255, 0.5);
    }
    @keyframes ripple { to { transform: scale(4); opacity: 0; } }

    /* MAP */
    .map-frame {
        position: relative; height: 500px; border-radius: 30px; overflow: hidden;
        border: 2px solid rgba(165, 108, 255, 0.3); box-shadow: 0 0 20px rgba(165, 108, 255, 0.1);
    }
    .map-iframe { width: 100%; height: 100%; border: 0; filter: grayscale(100%) invert(100%) contrast(1.2); opacity: 0.8; transition: 0.5s; }
    .map-frame:hover .map-iframe { filter: grayscale(0%) invert(0%); opacity: 1; }
    .map-pulse { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); pointer-events: none; }
    .pulse-ring {
        width: 20px; height: 20px; background: var(--neon-purple); border-radius: 50%;
        box-shadow: 0 0 0 0 rgba(165, 108, 255, 0.7); animation: pulseMap 2s infinite;
    }
    @keyframes pulseMap {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(165, 108, 255, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 20px rgba(165, 108, 255, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(165, 108, 255, 0); }
    }

    /* SOCIALS */
    .social-section { display: flex; justify-content: center; gap: 30px; margin-top: 80px; }
    .social-orb {
        width: 60px; height: 60px; border-radius: 50%;
        background: rgba(255,255,255,0.05); border: 1px solid var(--neon-purple);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1.5rem; text-decoration: none;
        transition: 0.5s; position: relative;
    }
    .social-orb:hover {
        background: var(--neon-purple); color: #000;
        transform: rotate(360deg) scale(1.1); box-shadow: 0 0 20px var(--neon-purple);
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .ch-title { font-size: 2.5rem; }
        .content-grid { grid-template-columns: 1fr; }
        .flip-cards-row { flex-direction: column; align-items: center; }
        .map-frame { height: 300px; }
    }
</style>

<div class="contact-bg-wrapper">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
</div>

<div class="portfolio-banner">
    <div class="portfolio-content">
        <div class="sub-heading">Contact & Booking</div>
        <h1 class="main-heading">
            Connect<div class="glowing-orb"></div>n
        </h1>
        <div class="signature">Manya Rajoriya</div>
    </div>
</div>

<div class="contact-container">

    <div class="flip-cards-row">
        <div class="flip-card-scene">
            <div class="flip-card-inner">
                <div class="fc-face fc-front">
                    <i class="fa-solid fa-phone-volume fc-icon"></i>
                    <span class="fc-label">Call Me</span>
                </div>
                <div class="fc-face fc-back">
                    <span class="fc-detail"><?php echo htmlspecialchars($settings['phone']); ?></span>
                    <span class="fc-action"><?php echo htmlspecialchars($settings['phone_label']); ?></span>
                </div>
            </div>
        </div>

        <div class="flip-card-scene">
            <div class="flip-card-inner">
                <div class="fc-face fc-front">
                    <i class="fa-solid fa-envelope-open-text fc-icon"></i>
                    <span class="fc-label">Email Me</span>
                </div>
                <div class="fc-face fc-back">
                    <span class="fc-detail"><?php echo htmlspecialchars($settings['email']); ?></span>
                    <span class="fc-action"><?php echo htmlspecialchars($settings['email_label']); ?></span>
                </div>
            </div>
        </div>

        <div class="flip-card-scene">
            <div class="flip-card-inner">
                <div class="fc-face fc-front">
                    <i class="fa-solid fa-location-dot fc-icon"></i>
                    <span class="fc-label">Visit Studio</span>
                </div>
                <div class="fc-face fc-back">
                    <span class="fc-detail"><?php echo htmlspecialchars($settings['address']); ?></span>
                    <span class="fc-action"><?php echo htmlspecialchars($settings['address_label']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="content-grid">
        
        <div class="crystal-form">
            <h3 style="font-family:var(--font-title); color:#fff; font-size:1.8rem; margin-bottom:30px;">Send a Message</h3>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" name="name" class="form-input" placeholder=" " required>
                    <label class="form-label">Your Name</label>
                </div>
                
                <div class="form-group">
                    <input type="email" name="email" class="form-input" placeholder=" " required>
                    <label class="form-label">Email Address</label>
                </div>
                
                <div class="form-group">
                    <input type="text" name="subject" class="form-input" placeholder=" " required>
                    <label class="form-label">Subject / Event Type</label>
                </div>
                
                <div class="form-group">
                    <textarea name="message" class="form-input" rows="4" placeholder=" " required></textarea>
                    <label class="form-label">Your Message</label>
                </div>
                
                <button type="submit" name="submit_enquiry" class="submit-btn">Book Now</button>
            </form>
        </div>

        <div class="map-frame">
            <iframe class="map-iframe" src="<?php echo htmlspecialchars($settings['map_url']); ?>" allowfullscreen="" loading="lazy"></iframe>
            <div class="map-pulse"><div class="pulse-ring"></div></div>
            <a href="<?php echo htmlspecialchars($settings['map_url']); ?>" target="_blank" style="position:absolute; bottom:20px; right:20px; background:var(--neon-purple); color:#000; padding:8px 15px; text-decoration:none; border-radius:20px; font-size:0.8rem; font-weight:bold;">View Full Map <i class="fa-solid fa-arrow-right"></i></a>
        </div>

    </div> 
    
    <div class="social-section">
        <?php if(!empty($settings['instagram'])): ?>
        <a href="<?php echo htmlspecialchars($settings['instagram']); ?>" target="_blank" class="social-orb"><i class="fa-brands fa-instagram"></i></a>
        <?php endif; ?>
        
        <?php if(!empty($settings['youtube'])): ?>
        <a href="<?php echo htmlspecialchars($settings['youtube']); ?>" target="_blank" class="social-orb"><i class="fa-brands fa-youtube"></i></a>
        <?php endif; ?>
        
        <?php if(!empty($settings['facebook'])): ?>
        <a href="<?php echo htmlspecialchars($settings['facebook']); ?>" target="_blank" class="social-orb"><i class="fa-brands fa-facebook-f"></i></a>
        <?php endif; ?>
        
        <?php if(!empty($settings['whatsapp'])): ?>
        <a href="https://wa.me/<?php echo htmlspecialchars($settings['whatsapp']); ?>" target="_blank" class="social-orb"><i class="fa-brands fa-whatsapp"></i></a>
        <?php endif; ?>
    </div>

</div>

<script>
    // Ripple Effect
    const btn = document.querySelector('.submit-btn');
    if(btn) {
        btn.addEventListener('click', function(e) {
            let x = e.clientX - e.target.offsetLeft;
            let y = e.clientY - e.target.offsetTop;
            let ripples = document.createElement('span');
            ripples.classList.add('ripple');
            ripples.style.left = x + 'px';
            ripples.style.top = y + 'px';
            this.appendChild(ripples);
            setTimeout(() => { ripples.remove() }, 600);
        });
    }
</script>
<?php if(isset($trigger_whatsapp) && $trigger_whatsapp): ?>
<script type="text/javascript">
    // 1. PHP se data JS variables mein lein
    var phone = "<?php echo isset($settings['whatsapp']) ? $settings['whatsapp'] : ''; ?>";
    var name = "<?php echo isset($wa_data['name']) ? $wa_data['name'] : ''; ?>";
    var subject = "<?php echo isset($wa_data['subject']) ? $wa_data['subject'] : ''; ?>";
    // Message mein enter/new lines ko space se replace karein taaki JS error na aye
    var msg = "<?php echo isset($wa_data['message']) ? str_replace(["\r", "\n"], " ", $wa_data['message']) : ''; ?>";

    // 2. Message Format banaye
    var text = `*New Enquiry from Website*%0A%0A*Name:* ${name}%0A*Subject:* ${subject}%0A*Message:* ${msg}`;

    // 3. Final WhatsApp URL
    var waUrl = `https://wa.me/${phone}?text=${text}`;

    // 4. REDIRECT COMMAND (Ye sabse important line hai)
    // window.location.href browser ko force karta hai naye URL par jane ke liye
    window.location.href = waUrl;

</script>
<?php endif; ?>

<?php if($trigger_whatsapp): ?>
<script>
    var text = `Hello, Enquiry from Website:%0A%0A*Name:* <?php echo $wa_data['name']; ?>%0A*Email:* <?php echo $wa_data['email']; ?>%0A*Subject:* <?php echo $wa_data['subject']; ?>%0A*Message:* <?php echo str_replace(["\r", "\n"], " ", $wa_data['message']); ?>`;
    var url = `https://wa.me/<?php echo $wa_data['phone']; ?>?text=${text}`;

    Swal.fire({
        title: 'Booking Saved!',
        text: 'Redirecting to WhatsApp to complete your enquiry...',
        icon: 'success',
        background: '#1a0b2e', color: '#fff',
        timer: 3000, showConfirmButton: false
    }).then(() => { window.open(url, "_blank"); });
    
    setTimeout(function() { window.open(url, "_blank"); }, 2000);
</script>
<?php endif; ?>


<?php include 'footer.php'; ?>