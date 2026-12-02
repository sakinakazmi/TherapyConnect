<?php
session_start();
$page_title = "Privacy Policy";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - TherapyConnect</title>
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
            margin-bottom: 1rem;
            text-align: center;
        }
        .last-updated {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
            font-size: 0.9rem;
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
            margin-bottom: 1rem;
            color: #666;
            font-size: 1rem;
            line-height: 1.8;
        }
        ul {
            margin: 1rem 0 1.5rem 2rem;
            color: #666;
        }
        li {
            margin-bottom: 0.5rem;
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
        <h1>Privacy Policy</h1>
        <div class="last-updated">Last Updated: <?php echo date('F d, Y'); ?></div>
        <div class="content">
            <p>At TherapyConnect, we take your privacy seriously. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our platform.</p>

            <h2>Information We Collect</h2>
            <p>We collect information that you provide directly to us, including:</p>
            <ul>
                <li>Personal information (name, email address, phone number)</li>
                <li>Account credentials (username and password)</li>
                <li>Payment information (processed securely through third-party providers)</li>
                <li>Health information shared during therapy sessions</li>
                <li>Messages and communications on our platform</li>
            </ul>

            <h2>How We Use Your Information</h2>
            <p>We use the information we collect to:</p>
            <ul>
                <li>Provide, maintain, and improve our services</li>
                <li>Connect you with licensed therapists</li>
                <li>Process payments and send receipts</li>
                <li>Send important updates about your account</li>
                <li>Respond to your questions and support requests</li>
                <li>Ensure the security and integrity of our platform</li>
            </ul>

            <h2>HIPAA Compliance</h2>
            <p>TherapyConnect is committed to complying with the Health Insurance Portability and Accountability Act (HIPAA). All health information shared on our platform is:</p>
            <ul>
                <li>Encrypted during transmission and storage</li>
                <li>Accessible only to you and your therapist</li>
                <li>Protected by strict security measures</li>
                <li>Never sold or shared with third parties for marketing purposes</li>
            </ul>

            <h2>Data Security</h2>
            <p>We implement industry-standard security measures to protect your information, including:</p>
            <ul>
                <li>End-to-end encryption for video sessions</li>
                <li>Secure socket layer (SSL) technology</li>
                <li>Regular security audits and updates</li>
                <li>Restricted access to personal information</li>
                <li>Employee training on data protection</li>
            </ul>

            <h2>Information Sharing</h2>
            <p>We do not sell your personal information. We may share your information only in the following circumstances:</p>
            <ul>
                <li>With your therapist to provide therapy services</li>
                <li>With service providers who assist in platform operations</li>
                <li>When required by law or to protect rights and safety</li>
                <li>With your explicit consent</li>
            </ul>

            <h2>Your Rights</h2>
            <p>You have the right to:</p>
            <ul>
                <li>Access your personal information</li>
                <li>Correct inaccurate information</li>
                <li>Request deletion of your account and data</li>
                <li>Opt-out of marketing communications</li>
                <li>Download your data</li>
            </ul>

            <h2>Data Retention</h2>
            <p>We retain your information for as long as necessary to provide services and comply with legal obligations. Session recordings and notes are retained according to professional therapy standards and applicable laws.</p>

            <h2>Children's Privacy</h2>
            <p>TherapyConnect is not intended for children under 13. We do not knowingly collect information from children under 13. If you believe we have collected information from a child under 13, please contact us immediately.</p>

            <h2>Changes to This Policy</h2>
            <p>We may update this Privacy Policy from time to time. We will notify you of significant changes by email or through a notice on our platform.</p>

            <h2>Contact Us</h2>
            <p>If you have questions about this Privacy Policy, please contact us at:</p>
            <p>Email: privacy@therapyconnect.com<br>
            Phone: 1-800-THERAPY<br>
            Address: 123 Mental Health Way, Wellness City, CA 90210</p>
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