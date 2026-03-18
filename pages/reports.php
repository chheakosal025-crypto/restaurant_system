<?php
// pages/reports.php
require_once '../includes/header.php';
$conn = getConnection();

// Filter by date
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Summary stats
$summary = $conn->query("
    SELECT
        COUNT(*) as total_orders,
        COALESCE(SUM(total_amount),0) as total_revenue,
        COALESCE(AVG(total_amount),0) as avg_order,
        SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) as paid_orders,
        SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM orders
    WHERE DATE(created_at) BETWEEN '$from' AND '$to'
")->fetch_assoc();

// Top selling items
$topItems = $conn->query("
    SELECT m.name, SUM(oi.quantity) as qty_sold, SUM(oi.subtotal) as revenue
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status='paid' AND DATE(o.created_at) BETWEEN '$from' AND '$to'
    GROUP BY m.id, m.name
    ORDER BY qty_sold DESC
    LIMIT 10
");

// Daily revenue (last 7 days)
$daily = $conn->query("
    SELECT DATE(created_at) as day, COALESCE(SUM(total_amount),0) as revenue,COUNT(*) as orders
    FROM orders
    WHERE status='paid' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day
");
$days=[]; $revs=[]; $ords=[];
while ($d = $daily->fetch_assoc()) {
    $days[] = date('d/m', strtotime($d['day']));
    $revs[] = (float)$d['revenue'];
    $ords[] = (int)$d['orders'];
}
$conn->close();
?>

<script>document.getElementById('pageTitle').textContent = 'របាយការណ៍';</script>

<!-- Date Filter -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body">
        <form method="GET" style="display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end">
            <div class="form-group" style="margin:0; flex:1; min-width:140px">
                <label class="form-label">ពី​ថ្ងៃ</label>
                <input type="date" name="from" value="<?= $from ?>" class="form-control">
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:140px">
                <label class="form-label">ដល់ថ្ងៃ</label>
                <input type="date" name="to" value="<?= $to ?>" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> ស្វែងរក</button>
        </form>
    </div>
</div>

<!-- Summary -->
<div class="stats-grid">
    <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-info">
            <div class="stat-num">$<?= number_format($summary['total_revenue'],2) ?></div>
            <div class="stat-label">ចំណូលសរុប</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <div class="stat-num"><?= $summary['total_orders'] ?></div>
            <div class="stat-label">Order សរុប</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-num"><?= $summary['paid_orders'] ?></div>
            <div class="stat-label">Order បានបង់</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-calculator"></i></div>
        <div class="stat-info">
            <div class="stat-num">$<?= number_format($summary['avg_order'],2) ?></div>
            <div class="stat-label">មធ្យម/Order</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1.5fr 1fr; gap:20px">
<!-- Daily Chart -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-chart-line" style="color:var(--primary)"></i> ចំណូល 7 ថ្ងៃចុងក្រោយ</span>
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="180"></canvas>
    </div>
</div>

<!-- Top Items -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-star" style="color:var(--gold)"></i> ម្ហូបលក់ដាច់</span>
    </div>
    <div class="card-body" style="padding:0">
        <table>
            <thead><tr><th>#</th><th>ម្ហូប</th><th>ចំនួន</th><th>ចំណូល</th></tr></thead>
            <tbody>
            <?php $rank=1; while ($ti = $topItems->fetch_assoc()): ?>
            <tr>
                <td>
                    <?php if ($rank <= 3): ?>
                    <span style="font-size:1.1rem"><?= ['🥇','🥈','🥉'][$rank-1] ?></span>
                    <?php else: echo $rank; endif; $rank++; ?>
                </td>
                <td><?= htmlspecialchars($ti['name']) ?></td>
                <td><strong><?= $ti['qty_sold'] ?></strong></td>
                <td style="color:var(--success)">$<?= number_format($ti['revenue'],2) ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($days) ?>,
        datasets: [{
            label: 'ចំណូល ($)',
            data: <?= json_encode($revs) ?>,
            backgroundColor: 'rgba(200,57,43,0.2)',
            borderColor: '#c8392b',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0ebe4' } },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
