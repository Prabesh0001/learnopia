<?php
session_start();
require '../db_connect.php';

// Protect admin pages - only allow admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch stats
$total_resources = $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn();
$total_categories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Fetch all resources for display
$stmt = $pdo->query("SELECT r.*, c.name AS category_name 
                     FROM resources r 
                     LEFT JOIN categories c ON r.category_id = c.category_id 
                     ORDER BY r.created_at DESC");
$resources = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Learnopia</title>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --accent: #f093fb;
            --dark: #2c3e50;
            --light: #f8f9fa;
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
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 5px 0 15px rgba(0,0,0,0.1);
            padding: 30px 20px;
            position: fixed;
            height: 100%;
            overflow-y: auto;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary);
            text-align: center;
            margin-bottom: 40px;
        }
        .sidebar a {
            display: block;
            padding: 15px 20px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 10px;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
        }
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 40px;
        }
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            margin: 0;
            color: var(--dark);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-card h3 {
            font-size: 36px;
            margin: 0;
            color: var(--primary);
        }
        .stat-card p {
            color: #666;
            margin: 10px 0 0;
        }
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit {
            background: #28a745;
            color: white;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-add {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            padding: 12px 25px;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .logout {
            margin-top: 50px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="logo">Learnopia</div>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="manage_resources.php">Manage Resources</a>
            <a href="manage_categories.php">Manage Categories</a>
            <a href="manage_users.php">Manage Users</a>
            <a href="manage_quizzes.php">Manage Quizzes</a>
            <div class="logout">
                <a href="../logout.php">Logout</a>
            </div>
        </aside>

        <section class="main-content">
            <div class="header">
                <h1>Welcome back, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?>!</h1>
                <a href="add_resource.php" class="btn btn-add">+ Add New Resource</a>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <h3><?= $total_resources ?></h3>
                    <p>Total Resources</p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_categories ?></h3>
                    <p>Categories</p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_users ?></h3>
                    <p>Registered Users</p>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($resources)): ?>
                            <tr><td colspan="5" style="text-align:center; padding:40px;">No resources yet. Add your first one!</td></tr>
                        <?php else: ?>
                            <?php foreach ($resources as $resource): ?>
                                <tr>
                                    <td><?= htmlspecialchars($resource['title']) ?></td>
                                    <td><?= htmlspecialchars($resource['category_name'] ?? 'Uncategorized') ?></td>
                                    <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $resource['content_type']))) ?></td>
                                    <td><?= date('M d, Y', strtotime($resource['created_at'])) ?></td>
                                    <td>
                                        <a href="edit_resource.php?id=<?= $resource['resource_id'] ?>" class="btn btn-edit">Edit</a>
                                        <a href="delete_resource.php?id=<?= $resource['resource_id'] ?>" class="btn btn-delete" onclick="return confirm('Delete this resource?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</body>
</html>