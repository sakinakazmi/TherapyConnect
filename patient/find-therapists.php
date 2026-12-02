<?php

/**
 * Find Therapists Page
 * Browse and search for therapists
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a patient
check_role('patient');

$user_id = $_SESSION['user_id'];
$page_title = "Find Therapists";

// Get search filters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$specialization = isset($_GET['specialization']) ? sanitize_input($_GET['specialization']) : '';
$sort = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'rating';

// Build query
$query = "
    SELECT u.id, u.name, u.email, t.specialization, t.bio, t.experience, 
           t.hourly_rate, t.rating, t.total_sessions
    FROM users u
    JOIN therapists t ON u.id = t.user_id
    WHERE u.role = 'therapist' AND u.status = 'active'
";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR t.specialization LIKE ? OR t.bio LIKE ?)";
    $search_param = "%$search%";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $params[] = &$search_param;
    $types .= 'sss';
}

if (!empty($specialization)) {
    $query .= " AND t.specialization LIKE ?";
    $spec_param = "%$specialization%";
    $params[] = &$spec_param;
    $types .= 's';
}

// Sorting
switch ($sort) {
    case 'rating':
        $query .= " ORDER BY t.rating DESC, t.total_sessions DESC";
        break;
    case 'experience':
        $query .= " ORDER BY t.experience DESC";
        break;
    case 'price_low':
        $query .= " ORDER BY t.hourly_rate ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY t.hourly_rate DESC";
        break;
    default:
        $query .= " ORDER BY t.rating DESC";
}

// Execute query
$stmt = mysqli_prepare($conn, $query);

if ($stmt === false) {
    die("Error preparing statement: " . mysqli_error($conn));
}

if (!empty($params)) {
    // Create array with types as first element, then references
    $bind_params = array_merge(array($types), $params);
    call_user_func_array(array($stmt, 'bind_param'), $bind_params);
}

if (!mysqli_stmt_execute($stmt)) {
    die("Error executing statement: " . mysqli_stmt_error($stmt));
}

$therapists = mysqli_stmt_get_result($stmt);

if ($therapists === false) {
    die("Error getting results: " . mysqli_stmt_error($stmt));
}

// Get unique specializations for filter
$spec_query = "SELECT DISTINCT specialization FROM therapists ORDER BY specialization";
$spec_result = mysqli_query($conn, $spec_query);

if ($spec_result === false) {
    die("Error fetching specializations: " . mysqli_error($conn));
}

include '../includes/header.php';
?>

<style>
    .search-section {
        background: #fff;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        margin-bottom: 2rem;
    }

    .search-form {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 1rem;
    }

    .search-input-group {
        display: flex;
        gap: 1rem;
    }

    .search-input {
        flex: 1;
        padding: 0.75rem 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 0.95rem;
    }

    .search-input:focus {
        outline: none;
        border-color: #1a1a1a;
    }

    .filter-section {
        display: flex;
        gap: 1rem;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 2rem;
    }

    .filter-label {
        font-weight: 500;
        color: #666;
    }

    .filter-select {
        padding: 0.5rem 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .therapist-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
    }

    .therapist-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        padding: 1.5rem;
        transition: all 0.3s;
    }

    .therapist-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    }

    .therapist-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1rem;
    }

    .therapist-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: 600;
    }

    .therapist-info {
        flex: 1;
        margin-left: 1rem;
    }

    .therapist-name {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .therapist-spec {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .therapist-rating {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
    }

    .rating-stars {
        color: #fbbf24;
    }

    .rating-text {
        color: #666;
    }

    .therapist-bio {
        color: #666;
        font-size: 0.9rem;
        line-height: 1.6;
        margin-bottom: 1rem;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        line-clamp: 3;
        /* Add standard property */
        overflow: hidden;
    }

    .therapist-stats {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 1rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
    }

    .stat-item {
        text-align: center;
    }

    .stat-value {
        font-weight: 600;
        color: #1a1a1a;
        font-size: 1.1rem;
    }

    .stat-label {
        color: #666;
        font-size: 0.8rem;
    }

    .therapist-actions {
        display: flex;
        gap: 0.75rem;
    }

    .btn-book {
        flex: 1;
        padding: 0.75rem;
        background: #1a1a1a;
        color: #fff;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
        text-align: center;
        text-decoration: none;
    }

    .btn-book:hover {
        background: #333;
        transform: translateY(-1px);
    }

    .btn-view {
        padding: 0.75rem 1.5rem;
        background: transparent;
        color: #1a1a1a;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
    }

    .btn-view:hover {
        border-color: #1a1a1a;
    }

    .results-count {
        color: #666;
        font-size: 0.95rem;
        margin-bottom: 1rem;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
    }

    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
    }

    .empty-state-text {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.5rem;
    }

    .empty-state-subtext {
        color: #666;
    }

    @media (max-width: 768px) {
        .therapist-grid {
            grid-template-columns: 1fr;
        }

        .search-form {
            grid-template-columns: 1fr;
        }

        .search-input-group {
            flex-direction: column;
        }

        .therapist-stats {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
</style>

<div class="container">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Find Your Therapist</h1>
    <p style="color: #666; margin-bottom: 2rem;">Browse our network of licensed mental health professionals</p>

    <!-- Search Section -->
    <div class="search-section">
        <form method="GET" action="" class="search-form">
            <div class="search-input-group">
                <input type="text" name="search" class="search-input" placeholder="Search by name, specialization..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="specialization" class="filter-select">
                    <option value="">All Specializations</option>
                    <?php while ($spec = mysqli_fetch_assoc($spec_result)): ?>
                        <option value="<?php echo htmlspecialchars($spec['specialization']); ?>" <?php echo $specialization === $spec['specialization'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($spec['specialization']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <!-- Filters -->
    <div class="filter-section">
        <span class="filter-label">Sort by:</span>
        <select name="sort" class="filter-select" onchange="window.location.href='?search=<?php echo urlencode($search); ?>&specialization=<?php echo urlencode($specialization); ?>&sort=' + this.value">
            <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
            <option value="experience" <?php echo $sort === 'experience' ? 'selected' : ''; ?>>Most Experienced</option>
            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
        </select>
    </div>

    <div class="results-count">
        Found <?php echo mysqli_num_rows($therapists); ?> therapist(s)
    </div>

    <!-- Therapist Grid -->
    <div class="therapist-grid">
        <?php if (mysqli_num_rows($therapists) > 0): ?>
            <?php while ($therapist = mysqli_fetch_assoc($therapists)): ?>
                <div class="therapist-card">
                    <div class="therapist-header">
                        <div class="therapist-avatar">
                            <?php echo strtoupper(substr($therapist['name'], 0, 1)); ?>
                        </div>
                        <div class="therapist-info">
                            <div class="therapist-name"><?php echo htmlspecialchars($therapist['name']); ?></div>
                            <div class="therapist-spec"><?php echo htmlspecialchars($therapist['specialization']); ?></div>
                            <div class="therapist-rating">
                                <span class="rating-stars">⭐ <?php echo number_format($therapist['rating'], 1); ?></span>
                                <span class="rating-text">(<?php echo $therapist['total_sessions']; ?> sessions)</span>
                            </div>
                        </div>
                    </div>

                    <p class="therapist-bio"><?php echo htmlspecialchars($therapist['bio']); ?></p>

                    <div class="therapist-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo $therapist['experience']; ?>+</div>
                            <div class="stat-label">Years Exp.</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">$<?php echo number_format($therapist['hourly_rate'], 0); ?></div>
                            <div class="stat-label">Per Hour</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo $therapist['total_sessions']; ?></div>
                            <div class="stat-label">Sessions</div>
                        </div>
                    </div>

                    <div class="therapist-actions">
                        <a href="book-appointment.php?therapist=<?php echo $therapist['id']; ?>" class="btn-book">Book Session</a>
                        <a href="../shared/messages.php?user=<?php echo $therapist['id']; ?>" class="btn-view">Message</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1;">
                <div class="empty-state">
                    <div class="empty-state-icon">🔍</div>
                    <div class="empty-state-text">No therapists found</div>
                    <div class="empty-state-subtext">Try adjusting your search criteria</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
include '../includes/footer.php';
?>