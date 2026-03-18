<?php
// pages/menu.php
require_once '../includes/header.php';
$conn = getConnection();

$msg = '';

// Add/Edit item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_item'])) {
        $name   = trim($_POST['name']);
        $cat    = (int)$_POST['category_id'];
        $price  = (float)$_POST['price'];
        $desc   = trim($_POST['description']);
        $avail  = isset($_POST['is_available']) ? 1 : 0;
        $id     = (int)($_POST['item_id'] ?? 0);

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE menu_items SET name=?,category_id=?,price=?,description=?,is_available=? WHERE id=?");
            $stmt->bind_param("sidsii", $name, $cat, $price, $desc, $avail, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO menu_items (name,category_id,price,description,is_available) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sidsi", $name, $cat, $price, $desc, $avail);
        }
        $stmt->execute();
        $msg = 'success:' . ($id > 0 ? 'កែប្រែម្ហូបជោគជ័យ!' : 'បន្ថែមម្ហូបជោគជ័យ!');
    }
    if (isset($_POST['delete_item'])) {
        $id = (int)$_POST['item_id'];
        $conn->query("DELETE FROM menu_items WHERE id=$id");
        $msg = 'success:លុបម្ហូបជោគជ័យ!';
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$catArr = [];
while ($c = $categories->fetch_assoc()) $catArr[] = $c;

$items = $conn->query("
    SELECT m.*, c.name as cat_name
    FROM menu_items m
    LEFT JOIN categories c ON m.category_id = c.id
    ORDER BY c.name, m.name
");
$msgParts = $msg ? explode(':', $msg, 2) : null;
?>

<script>document.getElementById('pageTitle').textContent = 'គ្រប់គ្រងម៉ឺនុយ';</script>

<?php if ($msgParts): ?>
<div class="alert alert-<?= $msgParts[0]==='success'?'success':'danger' ?>">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msgParts[1]) ?>
</div>
<?php endif; ?>

<div class="flex-between" style="margin-bottom:20px">
    <div></div>
    <button class="btn btn-primary" onclick="openItemModal()">
        <i class="fas fa-plus"></i> បន្ថែមម្ហូបថ្មី
    </button>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-utensils" style="color:var(--primary)"></i> បញ្ជីម្ហូប</span>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>ឈ្មោះម្ហូប</th><th>ប្រភេទ</th>
                        <th>តម្លៃ</th><th>ស្ថានភាព</th><th>សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i=1; while($row = $items->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($row['name']) ?></strong>
                        <?php if ($row['description']): ?>
                        <div class="text-muted"><?= htmlspecialchars(substr($row['description'], 0, 50)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['cat_name'] ?? '-') ?></td>
                    <td><strong style="color:var(--primary)">$<?= number_format($row['price'],2) ?></strong></td>
                    <td>
                        <span class="badge <?= $row['is_available'] ? 'badge-available' : 'badge-cancelled' ?>">
                            <?= $row['is_available'] ? 'មាន' : 'អស់' ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:6px">
                        <button class="btn btn-outline btn-sm"
                            onclick="openItemModal(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', <?= $row['category_id'] ?>, <?= $row['price'] ?>, '<?= addslashes($row['description']) ?>', <?= $row['is_available'] ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('ប្រាកដជាលុប?')">
                            <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                            <button type="submit" name="delete_item" class="btn btn-danger btn-sm">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="itemModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title" id="itemModalTitle">បន្ថែមម្ហូបថ្មី</span>
            <button class="modal-close" onclick="closeItemModal()">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="item_id" id="fItemId" value="0">
            <div class="form-group">
                <label class="form-label">ឈ្មោះម្ហូប <span style="color:red">*</span></label>
                <input type="text" name="name" id="fName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">ប្រភេទ</label>
                <select name="category_id" id="fCat" class="form-control">
                    <?php foreach ($catArr as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">តម្លៃ ($) <span style="color:red">*</span></label>
                <input type="number" name="price" id="fPrice" class="form-control" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label class="form-label">ការពិពណ៌នា</label>
                <textarea name="description" id="fDesc" class="form-control" rows="2" placeholder="ពិពណ៌នាអំពីម្ហូប..."></textarea>
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer">
                    <input type="checkbox" name="is_available" id="fAvail" checked>
                    <span>មានលក់ (Available)</span>
                </label>
            </div>
            <button type="submit" name="save_item" class="btn btn-primary" style="width:100%; justify-content:center">
                <i class="fas fa-save"></i> រក្សាទុក
            </button>
        </form>
    </div>
</div>

<script>
function openItemModal(id=0, name='', catId=1, price='', desc='', avail=1) {
    document.getElementById('itemModalTitle').textContent = id > 0 ? 'កែប្រែម្ហូប' : 'បន្ថែមម្ហូបថ្មី';
    document.getElementById('fItemId').value = id;
    document.getElementById('fName').value   = name;
    document.getElementById('fCat').value    = catId;
    document.getElementById('fPrice').value  = price;
    document.getElementById('fDesc').value   = desc;
    document.getElementById('fAvail').checked = avail == 1;
    document.getElementById('itemModal').classList.add('open');
}
function closeItemModal() {
    document.getElementById('itemModal').classList.remove('open');
}
document.getElementById('itemModal').addEventListener('click', function(e){
    if (e.target===this) closeItemModal();
});
</script>

<?php $conn->close(); require_once '../includes/footer.php'; ?>
