<?php
// index.php - Dashboard
require_once 'includes/header.php';
$conn = getConnection();

// Stats queries
$total_orders   = $conn->query("SELECT COUNT(*) as c FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];
$total_revenue  = $conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM orders WHERE status='paid' AND DATE(created_at)=CURDATE()")->fetch_assoc()['s'];
$available_tables = $conn->query("SELECT COUNT(*) as c FROM restaurant_tables WHERE status='available'")->fetch_assoc()['c'];
$pending_orders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status IN('pending','preparing')")->fetch_assoc()['c'];

// Recent orders
$recent = $conn->query("
    SELECT o.id, o.customer_name, o.status, o.total_amount, o.created_at,
           t.table_number
    FROM orders o
    LEFT JOIN restaurant_tables t ON o.table_id = t.id
    ORDER BY o.created_at DESC LIMIT 8
");
$conn->close();
?>

<script>document.getElementById('pageTitle').textContent = 'Dashboard';</script>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <div class="stat-num"><?= $total_orders ?></div>
            <div class="stat-label">Order ថ្ងៃនេះ</div>
        </div>
    </div>
    <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-info">
            <div class="stat-num">$<?= number_format($total_revenue, 2) ?></div>
            <div class="stat-label">ចំណូលថ្ងៃនេះ</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-chair"></i></div>
        <div class="stat-info">
            <div class="stat-num"><?= $available_tables ?></div>
            <div class="stat-label">តុទំនេរ</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <div class="stat-num"><?= $pending_orders ?></div>
            <div class="stat-label">Order កំពុងដំណើរ</div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-history" style="color:var(--primary)"></i> Order ថ្មីៗ</span>
        <a href="pages/orders.php" class="btn btn-outline btn-sm">មើលទាំងអស់</a>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>អតិថិជន</th>
                        <th>តុ</th>
                        <th>ស្ថានភាព</th>
                        <th>សរុប</th>
                        <th>ម៉ោង</th>
                        <th>សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $recent->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?= $row['id'] ?></strong></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?: 'Guest') ?></td>
                    <td>តុ <?= $row['table_number'] ?? '-' ?></td>
                    <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                    <td><strong>$<?= number_format($row['total_amount'], 2) ?></strong></td>
                    <td class="text-muted"><?= date('H:i', strtotime($row['created_at'])) ?></td>
                    <td>
                        <a href="pages/orders.php?view=<?= $row['id'] ?>" class="btn btn-outline btn-sm">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
