<?php
/**
 * Therapist Profile Page
 * View and edit therapist profile information
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a therapist
check_role('therapist');

$user_id = $_SESSION['user_id'];
$page_title = "My Profile";

$errors = [];
$success = '';

// Get user and therapist data
$stmt = mysqli_prepare($conn, "
    SELECT u.*, t.specialization, t.license_number, t.bio, t.experience, 
           t.education, t.hourly_rate, t.rating, t.total_sessions
    FROM users u
    JOIN therapists t ON u.id = t.user_id
    WHERE u.id = ?
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $specialization = sanitize_input($_POST['specialization']);
    $bio = sanitize_input($_POST['bio']);
    $experience = intval($_POST['experience']);
    $education = sanitize_input($_POST['education']);
    $hourly_rate = floatval($_POST['hourly_rate']);
    
    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!validate_email($email)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email exists for another user
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Email already in use";
        }
        mysqli_stmt_close($stmt);
    }
    
    // Update profile
    if (empty($errors)) {
        // Update users table
        $stmt = mysqli_prepare($conn, "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $phone, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Update therapists table
        $stmt = mysqli_prepare($conn, "UPDATE therapists SET specialization = ?, bio = ?, experience = ?, education = ?, hourly_rate = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "ssissi", $specialization, $bio, $experience, $education, $hourly_rate, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $success = "Profile updated successfully!";
            
            // Refresh user data
            $user['name'] = $name;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['specialization'] = $specialization;
            $user['bio'] = $bio;
            $user['experience'] = $experience;
            $user['education'] = $education;
            $user['hourly_rate'] = $hourly_rate;
        } else {
            $errors[] = "Failed to update profile";
        }
        mysqli_stmt_close($stmt);
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $errors[] = "Current password is incorrect";
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    // Update password
    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Password changed successfully!";
            $user['password'] = $hashed_password;
        } else {
            $errors[] = "Failed to change password";
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<style>
    .profile-container {
        max-width: 900px;
        margin: 0 auto;
    }

    .profile-header {
        text-align: center;
        margin-bottom: 3rem;
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: 600;
        margin: 0 auto 1rem;
    }

    .profile-name {
        font-size: 1.75rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .profile-spec {
        color: #666;
        font-size: 1rem;
        margin-bottom: 0.5rem;
    }

    .profile-rating {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        background: #f9fafb;
        border-radius: 20px;
        font-size: 0.9rem;
    }

    .profile-sections {
        display: grid;
        gap: 2rem;
    }

    .profile-section {
        background: #fff;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 1.5rem;
        color: #1a1a1a;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }

    .form-grid-full {
        grid-column: 1 / -1;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .info-item {
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
    }

    .info-label {
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 0.25rem;
    }

    .info-value {
        font-size: 1rem;
        color: #1a1a1a;
        font-weight: 500;
    }

    .btn-group {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .btn-group {
            flex-direction: column;
        }
    }
</style>

<div class="container">
    <div class="profile-container">
        <div class="profile-header">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </div>
            <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
            <div class="profile-spec"><?php echo htmlspecialchars($user['specialization']); ?></div>
            <div class="profile-rating">
                <span style="color: #fbbf24;">⭐ <?php echo number_format($user['rating'], 1); ?></span>
                <span style="color: #666;">•</span>
                <span style="color: #666;"><?php echo $user['total_sessions']; ?> sessions</span>
            </div>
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

        <div class="profile-sections">
            <!-- Professional Information -->
            <div class="profile-section">
                <div class="section-title">
                    📋 Professional Information
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">License Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['license_number']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Years of Experience</div>
                        <div class="info-value"><?php echo $user['experience']; ?>+ years</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Hourly Rate</div>
                        <div class="info-value">$<?php echo number_format($user['hourly_rate'], 2); ?>/hr</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('M Y', strtotime($user['created_at'])); ?></div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile -->
            <div class="profile-section">
                <div class="section-title">
                    ✏️ Edit Profile
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-input" required value="<?php echo htmlspecialchars($user['name']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group form-grid-full">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" class="form-input" required value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        <div class="form-group form-grid-full">
                            <label class="form-label">Specialization *</label>
                            <input type="text" name="specialization" class="form-input" required value="<?php echo htmlspecialchars($user['specialization']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Years of Experience *</label>
                            <input type="number" name="experience" class="form-input" required min="0" value="<?php echo $user['experience']; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hourly Rate ($) *</label>
                            <input type="number" name="hourly_rate" class="form-input" required min="0" step="0.01" value="<?php echo $user['hourly_rate']; ?>">
                        </div>
                        <div class="form-group form-grid-full">
                            <label class="form-label">Education</label>
                            <input type="text" name="education" class="form-input" value="<?php echo htmlspecialchars($user['education']); ?>">
                        </div>
                        <div class="form-group form-grid-full">
                            <label class="form-label">Professional Bio</label>
                            <textarea name="bio" class="form-textarea" rows="5"><?php echo htmlspecialchars($user['bio']); ?></textarea>
                        </div>
                    </div>
                    <div class="btn-group">
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                        <button type="reset" class="btn btn-secondary">Reset</button>
                    </div>
                </form>
            </div>

            <!-- Change Password -->
            <div class="profile-section">
                <div class="section-title">
                    🔒 Change Password
                </div>
                <form method="POST" action="" id="passwordForm">
                    <div class="form-group">
                        <label class="form-label">Current Password *</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">New Password *</label>
                            <input type="password" name="new_password" class="form-input" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-input" required minlength="6">
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Password form validation
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const newPassword = document.querySelector('input[name="new_password"]').value;
        const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
        
        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New passwords do not match!');
            return false;
        }
        
        if (newPassword.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long!');
            return false;
        }
    });
</script>

<?php include '../includes/footer.php'; ?>