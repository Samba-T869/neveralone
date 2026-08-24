<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$pageTitle = 'Activity Logs';
include __DIR__ . "/../includes/admin_header.php";

$conn = getConnection();

// Handle filters
$search = $_GET['search'] ?? '';
$actionFilter = $_GET['action'] ?? '';
$dateFilter = $_GET['date'] ?? '';

// Get unique actions for the filter dropdown
$actionsResult = $conn->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC");
$actionTypes = $actionsResult->fetch_all(MYSQLI_ASSOC);

// Build the query
$query = "SELECT * FROM activity_logs WHERE 1=1";

if (!empty($search)) {
    $searchEscaped = $conn->real_escape_string($search);
    $query .= " AND (username LIKE '%$searchEscaped%' OR ip_address LIKE '%$searchEscaped%' OR details LIKE '%$searchEscaped%')";
}
if (!empty($actionFilter)) {
    $actionEscaped = $conn->real_escape_string($actionFilter);
    $query .= " AND action = '$actionEscaped'";
}
if (!empty($dateFilter)) {
    $dateEscaped = $conn->real_escape_string($dateFilter);
    $query .= " AND DATE(created_at) = '$dateEscaped'";
}

$query .= " ORDER BY created_at DESC LIMIT 500"; // Limit for performance
$activities = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="admin-table-section">
    <form method="GET" action="index.php" class="admin-filters">
        <input type="hidden" name="page" value="admin_logs">
        
        <div class="filter-group" style="flex:1; min-width:200px;">
            <label>Search Logs</label>
            <input type="text" name="search" placeholder="Username, IP, or details..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="filter-group">
            <label>Action Type</label>
            <select name="action">
                <option value="">All Actions</option>
                <?php foreach($actionTypes as $type): ?>
                    <option value="<?php echo htmlspecialchars($type['action']); ?>" <?php if($actionFilter==$type['action']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($type['action']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Date</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">
        </div>
        
        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Apply Filters</button>
        <?php if(!empty($search) || !empty($actionFilter) || !empty($dateFilter)): ?>
            <a href="index.php?page=admin_logs" class="btn-filter" style="background:#dc3545; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; box-sizing:border-box;"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
    
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($activities)): ?>
                <tr><td colspan="5" style="text-align:center;color:#888;padding:20px;">No activity logs found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?php echo date('Y-m-d H:i:s', strtotime($activity['created_at'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($activity['username']); ?></strong></td>
                        <td><span class="badge" style="background:#e7e9ec; color:#131a22;"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                        <td><?php echo htmlspecialchars($activity['details'] ?? ''); ?></td>
                        <td><small style="font-family:monospace; color:#666;"><?php echo htmlspecialchars($activity['ip_address'] ?? 'unknown'); ?></small></td>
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
