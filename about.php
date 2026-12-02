<?php
session_start();
$page_title = "About Us";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - TherapyConnect</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #fafafa;
            color: #1a1a1a;
            line-height: 1.6;
        }
        nav {
            background: #fff;
            padding: 1.5rem 5%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1a1a1a;
            text-decoration: none;
        }
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        .nav-links a {
            color: #666;
            text-decoration: none;
            font-size: 0.95rem;
            transition: color 0.3s;
        }
        .nav-links a:hover {
            color: #1a1a1a;
        }
        .btn-primary {
            background: #1a1a1a;
            color: #fff;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: #333;
        }
        .container {
            max-width: 900px;
            margin: 4rem auto;
            padding: 0 5%;
        }
        h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
        }
        .content {
            background: #fff;
            padding: 3rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 2rem 0 1rem;
            color: #1a1a1a;
        }
        p {
            margin-bottom: 1.5rem;
            color: #666;
            font-size: 1rem;
            line-height: 1.8;
        }
        .values {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        .value-card {
            padding: 1.5rem;
            background: #f9fafb;
            border-radius: 8px;
        }
        .value-card h3 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: #1a1a1a;
        }
        footer {
            background: #fff;
            padding: 2rem 5%;
            margin-top: 4rem;
            border-top: 1px solid #e0e0e0;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">TherapyConnect</a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="auth/login.php" class="btn-primary">Login</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>About TherapyConnect</h1>
        <div class="content">
            <p>TherapyConnect is a leading online therapy platform that connects patients with licensed, experienced therapists from the comfort of their own homes. We believe that everyone deserves access to quality mental health care, regardless of location or schedule.</p>

            <h2>Our Mission</h2>
            <p>Our mission is to make mental health care accessible, affordable, and effective for everyone. We're breaking down barriers to therapy by providing a secure, convenient platform where patients can connect with qualified therapists through video calls, audio sessions, and messaging.</p>

            <h2>Our Values</h2>
            <div class="values">
                <div class="value-card">
                    <h3>🔒 Privacy First</h3>
                    <p>Your privacy and confidentiality are our top priorities. All sessions are HIPAA-compliant and encrypted.</p>
                </div>
                <div class="value-card">
                    <h3>⭐ Quality Care</h3>
                    <p>All therapists are licensed, verified professionals with years of experience helping patients.</p>
                </div>
                <div class="value-card">
                    <h3>🌍 Accessibility</h3>
                    <p>Therapy should be available to everyone, anywhere, at any time that works for them.</p>
                </div>
            </div>

            <h2>How We Started</h2>
            <p>TherapyConnect was founded in 2024 with a simple goal: to make quality mental health care accessible to everyone. Our founders recognized that traditional therapy often came with barriers—long wait times, geographical limitations, and scheduling conflicts.</p>
            
            <p>Today, we're proud to serve thousands of patients and work with hundreds of licensed therapists across the country. Our platform continues to evolve based on feedback from both patients and therapists to ensure the best possible experience.</p>

            <h2>Meet Our Team</h2>
            <p>Our team consists of mental health professionals, technologists, and patient advocates who are passionate about improving access to mental health care. We work tirelessly to ensure that TherapyConnect provides a safe, effective, and user-friendly platform for both patients and therapists.</p>
        </div>
    </div>

    <footer>
        <div style="margin-bottom: 1rem;">
            <a href="index.php" style="font-size: 1.25rem; font-weight: 600; color: #1a1a1a; text-decoration: none;">
                TherapyConnect
            </a>
        </div>
        <div style="display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap; margin-bottom: 1.5rem;">
            <a href="about.php" style="color: #666; text-decoration: none;">About Us</a>
            <a href="privacy.php" style="color: #666; text-decoration: none;">Privacy Policy</a>
            <a href="terms.php" style="color: #666; text-decoration: none;">Terms of Service</a>
            <a href="contact.php" style="color: #666; text-decoration: none;">Contact</a>
        </div>
        <div style="color: #999; font-size: 0.85rem;">
            &copy; <?php echo date('Y'); ?> TherapyConnect. All rights reserved.
        </div>
    </footer>
</body>
</html>