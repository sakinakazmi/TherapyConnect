<?php
session_start();
$page_title = "Terms of Service";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - TherapyConnect</title>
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
        <h1>Terms of Service</h1>
        <div class="last-updated">Last Updated: <?php echo date('F d, Y'); ?></div>
        <div class="content">
            <p>Welcome to TherapyConnect. By accessing or using our platform, you agree to be bound by these Terms of Service. Please read them carefully.</p>

            <h2>1. Acceptance of Terms</h2>
            <p>By creating an account and using TherapyConnect, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service and our Privacy Policy.</p>

            <h2>2. Eligibility</h2>
            <p>To use TherapyConnect, you must:</p>
            <ul>
                <li>Be at least 18 years old or have parental consent</li>
                <li>Have the legal capacity to enter into a binding agreement</li>
                <li>Provide accurate and complete information during registration</li>
                <li>Not be prohibited from using the service under applicable laws</li>
            </ul>

            <h2>3. User Accounts</h2>
            <p>When you create an account, you agree to:</p>
            <ul>
                <li>Provide accurate, current, and complete information</li>
                <li>Maintain the security of your password and account</li>
                <li>Notify us immediately of any unauthorized access</li>
                <li>Accept responsibility for all activities under your account</li>
                <li>Not share your account with others</li>
            </ul>

            <h2>4. Therapy Services</h2>
            <p>TherapyConnect is a platform that connects you with licensed therapists. Please note:</p>
            <ul>
                <li>We do not provide medical advice or emergency services</li>
                <li>In case of emergency, call 911 or your local emergency number</li>
                <li>Therapy sessions are conducted by independent licensed professionals</li>
                <li>Results may vary and are not guaranteed</li>
                <li>You are responsible for following your therapist's recommendations</li>
            </ul>

            <h2>5. Payment Terms</h2>
            <ul>
                <li>Fees are charged per session or subscription as displayed</li>
                <li>All payments are processed securely through third-party providers</li>
                <li>Cancellations must be made 24 hours in advance for refunds</li>
                <li>Prices are subject to change with notice</li>
                <li>You authorize us to charge your payment method for services</li>
            </ul>

            <h2>6. Cancellation and Refund Policy</h2>
            <p>Our cancellation and refund policy:</p>
            <ul>
                <li>Cancel appointments at least 24 hours in advance for full refund</li>
                <li>Late cancellations may result in charges</li>
                <li>Missed appointments without notice are non-refundable</li>
                <li>Subscription refunds are prorated based on usage</li>
            </ul>

            <h2>7. User Conduct</h2>
            <p>You agree not to:</p>
            <ul>
                <li>Use the platform for any illegal purposes</li>
                <li>Harass, abuse, or harm others</li>
                <li>Share inappropriate or offensive content</li>
                <li>Attempt to access others' accounts or data</li>
                <li>Interfere with the platform's operation</li>
                <li>Use automated systems to access the service</li>
            </ul>

            <h2>8. Intellectual Property</h2>
            <p>All content on TherapyConnect, including text, graphics, logos, and software, is owned by us or our licensors and protected by intellectual property laws. You may not copy, modify, or distribute our content without permission.</p>

            <h2>9. Privacy and Confidentiality</h2>
            <p>We are committed to protecting your privacy. All therapy sessions are confidential and comply with HIPAA regulations. Please review our Privacy Policy for details on how we collect and use your information.</p>

            <h2>10. Disclaimer of Warranties</h2>
            <p>TherapyConnect is provided "as is" without warranties of any kind. We do not guarantee uninterrupted access, accuracy of information, or specific results from therapy.</p>

            <h2>11. Limitation of Liability</h2>
            <p>To the maximum extent permitted by law, TherapyConnect and its affiliates shall not be liable for any indirect, incidental, special, or consequential damages arising from your use of the platform.</p>

            <h2>12. Termination</h2>
            <p>We reserve the right to suspend or terminate your account at any time for violation of these terms, illegal activity, or other reasons at our discretion. You may also terminate your account at any time through your settings.</p>

            <h2>13. Changes to Terms</h2>
            <p>We may modify these Terms of Service at any time. Continued use of the platform after changes constitutes acceptance of the new terms. We will notify you of significant changes via email or platform notice.</p>

            <h2>14. Governing Law</h2>
            <p>These Terms are governed by the laws of the State of California, United States, without regard to conflict of law principles.</p>

            <h2>15. Dispute Resolution</h2>
            <p>Any disputes arising from these Terms shall be resolved through binding arbitration in accordance with the American Arbitration Association rules.</p>

            <h2>16. Contact Information</h2>
            <p>For questions about these Terms of Service, contact us at:</p>
            <p>Email: legal@therapyconnect.com<br>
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