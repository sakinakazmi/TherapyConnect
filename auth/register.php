<?php
/**
 * Registration Page
 * Handles user registration for patients and therapists
 */

session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: ../" . $_SESSION['role'] . "/dashboard.php");
    exit();
}

require_once '../config/db.php';

$errors = [];
$success = '';
$role = isset($_GET['role']) ? $_GET['role'] : 'patient';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_role = sanitize_input($_POST['role']);
    $phone = sanitize_input($_POST['phone']);
    
    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!validate_email($email)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Email already registered";
        }
        mysqli_stmt_close($stmt);
    }
    
    // Insert user if no errors
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $status = ($user_role === 'therapist') ? 'pending' : 'active';
        
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role, status, phone) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $name, $email, $hashed_password, $user_role, $status, $phone);
        
        if (mysqli_stmt_execute($stmt)) {
            $user_id = mysqli_insert_id($conn);
            
            // If therapist, insert additional therapist data
            if ($user_role === 'therapist') {
                $specialization = sanitize_input($_POST['specialization']);
                $license_number = sanitize_input($_POST['license_number']);
                $bio = sanitize_input($_POST['bio']);
                $experience = intval($_POST['experience']);
                $hourly_rate = floatval($_POST['hourly_rate']);
                
                $stmt2 = mysqli_prepare($conn, "INSERT INTO therapists (user_id, specialization, license_number, bio, experience, hourly_rate) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt2, "isssis", $user_id, $specialization, $license_number, $bio, $experience, $hourly_rate);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
                
                $success = "Registration successful! Your account is pending approval. You will receive an email once approved.";
            } else {
                $success = "Registration successful! You can now login.";
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}

$page_title = "Register";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - TherapyConnect</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .auth-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 5%;
        }

        .auth-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 500px;
            padding: 2.5rem;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .auth-logo {
            font-size: 1.75rem;
            font-weight: 600;
            color: #1a1a1a;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 0.5rem;
        }

        .auth-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1a1a1a;
        }

        .auth-subtitle {
            color: #666;
            font-size: 0.95rem;
        }

        .role-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .role-option {
            flex: 1;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .role-option input {
            display: none;
        }

        .role-option:hover {
            border-color: #1a1a1a;
        }

        .role-option input:checked + label {
            background: #1a1a1a;
            color: #fff;
        }

        .role-option label {
            cursor: pointer;
            font-weight: 500;
            display: block;
            padding: 0.5rem;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #1a1a1a;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #1a1a1a;
            box-shadow: 0 0 0 3px rgba(26, 26, 26, 0.05);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .therapist-fields {
            display: none;
        }

        .therapist-fields.show {
            display: block;
        }

        .btn-submit {
            width: 100%;
            padding: 0.875rem;
            background: #1a1a1a;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            background: #333;
            transform: translateY(-1px);
        }

        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
            font-size: 0.9rem;
        }

        .auth-footer a {
            color: #1a1a1a;
            text-decoration: none;
            font-weight: 500;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .auth-card {
                padding: 2rem 1.5rem;
            }
            
            .role-selector {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="../index.php" class="auth-logo">TherapyConnect</a>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join our community today</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <div class="role-selector">
                    <div class="role-option">
                        <input type="radio" name="role" id="patient" value="patient" <?php echo $role === 'patient' ? 'checked' : ''; ?> onchange="toggleTherapistFields()">
                        <label for="patient">Patient</label>
                    </div>
                    <div class="role-option">
                        <input type="radio" name="role" id="therapist" value="therapist" <?php echo $role === 'therapist' ? 'checked' : ''; ?> onchange="toggleTherapistFields()">
                        <label for="therapist">Therapist</label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-input" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-input" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" class="form-input" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-input" required minlength="6">
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-input" required minlength="6">
                </div>

                <div id="therapistFields" class="therapist-fields <?php echo $role === 'therapist' ? 'show' : ''; ?>">
                    <div class="form-group">
                        <label class="form-label">Specialization *</label>
                        <input type="text" name="specialization" class="form-input" placeholder="e.g., Anxiety & Depression">
                    </div>

                    <div class="form-group">
                        <label class="form-label">License Number *</label>
                        <input type="text" name="license_number" class="form-input" placeholder="e.g., LIC-2024-001">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Years of Experience *</label>
                        <input type="number" name="experience" class="form-input" min="0" placeholder="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Hourly Rate ($) *</label>
                        <input type="number" name="hourly_rate" class="form-input" min="0" step="0.01" placeholder="100.00">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-textarea" placeholder="Tell us about yourself and your approach to therapy..."></textarea>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Create Account</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <script>
        function toggleTherapistFields() {
            const therapistFields = document.getElementById('therapistFields');
            const isTherapist = document.getElementById('therapist').checked;
            
            if (isTherapist) {
                therapistFields.classList.add('show');
                // Make therapist fields required
                therapistFields.querySelectorAll('input[required]').forEach(input => {
                    input.setAttribute('required', 'required');
                });
            } else {
                therapistFields.classList.remove('show');
                // Remove required attribute from therapist fields
                therapistFields.querySelectorAll('input').forEach(input => {
                    input.removeAttribute('required');
                });
            }
        }

        // Client-side validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });

        // Initialize on page load
        toggleTherapistFields();
    </script>
</body>
</html>