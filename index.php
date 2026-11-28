
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaloneTransit | Travel Smarter</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">
        <span class="logo-icon">S</span>
        <span>Salone<span class="logo-blue">Transit</span></span>
    </a>
<link rel="stylesheet" href="assets/style.css">
    <nav class="nav-links" id="navLinks">
        <a href="#home">Home</a>
        <a href="#services">Services</a>
        <a href="#destinations">Destinations</a>
        <a href="#about">About Us</a>
        <a href="#contact">Contact</a>
    </nav>

    <div class="nav-actions">
        <a href="auth/login.php" class="login-btn">Log In</a>
        <a href="auth/signup.php" class="signup-btn">Get Started</a>
    </div>

    <button class="menu-toggle" id="menuToggle"
            aria-label="Toggle navigation"
            aria-expanded="false">☰</button>
</header>

<main>
<section class="hero" id="home">
    <div class="hero-content">
        <span class="eyebrow">YOUR JOURNEY, SIMPLIFIED</span>

        <h1>
            Move Around<br>
            <span>Sierra Leone</span><br>
            With Confidence.
        </h1>

        <p>
            Discover destinations, explore transport options
            and manage your journeys with one simple platform.
            Your next journey starts here.
        </p>

        <div class="hero-actions">
            <a href="#destinations" class="primary-btn">
                Explore Destinations →
            </a>
            <a href="#about" class="secondary-btn">
                Learn More
            </a>
        </div>

        <div class="hero-trust">
            <div class="trust-icon">✓</div>
            <span>Convenient. Reliable. Connected.</span>
        </div>
    </div>

    <div class="hero-visual">
        <div class="visual-circle"></div>
        <div class="travel-card">
            <div class="card-top">
                <span>YOUR NEXT JOURNEY</span>
                <span class="live-dot">● LIVE</span>
            </div>

            <h3>Explore Sierra Leone</h3>

            <div class="journey">
                <div class="journey-point">
                    <span class="point-dot"></span>
                    <div>
                        <small>FROM</small>
                        <strong>Freetown</strong>
                    </div>
                </div>

                <div class="journey-line"></div>

                <div class="journey-point">
                    <span class="point-dot destination-dot"></span>
                    <div>
                        <small>EXPLORE</small>
                        <strong>Bo & Beyond</strong>
                    </div>
                </div>
            </div>

            <div class="card-bottom">
                <span>Discover new places</span>
                <span class="arrow-circle">→</span>
            </div>
        </div>

        <div class="floating-tag tag-one">
            <span>✦</span> Easy Travel
        </div>

        <div class="floating-tag tag-two">
            <span>✓</span> Smart Booking
        </div>
    </div>
</section>

<section class="stats">
    <div>
        <h2>01</h2>
        <p>Connected Platform</p>
    </div>
    <div>
        <h2>24/7</h2>
        <p>Access Anytime</p>
    </div>
    <div>
        <h2>SL</h2>
        <p>Made for Sierra Leone</p>
    </div>
    <div>
        <h2>100%</h2>
        <p>Journey Convenience</p>
    </div>
</section>

<section class="section" id="services">
    <div class="section-heading">
        <span class="eyebrow">WHAT WE OFFER</span>
        <h2>Everything You Need<br>For Your Journey</h2>
        <p>Simple tools designed to make travelling easier.</p>
    </div>

    <div class="service-grid">
        <article class="service-card">
            <div class="service-icon">⌕</div>
            <h3>Explore Routes</h3>
            <p>Discover destinations and available transportation options.</p>
        </article>

        <article class="service-card featured">
            <div class="service-icon">↗</div>
            <h3>Smart Bookings</h3>
            <p>Manage your travel reservations and journey information.</p>
        </article>

        <article class="service-card">
            <div class="service-icon">◷</div>
            <h3>Journey Updates</h3>
            <p>Stay informed with travel announcements and updates.</p>
        </article>
    </div>
</section>

<section class="destinations section" id="destinations">
    <div class="destination-heading">
        <div>
            <span class="eyebrow">EXPLORE SALONE</span>
            <h2>Popular Destinations</h2>
            <p>Discover some of Sierra Leone's well-known destinations.</p>
        </div>
        <a href="auth/signup.php" class="text-link">Join SaloneTransit →</a>
    </div>

    <div class="destination-grid">
        <article class="destination-card freetown">
            <div class="destination-overlay">
                <span>WESTERN AREA</span>
                <h3>Freetown</h3>
            </div>
        </article>

        <article class="destination-card bo">
            <div class="destination-overlay">
                <span>SOUTHERN PROVINCE</span>
                <h3>Bo</h3>
            </div>
        </article>

        <article class="destination-card makeni">
            <div class="destination-overlay">
                <span>NORTHERN PROVINCE</span>
                <h3>Makeni</h3>
            </div>
        </article>
    </div>
</section>

<section class="about-section" id="about">
    <div class="about-content">
        <span class="eyebrow">ABOUT SALONETRANSIT</span>
        <h2>Connecting People.<br>Making Journeys Easier.</h2>
        <p>
            SaloneTransit is a smart transportation platform
            designed to improve how people discover, plan and
            manage their journeys across Sierra Leone.
        </p>
        <a href="auth/signup.php" class="primary-btn">Become a Member →</a>
    </div>

    <div class="about-box">
        <span class="about-symbol">S</span>
        <h3>Travel smarter with SaloneTransit.</h3>
        <p>One platform. Better journeys. Stronger connections.</p>
    </div>
</section>

<section class="cta-section" id="contact">
    <span class="eyebrow">START YOUR JOURNEY</span>
    <h2>Your Next Journey<br>Starts With SaloneTransit.</h2>
    <p>Create an account and experience a smarter way to travel.</p>
    <a href="auth/signup.php" class="cta-button">Create Your Account →</a>
</section>
</main>

<footer class="footer">
    <a href="index.php" class="logo footer-logo">
        <span class="logo-icon">S</span>
        <span>Salone<span class="logo-blue">Transit</span></span>
    </a>
    <p>Connecting Sierra Leone, one journey at a time.</p>
    <div class="footer-bottom">
        © <?php echo date("Y"); ?> SaloneTransit. All rights reserved.
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>
