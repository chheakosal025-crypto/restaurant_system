<?php
// pages/tables.php
require_once '../includes/header.php';
$conn = getConnection();

$msg = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $id     = (int)$_POST['table_id'];
        $status = $_POST['status'];
        $allowed = ['available','occupied','reserved'];
        if (in_array($status, $allowed)) {
            $stmt = $conn->prepare("UPDATE restaurant_tables SET status=? WHERE id=?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            $msg = 'success:ស្ថានភាពតុត្រូវបានធ្វើបច្ចុប្បន្នភាព!';
        }
    }
    if (isset($_POST['add_table'])) {
        $num = (int)$_POST['table_number'];
        $cap = (int)$_POST['capacity'];
        $check = $conn->prepare("SELECT id FROM restaurant_tables WHERE table_number=?");
        $check->bind_param("i",$num); $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = 'error:លេខតុនេះមានរួចហើយ!';
        } else {
            $stmt = $conn->prepare("INSERT INTO restaurant_tables (table_number, capacity) VALUES (?,?)");
            $stmt->bind_param("ii", $num, $cap);
            $stmt->execute();
            $msg = 'success:បន្ថែមតុជោគជ័យ!';
        }
    }
    if (isset($_POST['delete_table'])) {
        $id = (int)$_POST['table_id'];
        $conn->query("DELETE FROM restaurant_tables WHERE id=$id");
        $msg = 'success:លុបតុជោគជ័យ!';
    }
}

$tables = $conn->query("SELECT * FROM restaurant_tables ORDER BY table_number");
$conn->close();

$msgParts = $msg ? explode(':', $msg, 2) : null;
?>

<script>document.getElementById('pageTitle').textContent = 'គ្រប់គ្រងតុ';</script>

<?php if ($msgParts): ?>
<div class="alert alert-<?= $msgParts[0] === 'success' ? 'success' : 'danger' ?>">
    <i class="fas fa-<?= $msgParts[0] === 'success' ? 'check-circle' : 'times-circle' ?>"></i>
    <?= htmlspecialchars($msgParts[1]) ?>
</div>
<?php endif; ?>

<!-- Add Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-plus-circle" style="color:var(--primary)"></i> បន្ថែមតុថ្មី</span>
    </div>
    <div class="card-body">
        <form method="POST" style="display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end">
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:160px">
                <label class="form-label">លេខតុ</label>
                <input type="number" name="table_number" class="form-control" placeholder="ឧ. 9" min="1" required>
            </div>
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:160px">
                <label class="form-label">ចំណុះ (នាក់)</label>
                <input type="number" name="capacity" class="form-control" placeholder="ឧ. 4" min="1" max="20" value="4" required>
            </div>
            <button type="submit" name="add_table" class="btn btn-primary">
                <i class="fas fa-plus"></i> បន្ថែម
            </button>
        </form>
    </div>
</div>

<!-- Tables Map -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-map" style="color:var(--primary)"></i> ផែនទីតុ</span>
        <div style="display:flex; gap:10px; flex-wrap:wrap">
            <span class="badge badge-available">✓ ទំនេរ</span>
            <span class="badge badge-occupied">● មានភ្ញៀវ</span>
            <span class="badge badge-reserved">◈ Reserved</span>
        </div>
    </div>
    <div class="card-body">
        <div class="tables-grid">
            <?php while ($t = $tables->fetch_assoc()): ?>
            <div class="table-box <?= $t['status'] ?>" onclick="openTableModal(<?= $t['id'] ?>, <?= $t['table_number'] ?>, '<?= $t['status'] ?>', <?= $t['capacity'] ?>)">
                <div class="table-icon">
                    <?= $t['status'] === 'occupied' ? '🔴' : ($t['status'] === 'reserved' ? '🟡' : '🟢') ?>
                </div>
                <div class="table-num">តុ <?= $t['table_number'] ?></div>
                <div class="table-cap"><?= $t['capacity'] ?> នាក់</div>
                <div class="mt-1">
                    <span class="badge badge-<?= $t['status'] ?>"><?= $t['status'] ?></span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="tableModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">តុ #</span>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="table_id" id="modalTableId">
            <div class="form-group">
                <label class="form-label">ប្តូរស្ថានភាព</label>
                <select name="status" id="modalStatus" class="form-control">
                    <option value="available">🟢 ទំនេរ (Available)</option>
                    <option value="occupied">🔴 មានភ្ញៀវ (Occupied)</option>
                    <option value="reserved">🟡 Reserved</option>
                </select>
            </div>
            <div style="display:flex; gap:10px; justify-content:space-between">
                <button type="submit" name="update_status" class="btn btn-primary">
                    <i class="fas fa-save"></i> រក្សាទុក
                </button>
                <button type="submit" name="delete_table" class="btn btn-danger"
                    onclick="return confirm('ប្រាកដជាលុបតុនេះ?')">
                    <i class="fas fa-trash"></i> លុប
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openTableModal(id, num, status, cap) {
    document.getElementById('modalTitle').textContent = 'តុ ' + num + ' (' + cap + ' នាក់)';
    document.getElementById('modalTableId').value = id;
    document.getElementById('modalStatus').value = status;
    document.getElementById('tableModal').classList.add('open');
}
function closeModal() {
    document.getElementById('tableModal').classList.remove('open');
}
document.getElementById('tableModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php require_once '../includes/footer.php'; ?>
