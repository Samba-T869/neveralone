<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$pageTitle = 'User Management';
include __DIR__ . "/../includes/admin_header.php";

$conn = getConnection();

// Handle search and filtering
$search = $_GET['search'] ?? '';
$planFilter = $_GET['plan'] ?? '';
$roleFilter = $_GET['role'] ?? '';

// Handle Delete User Action
if (isset($_GET['delete_user'])) {
    $deleteId = (int)$_GET['delete_user'];
    
    // Check if the user is an admin
    $checkAdmin = $conn->query("SELECT is_admin, username FROM users WHERE id = $deleteId")->fetch_assoc();
    
    if ($checkAdmin && !$checkAdmin['is_admin']) {
        $conn->query("DELETE FROM users WHERE id = $deleteId");
        logActivity($_SESSION['admin_id'] ?? 'Admin', 'user_deleted', 'Deleted user: ' . $checkAdmin['username']);
        setFlash("User deleted successfully.", "success");
        redirect("index.php?page=admin_users");
    } else {
        setFlash("Cannot delete admin users.", "error");
    }
}

// Build the query dynamically based on filters
$query = "SELECT u.*, 
          CASE 
              WHEN u.subscription_expiry > NOW() THEN 'active'
              WHEN u.subscription_plan = 'free' THEN 'free'
              ELSE 'expired'
          END as sub_status 
          FROM users u WHERE 1=1";

if (!empty($search)) {
    $searchEscaped = $conn->real_escape_string($search);
    $query .= " AND (u.username LIKE '%$searchEscaped%' OR u.email LIKE '%$searchEscaped%')";
}
if (!empty($planFilter)) {
    $planEscaped = $conn->real_escape_string($planFilter);
    $query .= " AND u.subscription_plan = '$planEscaped'";
}
if (!empty($roleFilter)) {
    $roleVal = $roleFilter === 'admin' ? 1 : 0;
    $query .= " AND u.is_admin = $roleVal";
}

$query .= " ORDER BY u.created_at DESC";
$users = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Function to format time left
function timeLeft($expiryDate) {
    if (!$expiryDate) return 'N/A';
    $now = new DateTime();
    $expiry = new DateTime($expiryDate);
    if ($now > $expiry) return 'Expired';
    $diff = $now->diff($expiry);
    return $diff->days . 'd ' . $diff->h . 'h';
}
?>

<div class="admin-table-section">
    <form method="GET" action="index.php" class="admin-filters">
        <input type="hidden" name="page" value="admin_users">
        
        <div class="filter-group" style="flex:1; min-width:200px;">
            <label>Search Users</label>
            <input type="text" name="search" placeholder="Username or Email..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="filter-group">
            <label>Plan</label>
            <select name="plan">
                <option value="">All Plans</option>
                <option value="free" <?php if($planFilter=='free') echo 'selected'; ?>>Free</option>
                <option value="daily" <?php if($planFilter=='daily') echo 'selected'; ?>>Daily</option>
                <option value="monthly" <?php if($planFilter=='monthly') echo 'selected'; ?>>Monthly</option>
                <option value="yearly" <?php if($planFilter=='yearly') echo 'selected'; ?>>Yearly</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Role</label>
            <select name="role">
                <option value="">All Roles</option>
                <option value="user" <?php if($roleFilter=='user') echo 'selected'; ?>>User</option>
                <option value="admin" <?php if($roleFilter=='admin') echo 'selected'; ?>>Admin</option>
            </select>
        </div>
        
        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Apply Filters</button>
        <?php if(!empty($search) || !empty($planFilter) || !empty($roleFilter)): ?>
            <a href="index.php?page=admin_users" class="btn-filter" style="background:#dc3545; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; box-sizing:border-box;"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
    
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Plan</th>
                    <th>Time Left</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="9" style="text-align:center;color:#888;padding:20px;">No users found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge <?php echo $user['is_admin'] ? 'badge-admin' : 'badge-user'; ?>"><?php echo $user['is_admin'] ? 'admin' : 'user'; ?></span></td>
                        <td><?php echo ucfirst($user['subscription_plan'] ?? 'free'); ?></td>
                        <td><?php echo $user['subscription_expiry'] ? timeLeft($user['subscription_expiry']) : 'N/A'; ?></td>
                        <td>
                            <?php if ($user['sub_status'] === 'active'): ?>
                                <span class="badge badge-active">Active</span>
                            <?php elseif ($user['sub_status'] === 'expired'): ?>
                                <span class="badge badge-expired">Expired</span>
                            <?php else: ?>
                                <span class="badge badge-free">Free</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if (!$user['is_admin']): ?>
                                <a href="index.php?page=admin_users&delete_user=<?php echo $user['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Are you sure you want to completely delete user <?php echo htmlspecialchars($user['username']); ?>?');"><i class="fas fa-trash"></i> Delete</a>
                            <?php else: ?>
                                <span class="badge badge-admin"><i class="fas fa-shield-alt"></i> Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
$conn->close();
include __DIR__ . "/../includes/admin_footer.php"; 
?>
