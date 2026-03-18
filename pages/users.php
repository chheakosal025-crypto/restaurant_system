<?php
// pages/users.php
require_once '../includes/header.php';
if ($_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger"><i class="fas fa-lock"></i> សិទ្ធិ Admin ប៉ុណ្ណោះ!</div>';
    require_once '../includes/footer.php';
    exit();
}
$conn = getConnection();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $uname = trim($_POST['username']);
        $fname = trim($_POST['full_name']);
        $pass  = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role  = $_POST['role'];
        $check = $conn->prepare("SELECT id FROM users WHERE username=?");
        $check->bind_param("s",$uname); $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = 'error:Username នេះមានរួចហើយ!';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, full_name, password, role) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss",$uname,$fname,$pass,$role);
            $stmt->execute();
            $msg = 'success:បន្ថែម User ជោគជ័យ!';
        }
    }
    if (isset($_POST['delete_user'])) {
        $uid = (int)$_POST['user_id'];
        if ($uid !== (int)$_SESSION['user_id']) {
            $conn->query("DELETE FROM users WHERE id=$uid");
            $msg = 'success:លុប User ជោគជ័យ!';
        } else {
            $msg = 'error:មិនអាចលុប Account ខ្លួនឯងបានទេ!';
        }
    }
}

$users = $conn->query("SELECT id,username,full_name,role,created_at FROM users ORDER BY id");
$conn->close();
$msgParts = $msg ? explode(':',$msg,2) : null;
?>

<script>document.getElementById('pageTitle').textContent = 'គ្រប់គ្រង User';</script>

<?php if ($msgParts): ?>
<div class="alert alert-<?= $msgParts[0]==='success'?'success':'danger' ?>">
    <i class="fas fa-info-circle"></i> <?= htmlspecialchars($msgParts[1]) ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-user-plus" style="color:var(--primary)"></i> បន្ថែម User ថ្មី</span>
    </div>
    <div class="card-body">
        <form method="POST" style="display:grid; grid-template-columns: repeat(auto-fit,minmax(160px,1fr)); gap:14px; align-items:flex-end">
            <div class="form-group" style="margin:0">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required placeholder="username">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">ឈ្មោះពេញ</label>
                <input type="text" name="full_name" class="form-control" required placeholder="ឈ្មោះ">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">តួនាទី</label>
                <select name="role" class="form-control">
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary">
                <i class="fas fa-plus"></i> បន្ថែម
            </button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-users" style="color:var(--primary)"></i> User ទាំងអស់</span>
    </div>
    <div class="card-body" style="padding:0">
        <table>
            <thead><tr><th>#</th><th>Username</th><th>ឈ្មោះ</th><th>តួនាទី</th><th>ចូលថ្ងៃ</th><th>សកម្មភាព</th></tr></thead>
            <tbody>
            <?php while ($u = $users->fetch_assoc()): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                <td><?= htmlspecialchars($u['full_name']) ?></td>
                <td>
                    <span class="badge <?= $u['role']==='admin' ? 'badge-occupied' : 'badge-available' ?>">
                        <?= $u['role'] ?>
                    </span>
                </td>
                <td class="text-muted"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('ប្រាកដជាលុប?')">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" name="delete_user" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                    <?php else: ?>
                    <span class="text-muted" style="font-size:.78rem">You</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
