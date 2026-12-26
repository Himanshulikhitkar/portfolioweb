<footer class="site-footer">
    <div class="footer-container">
        
        <div class="footer-col">
            <div class="brand" style="font-family: 'Cinzel Decorative', cursive; font-size: 28px; margin-bottom: 15px; color: #fff;">
                Manya Rajoriya
            </div>
            <p class="footer-desc">
                Bridging the graceful roots of Kathak with the electric energy of modern dance. Transforming stages and telling stories through rhythm, one beat at a time.
            </p>
        </div>

        <div class="footer-col">
            <h3 class="footer-heading">Explore</h3>
            <ul class="footer-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="gallery.php">Gallery</a></li>
                <li><a href="resume.php">Resume</a></li>
                <li><a href="achievements.php">Achievements</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3 class="footer-heading">social media</h3>
            <ul class="footer-links">
                <?php if($g_fb != '#'): ?>
                    <li><a href="<?= $g_fb ?>" target="_blank">Facebook</a></li>
                <?php endif; ?>
                <?php if($g_insta != '#'): ?>
                    <li><a href="<?= $g_insta ?>" target="_blank">Instagram</a></li>
                <?php endif; ?>
                <?php if($g_yt != '#'): ?>
                    <li><a href="<?= $g_yt ?>" target="_blank">YouTube</a></li>
                <?php endif; ?>
                <?php if($g_link != '#'): ?>
                    <li><a href="<?= $g_link ?>" target="_blank">LinkedIn</a></li>
                <?php endif; ?>
            </ul>
        </div>

       <div class="footer-col">
            <h3 class="footer-heading">Get in Touch</h3>
            <ul class="contact-info">
                <li><i class="fa-solid fa-location-dot"></i> <?= $g_addr ?></li>
                <li><i class="fa-solid fa-envelope"></i> <a href="mailto:<?= $g_email ?>" style="color:inherit;text-decoration:none;"><?= $g_email ?></a></li>
                <li><i class="fa-solid fa-phone"></i> <a href="tel:<?= $g_phone ?>" style="color:inherit;text-decoration:none;"><?= $g_phone ?></a></li>
            </ul>

            <h4 class="footer-heading" style="margin-top: 20px;">Connect</h4>
            <div class="footer-socials">
                <?php if($g_insta != '#'): ?>
                    <a href="<?= $g_insta ?>" target="_blank" class="f-social-icon"><i class="fa-brands fa-instagram"></i></a>
                <?php endif; ?>
                
                <?php if($g_fb != '#'): ?>
                    <a href="<?= $g_fb ?>" target="_blank" class="f-social-icon"><i class="fa-brands fa-facebook-f"></i></a>
                <?php endif; ?>
                
                <?php if($g_yt != '#'): ?>
                    <a href="<?= $g_yt ?>" target="_blank" class="f-social-icon"><i class="fa-brands fa-youtube"></i></a>
                <?php endif; ?>
                
                <?php if($g_link != '#'): ?>
                    <a href="<?= $g_link ?>" target="_blank" class="f-social-icon"><i class="fa-brands fa-linkedin-in"></i></a>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <div class="copyright">
        <p>Copyright © 2025 Manya Rajoriya |  All Rights Reserved. Designed with passion & performance. Developed By <i class="fa-solid fa-heart" style="color: #8E2DE2;"></i>  Advait Business Solution Hub.</p>
    </div>
</footer>

<style>
    /* CSS Same as before */
    :root {
        --color-footer-bg: #080808; 
        --color-primary: #8E2DE2;
        --color-text-muted: #aaa;
        --color-text-main: #fff;
        --font-body: 'Montserrat', sans-serif;
    }

    .site-footer {
        background-color: var(--color-footer-bg);
        padding: 70px 0 20px;
        color: var(--color-text-muted);
        font-family: var(--font-body);
        position: relative;
        z-index: 10; 
        border-top: 1px solid #222;
    }

    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: 2fr 1fr 1fr 1.5fr; 
        gap: 40px;
    }

    .footer-col {
        display: flex;
        flex-direction: column;
    }

    .footer-heading {
        color: var(--color-text-main);
        font-size: 16px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 20px;
        letter-spacing: 1px;
        border-left: 3px solid var(--color-primary);
        padding-left: 10px;
    }

    .footer-desc {
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 25px;
        max-width: 320px;
    }

    /* Newsletter Form */
    .newsletter-form {
        display: flex;
        gap: 10px;
    }

    .newsletter-form input {
        flex: 1;
        padding: 12px 15px;
        border-radius: 30px;
        border: 1px solid #333;
        background-color: #1a1a1a;
        color: #fff;
        outline: none;
        font-size: 13px;
    }

    .newsletter-form button {
        padding: 12px 25px;
        border-radius: 30px;
        border: none;
        background-color: var(--color-primary);
        color: #fff;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s;
        font-size: 13px;
        text-transform: uppercase;
    }

    .newsletter-form button:hover {
        background-color: #7a25c1;
        box-shadow: 0 0 15px rgba(142, 45, 226, 0.4);
    }

    /* Links Styles */
    .footer-links, .contact-info {
        list-style: none;
        padding: 0;
    }

    .footer-links li, .contact-info li {
        margin-bottom: 12px;
        font-size: 14px;
        display: flex;
        align-items: center;
    }

    .footer-links li a {
        color: var(--color-text-muted);
        text-decoration: none;
        transition: 0.3s;
        display: flex;
        align-items: center;
    }

    /* Adding arrow before links */
    .footer-links li a::before {
        content: '›';
        margin-right: 8px;
        color: var(--color-primary);
        font-size: 18px;
        line-height: 1;
    }

    .footer-links li a:hover {
        color: var(--color-primary);
        transform: translateX(5px);
    }

    .contact-info li i {
        color: var(--color-primary);
        margin-right: 10px;
        font-size: 16px;
    }

    /* Social Icons */
    .footer-socials {
        display: flex;
        gap: 10px;
    }

    .f-social-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background-color: #1a1a1a;
        color: #fff;
        border-radius: 50%; 
        text-decoration: none;
        font-size: 16px;
        transition: 0.3s;
        border: 1px solid #333;
    }

    .f-social-icon:hover {
        background-color: var(--color-primary);
        border-color: var(--color-primary);
        transform: translateY(-3px);
        box-shadow: 0 0 15px rgba(142, 45, 226, 0.5);
    }

    /* Copyright */
    .copyright {
        text-align: center;
        margin-top: 50px;
        padding-top: 20px;
        border-top: 1px solid #222;
        font-size: 13px;
        color: #666;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .footer-container {
            grid-template-columns: 1fr 1fr; 
        }
    }
    @media (max-width: 576px) {
        .footer-container {
            grid-template-columns: 1fr; 
            gap: 30px;
        }
        .brand { font-size: 24px; }
    }
</style>