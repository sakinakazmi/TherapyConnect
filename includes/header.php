<?php
/**
 * Reusable Header Component
 * Navigation bar that adapts based on user role
 */

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['name'] : '';
$user_role = $is_logged_in ? $_SESSION['role'] : '';

// Get unread messages count if logged in
$unread_count = 0;
if ($is_logged_in) {
    // Only include db.php if not already included
    if (!isset($conn)) {
        require_once __DIR__ . '/../config/db.php';
    }
    $unread_count = get_unread_count($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - TherapyConnect' : 'TherapyConnect'; ?></title>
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

        /* Navigation */
        .header-nav {
            background: #fff;
            padding: 1rem 5%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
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
            position: relative;
        }

        .nav-links a:hover {
            color: #1a1a1a;
        }

        .nav-links a.active {
            color: #1a1a1a;
            font-weight: 500;
        }

        /* Message Badge */
        .message-badge {
            position: relative;
        }

        .badge-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #1a1a1a;
            color: #fff;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        /* User Menu */
        .user-menu {
            position: relative;
        }

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: background 0.3s;
        }

        .user-trigger:hover {
            background: #f5f5f5;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #1a1a1a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 0.5rem;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            min-width: 200px;
            display: none;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s;
        }

        .dropdown-menu.show {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: #666;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .dropdown-menu a:first-child {
            border-radius: 8px 8px 0 0;
        }

        .dropdown-menu a:last-child {
            border-radius: 0 0 8px 8px;
            color: #ef4444;
        }

        .dropdown-menu a:hover {
            background: #f5f5f5;
            color: #1a1a1a;
        }

        .dropdown-menu a:last-child:hover {
            color: #ef4444;
        }

        /* Mobile Menu Toggle */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #1a1a1a;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                position: fixed;
                top: 65px;
                left: 0;
                right: 0;
                background: #fff;
                flex-direction: column;
                padding: 1rem;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                display: none;
            }

            .nav-links.show {
                display: flex;
            }

            .mobile-toggle {
                display: block;
            }

            .user-menu {
                order: -1;
            }
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 5%;
        }

        /* Utility Classes */
        .btn {
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            display: inline-block;
        }

        .btn-primary {
            background: #1a1a1a;
            color: #fff;
        }

        .btn-primary:hover {
            background: #333;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: transparent;
            color: #1a1a1a;
            border: 1px solid #e0e0e0;
        }

        .btn-secondary:hover {
            border-color: #1a1a1a;
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <nav class="header-nav">
        <div class="nav-container">
            <a href="<?php echo $is_logged_in ? '../' . $user_role . '/dashboard.php' : '../index.php'; ?>" class="logo">
                TherapyConnect
            </a>

            <?php if ($is_logged_in): ?>
                <button class="mobile-toggle" onclick="toggleMobileMenu()">☰</button>
                <div class="nav-links" id="navLinks">
                    <a href="../<?php echo $user_role; ?>/dashboard.php">Dashboard</a>
                    
                    <?php if ($user_role === 'patient'): ?>
                        <a href="../shared/appointments.php">Appointments</a>
                    <?php elseif ($user_role === 'therapist'): ?>
                        <a href="../therapist/patients.php">Patients</a>
                        <a href="../shared/appointments.php">Appointments</a>
                    <?php elseif ($user_role === 'admin'): ?>
                        <a href="../admin/manage-users.php">Manage Users</a>
                    <?php endif; ?>
                    
                    <a href="../shared/messages.php" class="message-badge">
                        Messages
                        <?php if ($unread_count > 0): ?>
                            <span class="badge-count"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="user-menu">
                        <div class="user-trigger" onclick="toggleUserMenu()">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                            <span><?php echo htmlspecialchars($user_name); ?></span>
                        </div>
                        <div class="dropdown-menu" id="userDropdown">
                            <a href="../<?php echo $user_role; ?>/profile.php">Profile</a>
                            <a href="../auth/logout.php">Logout</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="nav-links">
                    <a href="../auth/login.php">Login</a>
                    <a href="../auth/register.php" class="btn btn-primary">Get Started</a>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <script>
        // Toggle user dropdown menu
        function toggleUserMenu() {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Toggle mobile menu
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            if (navLinks) {
                navLinks.classList.toggle('show');
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            const dropdown = document.getElementById('userDropdown');
            
            if (userMenu && dropdown && !userMenu.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Set active link based on current page
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-links a:not(.user-trigger)');
            
            navLinks.forEach(link => {
                if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
                    link.classList.add('active');
                }
            });
        });
    </script>