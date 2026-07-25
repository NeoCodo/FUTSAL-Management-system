<?php
require_once 'includes/functions.php';
require_admin();
require_once 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addUser'])) {
    verify_csrf();
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'] === 'admin' ? 'admin' : 'player';

    $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        flash("A user with that email already exists.", "danger");
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $password, $role);
        $stmt->execute();
        flash("User added.", "success");
    }
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editUser'])) {
    verify_csrf();
    $id = (int)$_POST['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'] === 'admin' ? 'admin' : 'player';

    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE user_id = ?");
    $stmt->bind_param("sssi", $name, $email, $role, $id);
    $stmt->execute();
    flash("User updated.", "success");
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteUser'])) {
    verify_csrf();
    $id = (int)$_POST['user_id'];
    if ($id === (int)$_SESSION['user_id']) {
        flash("You can't delete your own account while logged in.", "danger");
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash("User deleted.", "success");
    }
    redirect('users.php');
}

$users = $conn->query("SELECT * FROM users ORDER BY user_id DESC");
$flash = get_flash();
$pageTitle = "User Management";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>User Management</h2></div>
    <div class="content">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-user-plus"></i> Add User</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
                        <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                        <div class="form-group"><label>Password</label><input type="password" name="password" minlength="6" required></div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role"><option value="player">Player</option><option value="admin">Admin</option></select>
                        </div>
                    </div>
                    <button type="submit" name="addUser" class="btn btn-primary"><i class="fa fa-plus"></i> Add User</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-users"></i> All Users</span></div>
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr></thead>
                <tbody>
                <?php while ($row = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo h($row['name']); ?></td>
                        <td><?php echo h($row['email']); ?></td>
                        <td><span class="badge <?php echo $row['role'] === 'admin' ? 'badge-pending' : 'badge-confirmed'; ?>"><?php echo h(ucfirst($row['role'])); ?></span></td>
                        <td class="d-flex gap-1">
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick='openEditPanel("editForm", {
                                    editUserId: <?php echo (int)$row["user_id"]; ?>,
                                    editUserName: <?php echo json_encode($row["name"]); ?>,
                                    editUserEmail: <?php echo json_encode($row["email"]); ?>,
                                    editUserRole: <?php echo json_encode($row["role"]); ?>
                                })'><i class="fa fa-edit"></i> Edit</button>
                            <form method="POST" onsubmit="return confirm('Delete this user?');">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="user_id" value="<?php echo (int)$row['user_id']; ?>">
                                <button type="submit" name="deleteUser" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="editForm" class="card mt-1" style="display:none;">
            <div class="card-header">
                <span><i class="fa fa-edit"></i> Edit User</span>
                <button type="button" onclick="closeEditPanel('editForm')" class="btn btn-sm" style="background:transparent;color:var(--text-muted);"><i class="fa fa-xmark"></i></button>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="user_id" id="editUserId">
                    <div class="form-row">
                        <div class="form-group"><label>Name</label><input type="text" name="name" id="editUserName" required></div>
                        <div class="form-group"><label>Email</label><input type="email" name="email" id="editUserEmail" required></div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" id="editUserRole"><option value="player">Player</option><option value="admin">Admin</option></select>
                        </div>
                    </div>
                    <button type="submit" name="editUser" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
                </form>
            </div>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
