<?php
require_once 'includes/functions.php';
require_admin();
require_once 'includes/db_connect.php';

// ---------------- Add court ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addCourt'])) {
    verify_csrf();
    $name = trim($_POST['court_name']);
    $location = trim($_POST['location']);
    $price = (float)$_POST['price'];

    $stmt = $conn->prepare("INSERT INTO courts (court_name, location, price_per_hour) VALUES (?, ?, ?)");
    $stmt->bind_param("ssd", $name, $location, $price);
    $stmt->execute();
    flash("Court added.", "success");
    redirect('courts.php');
}

// ---------------- Edit court ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editCourt'])) {
    verify_csrf();
    $id = (int)$_POST['court_id'];
    $name = trim($_POST['court_name']);
    $location = trim($_POST['location']);
    $price = (float)$_POST['price'];

    $stmt = $conn->prepare("UPDATE courts SET court_name = ?, location = ?, price_per_hour = ? WHERE court_id = ?");
    $stmt->bind_param("ssdi", $name, $location, $price, $id);
    $stmt->execute();
    flash("Court updated.", "success");
    redirect('courts.php');
}

// ---------------- Delete court ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteCourt'])) {
    verify_csrf();
    $id = (int)$_POST['court_id'];
    $stmt = $conn->prepare("DELETE FROM courts WHERE court_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        flash("Court deleted.", "success");
    } else {
        flash("Couldn't delete — this court still has bookings linked to it.", "danger");
    }
    redirect('courts.php');
}

$courts = $conn->query("SELECT * FROM courts ORDER BY court_id DESC");
$flash = get_flash();
$pageTitle = "Manage Courts";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar">
        <h2>Manage Courts</h2>
    </div>
    <div class="content">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-plus"></i> Add New Court</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Court Name</label>
                            <input type="text" name="court_name" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" required>
                        </div>
                        <div class="form-group">
                            <label>Price per Hour (₹)</label>
                            <input type="number" step="0.01" min="0" name="price" required>
                        </div>
                    </div>
                    <button type="submit" name="addCourt" class="btn btn-primary"><i class="fa fa-plus"></i> Add Court</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-building"></i> All Courts</span></div>
            <table>
                <thead><tr><th>Court Name</th><th>Location</th><th>Price / Hour</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if ($courts->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-muted">No courts added yet.</td></tr>
                <?php endif; ?>
                <?php while ($row = $courts->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo h($row['court_name']); ?></td>
                        <td><?php echo h($row['location']); ?></td>
                        <td>₹<?php echo number_format($row['price_per_hour'], 2); ?></td>
                        <td class="d-flex gap-1">
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick='openEditPanel("editForm", {
                                    editCourtId: <?php echo (int)$row["court_id"]; ?>,
                                    editCourtName: <?php echo json_encode($row["court_name"]); ?>,
                                    editCourtLocation: <?php echo json_encode($row["location"]); ?>,
                                    editCourtPrice: <?php echo json_encode($row["price_per_hour"]); ?>
                                })'>
                                <i class="fa fa-edit"></i> Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this court? This cannot be undone.');">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="court_id" value="<?php echo (int)$row['court_id']; ?>">
                                <button type="submit" name="deleteCourt" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="editForm" class="card mt-1" style="display:none;">
            <div class="card-header">
                <span><i class="fa fa-edit"></i> Edit Court</span>
                <button type="button" class="btn btn-sm" onclick="closeEditPanel('editForm')" style="background:transparent;color:var(--text-muted);"><i class="fa fa-xmark"></i></button>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="court_id" id="editCourtId">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Court Name</label>
                            <input type="text" name="court_name" id="editCourtName" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" id="editCourtLocation" required>
                        </div>
                        <div class="form-group">
                            <label>Price per Hour (₹)</label>
                            <input type="number" step="0.01" min="0" name="price" id="editCourtPrice" required>
                        </div>
                    </div>
                    <button type="submit" name="editCourt" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
                </form>
            </div>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
