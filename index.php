<?php 
session_start();

// Redirect if already logged in
if(isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
    $userType = $_SESSION['user_type'];
    if($userType === 'admin') {
        header('Location: admin.php');
        exit();
    } elseif($userType === 'coach') {
        header('Location: coach.php');
        exit();
    } elseif($userType === 'student' || $userType === 'athlete') {
        header('Location: student.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>vumpIT - Login Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <video class="background-video" autoplay muted loop playsinline>
        <source src="elements/backgroundaboutus.mp4" type="video/mp4">
    </video>
    <div class="overlay"></div>
    
    <header>
        <div class="logo">
            <img src="elements/LOGO.png" style="width:150px;height:80px;object-fit:contain" alt="VUMPIT Logo">
        </div>
        <div class="header-icons">
            <button class="icon-btn" id="videoTutorialIconBtn" title="Video Tutorial">
                <img src="elements/devicetutorialicon.png" alt="Tutorial" width="32" height="32">
            </button>
            <button class="icon-btn" id="aboutUsIconBtn" title="About Us">
                <img src="elements/aboutusicon.png" alt="About" width="32" height="32">
            </button>
        </div>
    </header>
    
    <!-- Verification Modal -->
    <div id="verificationModal" class="verification-modal">
        <div class="verification-content">
            <div class="verification-icon">
                <svg class="verification-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                </svg>
            </div>
            <span class="verification-text">Checking...</span>
        </div>
    </div>
    
    <!-- Fixed Refresh Button - Bottom Left Corner -->
    <button id="refreshBtn" class="refresh-btn">Refresh</button>
    
    <!-- Hidden RFID input field - invisible but functional for RFID scanner -->
    <input type="text" id="userId" class="rfid-input-hidden" autocomplete="off" tabindex="-1" >
    
    <main class="container">
        <div class="content-wrapper">
            <div class="left-content">
                <h1>Welcome!</h1>
                <div class="divider"></div>
                <p class="description">
                    The ultimate high-tech sports measurement system designed to track
                    and analyze your vertical jump performance. Built with precision and
                    innovation, VUMPIT combines Vertical Momentum, Performance,
                    Intensity, and Training to give athletes real-time insights into
                    their explosive power.
                </p>
            </div>
            
            <div class="right-content">
                <div class="arrow-container">
                    <svg class="arrow-icon" viewBox="0 0 100 100">
                        <path d="M 15 55 L 50 15 L 85 55" stroke="gray" stroke-width="14" stroke-linecap="round" fill="none"/>
                        <path d="M 15 85 L 50 45 L 85 85" stroke="gray" stroke-width="14" stroke-linecap="round" fill="none"/>
                    </svg>
                </div>
                <div class="rfid-card" id="rfidCard">
                    <div class="rfid-text-container">
                        <div class="rfid-text">TAP RFID</div>
                        <div class="rfid-subtext">Ready to scan</div>
                    </div>
                    <div class="rfid-icon">
                        <img src="elements/rfid-icon.png" alt="RFID Icon">
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="videoTutorialModal" class="modal">
        <div class="modal-content video-tutorial-modal">
            <video class="tutorial-modal-video" autoplay muted loop playsinline>
                <source src="elements/backgroundaboutus.mp4" type="video/mp4">
            </video>
            <div class="tutorial-modal-overlay"></div>
            <button class="tutorial-close-btn" id="tutorialCloseBtn">BACK</button>
            <div class="tutorial-header">
                <h1>JUMP TUTORIAL</h1>
                <p class="tutorial-subtitle">Learn how to jump properly</p>
            </div>
            <div class="tutorial-video-container">
                <video id="tutorialVideo" class="tutorial-video" controls>
                    <source src="elements/jumptutorial.mp4" type="video/mp4">
                </video>
            </div>
        </div>
    </div>
    
    <div id="aboutUsModal" class="modal">
        <div class="modal-content about-modal">
            <video class="about-modal-video" autoplay muted loop playsinline>
                <source src="elements/backgroundaboutus.mp4" type="video/mp4">
            </video>
            <div class="about-modal-overlay"></div>
            <button class="about-close-btn" id="aboutCloseBtn">BACK</button>
            <div class="about-header">
                <h1>ABOUT US</h1>
                <div class="about-subtitle">
                    <p>Bachelor of Science in Computer Engineering</p>
                    <p>Batch 2025</p>
                </div>
            </div>
            <div class="developers-container">
                <div class="developer-card">
                    <div class="developer-image-wrapper">
                        <img src="elements/ayla.jpg" alt="Ayla Jean Z. Abrea" class="developer-image">
                    </div>
                    <h3 class="developer-name">Ayla Jean Z. Abrea</h3>
                    <p class="developer-role">Developer</p>
                </div>
                <div class="developer-card">
                    <div class="developer-image-wrapper">
                        <img src="elements/harold.png" alt="Harold R. Cruz" class="developer-image">
                    </div>
                    <h3 class="developer-name">Harold R. Cruz</h3>
                    <p class="developer-role">Developer</p>
                </div>
                <div class="developer-card">
                    <div class="developer-image-wrapper">
                        <img src="elements/trina.jpg" alt="Ma. Trina Arabella A. Salumbides" class="developer-image">
                    </div>
                    <h3 class="developer-name">Ma. Trina Arabella A. Salumbides</h3>
                    <p class="developer-role">Developer</p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/data.js"></script>
    <script src="js/script.js"></script>
</body>
</html>