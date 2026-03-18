<?php
// pages/orders.php  (v2 — search & filter + bill link)
require_once '../includes/header.php';
$conn = getConnection();
$msg = '';

// ---- Create new order ----
if (isset($_POST['create_order'])) {
    $table_id = (int)$_POST['table_id'];
    $cname    = trim($_POST['customer_name']);
    $notes    = trim($_POST['notes']);
    $items    = $_POST['items'] ?? [];
    $qtys     = $_POST['quantities'] ?? [];

    if (empty($items)) {
        $msg = 'error:សូមជ្រើសរើសម្ហូបយ៉ាងហោចណាស់ 1!';
    } else {
        $stmt = $conn->prepare("INSERT INTO orders (table_id, customer_name, notes, status) VALUES (?,?,?,'pending')");
        $stmt->bind_param("iss", $table_id, $cname, $notes);
        $stmt->execute();
        $order_id = $conn->insert_id;

        $total = 0;
        foreach ($items as $k => $item_id) {
            $item_id = (int)$item_id;
            $qty = max(1, (int)($qtys[$k] ?? 1));
            $price = (float)$conn->query("SELECT price FROM menu_items WHERE id=$item_id")->fetch_assoc()['price'];
            $total += $price * $qty;
            $stmt2 = $conn->prepare("INSERT INTO order_items (order_id,menu_item_id,quantity,unit_price) VALUES (?,?,?,?)");
            $stmt2->bind_param("iiid", $order_id, $item_id, $qty, $price);
            $stmt2->execute();
        }
        $conn->query("UPDATE orders SET total_amount=$total WHERE id=$order_id");
        if ($table_id) $conn->query("UPDATE restaurant_tables SET status='occupied' WHERE id=$table_id");
        $msg = 'success:បង្កើត Order #'.$order_id.' ជោគជ័យ!';
    }
}

// ---- Update order status ----
if (isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['new_status'];
    if (in_array($status, ['pending','preparing','served','paid','cancelled'])) {
        $conn->query("UPDATE orders SET status='$status' WHERE id=$oid");
        if (in_array($status, ['paid','cancelled'])) {
            $tbl = $conn->query("SELECT table_id FROM orders WHERE id=$oid")->fetch_assoc()['table_id'];
            if ($tbl) $conn->query("UPDATE restaurant_tables SET status='available' WHERE id=$tbl");
        }
        $msg = 'success:ធ្វើបច្ចុប្បន្នភាព Order ជោគជ័យ!';
    }
}

// ---- Delete order ----
if (isset($_POST['delete_order'])) {
    $oid = (int)$_POST['order_id'];
    $tbl = $conn->query("SELECT table_id FROM orders WHERE id=$oid")->fetch_assoc()['table_id'] ?? null;
    $conn->query("DELETE FROM orders WHERE id=$oid");
    if ($tbl) $conn->query("UPDATE restaurant_tables SET status='available' WHERE id=$tbl");
    $msg = 'success:លុប Order ជោគជ័យ!';
}

// ---- Search & Filter ----
$search        = trim($_GET['search'] ?? '');
$filter_status = $_GET['status'] ?? '';
$filter_date   = $_GET['date'] ?? '';

$where = "WHERE 1=1";
if ($search)        $where .= " AND (o.customer_name LIKE '%".mysqli_real_escape_string($conn,$search)."%' OR CAST(o.id AS CHAR) LIKE '%".mysqli_real_escape_string($conn,$search)."%')";
if ($filter_status) $where .= " AND o.status='".mysqli_real_escape_string($conn,$filter_status)."'";
if ($filter_date)   $where .= " AND DATE(o.created_at)='".mysqli_real_escape_string($conn,$filter_date)."'";

$orders = $conn->query("
    SELECT o.*, t.table_number FROM orders o
    LEFT JOIN restaurant_tables t ON o.table_id=t.id
    $where ORDER BY o.created_at DESC LIMIT 100
");

$tables_avail = $conn->query("SELECT * FROM restaurant_tables WHERE status='available' ORDER BY table_number");
$menu_items   = $conn->query("SELECT m.*, c.name as cat FROM menu_items m LEFT JOIN categories c ON m.category_id=c.id WHERE m.is_available=1 ORDER BY c.name, m.name");
$menuArr = [];
while ($mi = $menu_items->fetch_assoc()) $menuArr[] = $mi;

// View single order
$viewOrder = null; $viewItems = null;
if (isset($_GET['view'])) {
    $vid = (int)$_GET['view'];
    $viewOrder = $conn->query("SELECT o.*,t.table_number FROM orders o LEFT JOIN restaurant_tables t ON o.table_id=t.id WHERE o.id=$vid")->fetch_assoc();
    if ($viewOrder) $viewItems = $conn->query("SELECT oi.*,m.name FROM order_items oi JOIN menu_items m ON oi.menu_item_id=m.id WHERE oi.order_id=$vid");
}

$msgParts = $msg ? explode(':', $msg, 2) : null;
$conn->close();
?>

<script>document.getElementById('pageTitle').textContent = 'ការបញ្ជាទិញ';</script>

<?php if ($msgParts): ?>
<div class="alert alert-<?= $msgParts[0]==='success'?'success':'danger' ?>">
    <i class="fas fa-<?= $msgParts[0]==='success'?'check-circle':'times-circle' ?>"></i>
    <?= htmlspecialchars($msgParts[1]) ?>
</div>
<?php endif; ?>

<?php if ($viewOrder): ?>
<!-- ORDER DETAIL VIEW -->
<div class="card">
    <div class="card-header">
        <span class="card-title">📋 Order #<?= $viewOrder['id'] ?> — <?= htmlspecialchars($viewOrder['customer_name'] ?: 'Guest') ?></span>
        <div style="display:flex; gap:8px">
            <a href="bill.php?id=<?= $viewOrder['id'] ?>" target="_blank" class="btn btn-gold btn-sm">
                <i class="fas fa-print"></i> វិក័យប័ត្រ
            </a>
            <a href="orders.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> ត្រឡប់</a>
        </div>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:16px; margin-bottom:20px">
            <div><p class="text-muted">តុ</p><strong>តុ <?= $viewOrder['table_number'] ?? '-' ?></strong></div>
            <div><p class="text-muted">ស្ថានភាព</p><span class="badge badge-<?= $viewOrder['status'] ?>"><?= $viewOrder['status'] ?></span></div>
            <div><p class="text-muted">ម៉ោង</p><strong><?= date('d/m/Y H:i', strtotime($viewOrder['created_at'])) ?></strong></div>
            <div><p class="text-muted">ចំណាំ</p><strong><?= htmlspecialchars($viewOrder['notes'] ?: '-') ?></strong></div>
        </div>
        <table>
            <thead><tr><th>ម្ហូប</th><th>ចំនួន</th><th>តម្លៃ/ចាន</th><th>សរុប</th></tr></thead>
            <tbody>
            <?php while ($oi = $viewItems->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($oi['name']) ?></td>
                <td><?= $oi['quantity'] ?></td>
                <td>$<?= number_format($oi['unit_price'],2) ?></td>
                <td><strong>$<?= number_format($oi['subtotal'],2) ?></strong></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;font-weight:700;padding:12px 16px">💰 សរុបទាំងអស់:</td>
                    <td style="font-weight:700;color:var(--primary);font-size:1.1rem;padding:12px 16px">$<?= number_format($viewOrder['total_amount'],2) ?></td>
                </tr>
            </tfoot>
        </table>
        <?php if (!in_array($viewOrder['status'],['paid','cancelled'])): ?>
        <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border)">
            <form method="POST" style="display:flex; gap:10px; flex-wrap:wrap">
                <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                <select name="new_status" class="form-control" style="flex:1; min-width:180px">
                    <option value="pending"   <?= $viewOrder['status']==='pending'  ?'selected':'' ?>>⏳ Pending</option>
                    <option value="preparing" <?= $viewOrder['status']==='preparing'?'selected':'' ?>>👨‍🍳 Preparing</option>
                    <option value="served"    <?= $viewOrder['status']==='served'   ?'selected':'' ?>>✅ Served</option>
                    <option value="paid">💰 Paid</option>
                    <option value="cancelled">❌ Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="btn btn-primary">
                    <i class="fas fa-sync"></i> ធ្វើបច្ចុប្បន្នភាព
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- ORDER LIST VIEW -->

<!-- Search & Filter Bar -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body">
        <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end">
            <div class="form-group" style="margin:0; flex:2; min-width:180px">
                <label class="form-label"><i class="fas fa-search"></i> ស្វែងរក</label>
                <input type="text" name="search" class="form-control"
                    placeholder="ស្វែងរក Order # ឬ ឈ្មោះ..."
                    value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:140px">
                <label class="form-label"><i class="fas fa-filter"></i> ស្ថានភាព</label>
                <select name="status" class="form-control">
                    <option value="">-- ទាំងអស់ --</option>
                    <?php foreach (['pending','preparing','served','paid','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_status===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:140px">
                <label class="form-label"><i class="fas fa-calendar-alt"></i> ថ្ងៃ</label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div style="display:flex; gap:8px">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> ស្វែង</button>
                <?php if ($search || $filter_status || $filter_date): ?>
                <a href="orders.php" class="btn btn-outline"><i class="fas fa-times"></i> លុបតម្រង</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="flex-between" style="margin-bottom:16px">
    <div class="text-muted" style="font-size:.84rem">
        <?php if ($search||$filter_status||$filter_date): ?>
        <i class="fas fa-filter"></i> កំពុងត្រង
        <?php endif; ?>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('newOrderModal').classList.add('open')">
        <i class="fas fa-plus"></i> Order ថ្មី
    </button>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-clipboard-list" style="color:var(--primary)"></i> បញ្ជី Order</span>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>អតិថិជន</th><th>តុ</th><th>ស្ថានភាព</th><th>សរុប</th><th>ម៉ោង</th><th>សកម្មភាព</th></tr>
                </thead>
                <tbody>
                <?php
                $count = 0;
                while ($o = $orders->fetch_assoc()):
                    $count++;
                ?>
                <tr>
                    <td><strong>#<?= $o['id'] ?></strong></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?: 'Guest') ?></td>
                    <td>តុ <?= $o['table_number'] ?? '-' ?></td>
                    <td><span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
                    <td><strong style="color:var(--primary)">$<?= number_format($o['total_amount'],2) ?></strong></td>
                    <td class="text-muted" style="font-size:.8rem"><?= date('d/m H:i', strtotime($o['created_at'])) ?></td>
                    <td style="display:flex; gap:5px; flex-wrap:nowrap">
                        <a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-outline btn-sm" title="មើល">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="bill.php?id=<?= $o['id'] ?>" target="_blank" class="btn btn-gold btn-sm" title="វិក័យប័ត្រ">
                            <i class="fas fa-receipt"></i>
                        </a>
                        <?php if (!in_array($o['status'],['paid','cancelled'])): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('ប្រាកដជាលុប?')">
                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                            <button type="submit" name="delete_order" class="btn btn-danger btn-sm">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count===0): ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--text-muted)">
                    <div style="font-size:2.5rem; margin-bottom:10px">📭</div>
                    គ្មានលទ្ធផលស្វែងរក
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Order Modal -->
<div class="modal-overlay" id="newOrderModal">
    <div class="modal-box" style="max-width:680px">
        <div class="modal-header">
            <span class="modal-title">🍽️ Order ថ្មី</span>
            <button class="modal-close" onclick="document.getElementById('newOrderModal').classList.remove('open')">✕</button>
        </div>
        <form method="POST">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px">
                <div class="form-group">
                    <label class="form-label">តុ</label>
                    <select name="table_id" class="form-control">
                        <option value="0">-- គ្មានតុ --</option>
                        <?php while ($t = $tables_avail->fetch_assoc()): ?>
                        <option value="<?= $t['id'] ?>">តុ <?= $t['table_number'] ?> (<?= $t['capacity'] ?> នាក់)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">ឈ្មោះអតិថិជន</label>
                    <input type="text" name="customer_name" class="form-control" placeholder="ឧ. លោក សុខា">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">ចំណាំ</label>
                <input type="text" name="notes" class="form-control" placeholder="ចំណាំ​ពិសេស...">
            </div>
            <label class="form-label" style="margin-bottom:10px; display:block">ជ្រើសរើសម្ហូប</label>
            <div style="max-height:280px; overflow-y:auto; border:1.5px solid var(--border); border-radius:8px; padding:12px">
                <?php
                $curCat = '';
                foreach ($menuArr as $mi):
                    if ($mi['cat'] !== $curCat):
                        $curCat = $mi['cat'];
                        echo "<div style='font-weight:700;color:var(--primary);margin:10px 0 6px;font-size:.8rem;text-transform:uppercase'>"
                            . htmlspecialchars($curCat) . "</div>";
                    endif;
                ?>
                <div class="order-item-row">
                    <input type="checkbox" name="items[]" value="<?= $mi['id'] ?>" id="item_<?= $mi['id'] ?>"
                        onchange="toggleQty(this,'qty_<?= $mi['id'] ?>')">
                    <label for="item_<?= $mi['id'] ?>" style="flex:1;cursor:pointer;font-size:.88rem">
                        <?= htmlspecialchars($mi['name']) ?>
                        <span style="color:var(--primary);font-weight:600"> $<?= number_format($mi['price'],2) ?></span>
                    </label>
                    <div class="item-qty-ctrl">
                        <button type="button" class="qty-btn" onclick="changeQty('qty_<?= $mi['id'] ?>',-1)">−</button>
                        <input type="number" name="quantities[]" id="qty_<?= $mi['id'] ?>" value="1" min="1" max="20"
                            style="width:40px;text-align:center;border:1.5px solid var(--border);border-radius:6px;padding:4px;font-size:.85rem" disabled>
                        <button type="button" class="qty-btn" onclick="changeQty('qty_<?= $mi['id'] ?>',1)">+</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" name="create_order" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:18px">
                <i class="fas fa-check"></i> បញ្ជូន Order
            </button>
        </form>
    </div>
</div>

<script>
function toggleQty(cb, id) { document.getElementById(id).disabled = !cb.checked; }
function changeQty(id, d) { const e=document.getElementById(id); const v=parseInt(e.value)+d; if(v>=1&&v<=20) e.value=v; }
document.getElementById('newOrderModal').addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); });
</script>

<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>
