<?php
session_start();
require '../db_connect.php';

// Protect page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = '';

// Handle Add Category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $errors[] = "Category name is required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        if ($stmt->execute([$name, $description])) {
            $success = "Category added successfully!";
        } else {
            $errors[] = "Failed to add category.";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
    $stmt->execute([$id]);
    $success = "Category deleted successfully!";
}

// Handle Edit (we'll use a simple form inline)
$edit_mode = false;
$edit_cat = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$id]);
    $edit_cat = $stmt->fetch();
    if ($edit_cat) $edit_mode = true;
}

if (isset($_POST['update_category'])) {
    $id = $_POST['category_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $errors[] = "Category name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE category_id = ?");
        if ($stmt->execute([$name, $description, $id])) {
            $success = "Category updated successfully!";
            $edit_mode = false;
        } else {
            $errors[] = "Failed to update category.";
        }
    }
}

// Fetch all categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Learnopia Admin</title>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --light: #f8f9fa;
            --dark: #2c3e50;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: #333;
            min-height: 100vh;
        }
        .container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 260px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 5px 0 15px rgba(0,0,0,0.1);
            padding: 30px 20px;
            position: fixed;
            height: 100%;
        }
        .logo { font-size: 28px; font-weight: bold; color: var(--primary); text-align: center; margin-bottom: 40px; }
        .sidebar a { display: block; padding: 15px 20px; color: var(--dark); text-decoration: none; border-radius: 10px; margin-bottom: 10px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: linear-gradient(to right, var(--primary), var(--secondary)); color: white; }
        .main-content { flex: 1; margin-left: 260px; padding: 40px; }
        .card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); padding: 30px; margin-bottom: 30px; }
        h2 { color: var(--dark); margin-top: 0; }
        form { margin-bottom: 40px; }
        label { display: block; margin: 15px 0 8px; font-weight: bold; }
        input[type="text"], textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; box-sizing: border-box; }
        textarea { height: 100px; resize: vertical; }
        button { background: linear-gradient(to right, var(--primary), var(--secondary)); color: white; padding: 12px 25px; border: none; border-radius: 50px; cursor: pointer; font-size: 16px; }
        button:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: var(--primary); color: white; padding: 15px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f8f9fa; }
        .btn-edit { background: #28a745; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; }
        .btn-delete { background: #dc3545; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; }
        .success { color: green; font-size: 18px; margin: 20px 0; text-align: center; }
        .error { color: red; background: #ffe6e6; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .back-link { display: block; text-align: center; margin-top: 30px; color: white; text-decoration: none; font-size: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="logo">Learnopia</div>
            <a href="dashboard.php">Dashboard</a>
            <a href="manage_resources.php">Manage Resources</a>
            <a href="manage_categories.php" class="active">Manage Categories</a>
            <a href="manage_users.php">Manage Users</a>
            <a href="../logout.php" style="margin-top: auto;">Logout</a>
        </aside>

        <section class="main-content">
            <div class="card">
                <h2>Manage Categories</h2>

                <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
                <?php if ($errors): ?>
                    <div class="error"><ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="<?= $edit_mode ? 'update_category' : 'add_category' ?>" value="1">
                    <?php if ($edit_mode): ?><input type="hidden" name="category_id" value="<?= $edit_cat['category_id'] ?>"><?php endif; ?>

                    <label>Category Name</label>
                    <input type="text" name="name" value="<?= $edit_mode ? htmlspecialchars($edit_cat['name']) : '' ?>" required>

                    <label>Description (Optional)</label>
                    <textarea name="description"><?= $edit_mode ? htmlspecialchars($edit_cat['description']) : '' ?></textarea>

                    <button type="submit"><?= $edit_mode ? 'Update Category' : 'Add Category' ?></button>
                    <?php if ($edit_mode): ?> <a href="manage_categories.php" style="margin-left:20px;">Cancel Edit</a><?php endif; ?>
                </form>

                <table>
                    <thead>
                        <tr><th>Name</th><th>Description</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="3" style="text-align:center; padding:40px;">No categories yet. Add your first one!</td></tr>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cat['name']) ?></td>
                                    <td><?= htmlspecialchars($cat['description'] ?? '—') ?></td>
                                    <td>
                                        <a href="?edit=<?= $cat['category_id'] ?>" class="btn-edit">Edit</a>
                                        <a href="?delete=<?= $cat['category_id'] ?>" class="btn-delete" onclick="return confirm('Delete this category? Resources will become uncategorized.')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        </section>
    </div>
</body>
</html>