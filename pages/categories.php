<?php
// pages/categories.php
require_once '../includes/header.php';
$conn = getConnection();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_cat'])) {
        $name = trim($_POST['name']);
        $desc = trim($_POST['description']);
        $id   = (int)($_POST['cat_id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
            $stmt->bind_param("ssi", $name, $desc, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?,?)");
            $stmt->bind_param("ss", $name, $desc);
        }
        $stmt->execute();
        $msg = 'success:' . ($id > 0 ? 'កែប្រែប្រភេទជោគជ័យ!' : 'បន្ថែមប្រភេទជោគជ័យ!');
    }
    if (isset($_POST['delete_cat'])) {
        $id = (int)$_POST['cat_id'];
        // Set menu items category to NULL first
        $conn->query("UPDATE menu_items SET category_id=NULL WHERE category_id=$id");
        $conn->query("DELETE FROM categories WHERE id=$id");
        $msg = 'success:លុបប្រភេទជោគជ័យ!';
    }
}

$cats = $conn->query("
    SELECT c.*, COUNT(m.id) as item_count
    FROM categories c
    LEFT JOIN menu_items m ON c.id = m.category_id
    GROUP BY c.id
    ORDER BY c.name
");
$msgParts = $msg ? explode(':', $msg, 2) : null;
$conn->close();
?>

<script>document.getElementById('pageTitle').textContent = 'ប្រភេទម្ហូប';</script>

<?php if ($msgParts): ?>
<div class="alert alert-<?= $msgParts[0]==='success'?'success':'danger' ?>">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msgParts[1]) ?>
</div>
<?php endif; ?>

<div class="flex-between" style="margin-bottom:20px">
    <div></div>
    <button class="btn btn-primary" onclick="openCatModal()">
        <i class="fas fa-plus"></i> បន្ថែមប្រភេទ
    </button>
</div>

<div class="stats-grid" id="catCards">
<?php
$cats_arr = [];
while ($c = $cats->fetch_assoc()) $cats_arr[] = $c;
$icons = ['🍲','🥤','🍰','🥞','🍜','🥗','🍖','🍣'];
foreach ($cats_arr as $i => $c):
$icon = $icons[$i % count($icons)];
?>
<div class="stat-card blue" style="cursor:pointer; position:relative"
    onclick="openCatModal(<?= $c['id'] ?>, '<?= addslashes(htmlspecialchars($c['name'])) ?>', '<?= addslashes(htmlspecialchars($c['description'] ?? '')) ?>')">
    <div class="stat-icon" style="font-size:1.6rem"><?= $icon ?></div>
    <div class="stat-info" style="flex:1">
        <div class="stat-num" style="font-size:1.2rem"><?= htmlspecialchars($c['name']) ?></div>
        <div class="stat-label"><?= $c['item_count'] ?> ម្ហូប</div>
        <?php if ($c['description']): ?>
        <div class="text-muted" style="margin-top:4px; font-size:.75rem"><?= htmlspecialchars(substr($c['description'],0,50)) ?></div>
        <?php endif; ?>
    </div>
    <div style="position:absolute; top:10px; right:12px; color:var(--text-muted); font-size:.8rem">
        <i class="fas fa-edit"></i>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Modal -->
<div class="modal-overlay" id="catModal">
    <div class="modal-box" style="max-width:440px">
        <div class="modal-header">
            <span class="modal-title" id="catModalTitle">បន្ថែមប្រភេទថ្មី</span>
            <button class="modal-close" onclick="closeCatModal()">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="cat_id" id="fCatId" value="0">
            <div class="form-group">
                <label class="form-label">ឈ្មោះប្រភេទ <span style="color:red">*</span></label>
                <input type="text" name="name" id="fCatName" class="form-control" required placeholder="ឧ. ភេសជ្ជៈ">
            </div>
            <div class="form-group">
                <label class="form-label">ការពិពណ៌នា</label>
                <textarea name="description" id="fCatDesc" class="form-control" rows="2" placeholder="ពិពណ៌នាអំពីប្រភេទ..."></textarea>
            </div>
            <div style="display:flex; gap:10px; justify-content:space-between">
                <button type="submit" name="save_cat" class="btn btn-primary">
                    <i class="fas fa-save"></i> រក្សាទុក
                </button>
                <button type="submit" name="delete_cat" class="btn btn-danger" id="deleteCatBtn"
                    onclick="return confirm('ប្រាកដជាលុប? ម្ហូបទាំងអស់ក្នុងប្រភេទនេះនឹងគ្មានប្រភេទ!')"
                    style="display:none">
                    <i class="fas fa-trash"></i> លុប
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openCatModal(id=0, name='', desc='') {
    document.getElementById('catModalTitle').textContent = id > 0 ? 'កែប្រែប្រភេទ' : 'បន្ថែមប្រភេទថ្មី';
    document.getElementById('fCatId').value  = id;
    document.getElementById('fCatName').value = name;
    document.getElementById('fCatDesc').value = desc;
    document.getElementById('deleteCatBtn').style.display = id > 0 ? 'flex' : 'none';
    document.getElementById('catModal').classList.add('open');
}
function closeCatModal() { document.getElementById('catModal').classList.remove('open'); }
document.getElementById('catModal').addEventListener('click', function(e){ if(e.target===this) closeCatModal(); });
</script>

<?php require_once '../includes/footer.php'; ?>
