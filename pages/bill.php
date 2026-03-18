<?php
// pages/bill.php - Print Bill / Invoice
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireLogin();

$conn = getConnection();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: orders.php'); exit(); }

$order = $conn->query("
    SELECT o.*, t.table_number
    FROM orders o
    LEFT JOIN restaurant_tables t ON o.table_id = t.id
    WHERE o.id = $id
")->fetch_assoc();

if (!$order) { echo "Order not found."; exit(); }

$items = $conn->query("
    SELECT oi.quantity, oi.unit_price, oi.subtotal, m.name
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    WHERE oi.order_id = $id
");
$itemsArr = [];
while ($row = $items->fetch_assoc()) $itemsArr[] = $row;
$conn->close();
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<title>វិក័យប័ត្រ #<?= $id ?></title>
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Kantumruy Pro', sans-serif;
    background: #f0ebe4;
    display: flex; justify-content: center; align-items: flex-start;
    min-height: 100vh; padding: 30px 20px;
}
.bill {
    background: #fff;
    width: 380px;
    border-radius: 12px;
    box-shadow: 0 8px 40px rgba(0,0,0,.15);
    overflow: hidden;
}
.bill-header {
    background: linear-gradient(135deg, #1a1a2e 0%, #c8392b 100%);
    color: #fff; text-align: center; padding: 28px 20px 22px;
}
.restaurant-name { font-size: 1.4rem; font-weight: 700; letter-spacing: 1px; }
.restaurant-sub  { font-size: .78rem; opacity: .75; margin-top: 4px; }
.bill-body { padding: 20px; }
.bill-meta {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 6px; margin-bottom: 18px;
    background: #f8f5f0; border-radius: 8px; padding: 12px;
}
.meta-label { font-size: .72rem; color: #888; }
.meta-val   { font-size: .85rem; font-weight: 600; }
.divider { border: none; border-top: 1px dashed #ddd; margin: 14px 0; }
.items-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
.items-table th { color: #888; font-size: .72rem; font-weight: 600;
    text-transform: uppercase; padding: 0 0 8px; text-align: left; }
.items-table th:last-child, .items-table td:last-child { text-align: right; }
.items-table td { padding: 7px 0; border-bottom: 1px solid #f5f5f5; vertical-align: top; }
.items-table tr:last-child td { border-bottom: none; }
.item-name { font-weight: 500; }
.item-qty  { color: #888; font-size: .8rem; }
.total-section { background: #1a1a2e; border-radius: 10px; padding: 14px 16px;
    display: flex; justify-content: space-between; align-items: center; margin-top: 16px; }
.total-label { color: rgba(255,255,255,.7); font-size: .85rem; }
.total-amount { color: #d4a017; font-size: 1.4rem; font-weight: 700; }
.status-bar {
    text-align: center; padding: 10px;
    font-size: .8rem; font-weight: 600;
    background: <?= $order['status']==='paid' ? '#27ae60' : '#f39c12' ?>;
    color: #fff; letter-spacing: 1px; text-transform: uppercase;
}
.bill-footer { text-align: center; padding: 16px; color: #aaa; font-size: .78rem; line-height: 1.6; }
.print-btn {
    display: block; width: 100%; padding: 13px;
    background: #c8392b; color: #fff; border: none;
    font-family: 'Kantumruy Pro', sans-serif;
    font-size: .9rem; font-weight: 600; cursor: pointer;
    transition: background .2s;
}
.print-btn:hover { background: #a52d21; }
@media print {
    body { background: #fff; padding: 0; }
    .bill { box-shadow: none; border-radius: 0; width: 100%; }
    .print-btn, .back-btn { display: none !important; }
}
.back-btn {
    display: inline-flex; align-items: center; gap: 6px;
    text-decoration: none; color: #888; font-size: .82rem;
    margin-bottom: 12px;
}
.back-btn:hover { color: #c8392b; }
</style>
</head>
<body>
<div>
<a href="orders.php" class="back-btn">← ត្រឡប់</a>
<div class="bill">
    <div class="bill-header">
        <div class="restaurant-name">🍽️ ភោជនីយដ្ឋានរបស់យើង</div>
        <div class="restaurant-sub">Our Restaurant · Phnom Penh, Cambodia</div>
        <div class="restaurant-sub" style="margin-top:6px; font-size:.7rem">Tel: 012 345 678</div>
    </div>

    <div class="status-bar"><?= $order['status'] === 'paid' ? '✓ បានបង់ប្រាក់' : '⏳ ' . $order['status'] ?></div>

    <div class="bill-body">
        <div class="bill-meta">
            <div>
                <div class="meta-label">វិក័យប័ត្រ #</div>
                <div class="meta-val"><?= str_pad($id, 5, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div>
                <div class="meta-label">តុ</div>
                <div class="meta-val">តុ <?= $order['table_number'] ?? '-' ?></div>
            </div>
            <div>
                <div class="meta-label">អតិថិជន</div>
                <div class="meta-val"><?= htmlspecialchars($order['customer_name'] ?: 'Guest') ?></div>
            </div>
            <div>
                <div class="meta-label">ថ្ងៃម៉ោង</div>
                <div class="meta-val"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></div>
            </div>
        </div>

        <hr class="divider">

        <table class="items-table">
            <thead>
                <tr>
                    <th>ម្ហូប</th>
                    <th style="text-align:center">ចំនួន</th>
                    <th>តម្លៃ</th>
                    <th>សរុប</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($itemsArr as $item): ?>
            <tr>
                <td class="item-name"><?= htmlspecialchars($item['name']) ?></td>
                <td style="text-align:center; color:#888">× <?= $item['quantity'] ?></td>
                <td>$<?= number_format($item['unit_price'], 2) ?></td>
                <td><strong>$<?= number_format($item['subtotal'], 2) ?></strong></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <hr class="divider">

        <!-- Totals -->
        <table style="width:100%; font-size:.85rem">
            <tr>
                <td style="color:#888; padding:3px 0">សរុបរង</td>
                <td style="text-align:right">$<?= number_format($order['total_amount'], 2) ?></td>
            </tr>
            <tr>
                <td style="color:#888; padding:3px 0">ពន្ធ (0%)</td>
                <td style="text-align:right">$0.00</td>
            </tr>
        </table>

        <div class="total-section">
            <div class="total-label">សរុបទាំងអស់</div>
            <div class="total-amount">$<?= number_format($order['total_amount'], 2) ?></div>
        </div>

        <?php if ($order['notes']): ?>
        <div style="margin-top:14px; padding:10px; background:#fffbf0; border-radius:8px; border-left:3px solid #d4a017">
            <div style="font-size:.75rem; color:#888; margin-bottom:3px">ចំណាំ:</div>
            <div style="font-size:.84rem"><?= htmlspecialchars($order['notes']) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <div class="bill-footer">
        <div style="font-size:1.2rem; margin-bottom:6px">🙏</div>
        អរគុណសម្រាប់ការមកទស្សនា!<br>
        Thank you for dining with us!<br>
        <div style="margin-top:8px; font-size:.7rem; letter-spacing:.5px">
            *** វិក័យប័ត្រនេះជាការបញ្ចប់ ***
        </div>
    </div>

    <button class="print-btn" onclick="window.print()">
        🖨️ បោះពុម្ព / Print Bill
    </button>
</div>
</div>
</body>
</html>
