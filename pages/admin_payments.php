<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$pageTitle = 'Payment Logs';
include __DIR__ . "/../includes/admin_header.php";

$conn = getConnection();

// Handle filters
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$dateFilter = $_GET['date'] ?? '';

// Build the query
$query = "SELECT p.*, u.username FROM payments p 
          JOIN users u ON p.username = u.username 
          WHERE 1=1";

if (!empty($search)) {
    $searchEscaped = $conn->real_escape_string($search);
    $query .= " AND (u.username LIKE '%$searchEscaped%' OR p.payment_reference LIKE '%$searchEscaped%')";
}
if (!empty($statusFilter)) {
    $statusEscaped = $conn->real_escape_string($statusFilter);
    $query .= " AND p.status = '$statusEscaped'";
}
if (!empty($methodFilter)) {
    $methodEscaped = $conn->real_escape_string($methodFilter);
    $query .= " AND p.payment_method = '$methodEscaped'";
}
if (!empty($dateFilter)) {
    $dateEscaped = $conn->real_escape_string($dateFilter);
    $query .= " AND DATE(p.created_at) = '$dateEscaped'";
}

$query .= " ORDER BY p.created_at DESC LIMIT 200"; // limit to 200 for performance on single page
$payments = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Calculate totals based on filters (completed only)
$totalQuery = str_replace("SELECT p.*, u.username", "SELECT SUM(p.amount) as total", $query);
$totalQuery = str_replace("WHERE 1=1", "WHERE 1=1 AND p.status = 'completed'", $totalQuery);
// Remove ORDER BY and LIMIT from sum query
$totalQuery = preg_replace('/ORDER BY.*/', '', $totalQuery);
$filteredTotal = $conn->query($totalQuery)->fetch_assoc()['total'] ?? 0;
?>

<div class="admin-stats" style="grid-template-columns:1fr;">
    <div class="stat-card total-revenue">
        <div class="stat-icon" style="background:rgba(255,255,255,0.2);"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-info">
            <span class="stat-number"><?php echo number_format($filteredTotal, 0); ?> Tsh</span>
            <span class="stat-label">Total Revenue (Based on current filters)</span>
        </div>
    </div>
</div>

<div class="admin-table-section">
    <form method="GET" action="index.php" class="admin-filters">
        <input type="hidden" name="page" value="admin_payments">
        
        <div class="filter-group" style="flex:1; min-width:200px;">
            <label>Search Payments</label>
            <input type="text" name="search" placeholder="Username or Ref ID..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="filter-group">
            <label>Status</label>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="completed" <?php if($statusFilter=='completed') echo 'selected'; ?>>Completed</option>
                <option value="pending" <?php if($statusFilter=='pending') echo 'selected'; ?>>Pending</option>
                <option value="failed" <?php if($statusFilter=='failed') echo 'selected'; ?>>Failed</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Method</label>
            <select name="method">
                <option value="">All Methods</option>
                <option value="tigo_pesa" <?php if($methodFilter=='tigo_pesa') echo 'selected'; ?>>Tigo Pesa</option>
                <option value="m_pesa" <?php if($methodFilter=='m_pesa') echo 'selected'; ?>>M-Pesa</option>
                <option value="airtel_money" <?php if($methodFilter=='airtel_money') echo 'selected'; ?>>Airtel Money</option>
                <option value="halopesa" <?php if($methodFilter=='halopesa') echo 'selected'; ?>>HaloPesa</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Date</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">
        </div>
        
        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Apply Filters</button>
        <?php if(!empty($search) || !empty($statusFilter) || !empty($methodFilter) || !empty($dateFilter)): ?>
            <a href="index.php?page=admin_payments" class="btn-filter" style="background:#dc3545; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; box-sizing:border-box;"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
    
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Reference ID</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                <tr><td colspan="7" style="text-align:center;color:#888;padding:20px;">No payments found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?php echo $payment['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($payment['username']); ?></strong></td>
                        <td><strong><?php echo number_format($payment['amount'], 0); ?> Tsh</strong></td>
                        <td>
                            <i class="fas fa-mobile-alt" style="color:#666; margin-right:4px;"></i>
                            <?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?>
                        </td>
                        <td><small style="font-family:monospace; background:#f0f2f2; padding:2px 6px; border-radius:4px;"><?php echo htmlspecialchars($payment['payment_reference']); ?></small></td>
                        <td>
                            <span class="badge <?php echo $payment['status'] === 'completed' ? 'badge-completed' : ($payment['status'] === 'pending' ? 'badge-pending' : 'badge-failed'); ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d h:i A', strtotime($payment['created_at'])); ?></td>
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
