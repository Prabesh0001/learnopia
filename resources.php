<?php
session_start();
require 'db_connect.php';

// Fetch categories for filter
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Search & Filter
$search = trim($_GET['search'] ?? '');
$category_filter = $_GET['category'] ?? '';

$query = "SELECT r.*, c.name AS category_name 
          FROM resources r 
          LEFT JOIN categories c ON r.category_id = c.category_id 
          WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (r.title LIKE ? OR r.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_filter) {
    $query .= " AND r.category_id = ?";
    $params[] = $category_filter;
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$resources = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Resources - Learnopia</title>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --light: #f8f9fa;
            --dark: #333;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f0f2f5;
            color: var(--dark);
        }
        header {
            background: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        nav {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary);
        }
        .nav-links a {
            margin-left: 25px;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }
        .nav-links a:hover {
            color: var(--primary);
        }
        main {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .filters {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: end;
        }
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
        }
        button {
            padding: 12px 25px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
        }
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        .resource-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transition: 0.3s;
        }
        .resource-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .resource-thumb {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .resource-content {
            padding: 20px;
        }
        .resource-title {
            font-size: 20px;
            margin: 0 0 10px;
            color: var(--dark);
        }
        .resource-category {
            color: var(--primary);
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .resource-desc {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .view-btn {
            display: inline-block;
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
        }
        .view-btn:hover {
            background: var(--secondary);
        }
        .no-results {
            text-align: center;
            padding: 60px;
            font-size: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">Learnopia</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="resources.php">Resources</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="admin/dashboard.php">Admin</a>
                    <?php else: ?>
                        <a href="member/dashboard.php">Dashboard</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main>
        <h1 style="text-align:center; margin-bottom:30px; color:var(--dark);">Explore Learning Resources</h1>

        <div class="filters">
            <form method="GET" style="width:100%; display:flex; gap:20px; flex-wrap:wrap;">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Title or description...">
                </div>
                <div class="filter-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>" <?= $category_filter == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="align-self:end;">
                    <button type="submit">Filter</button>
                </div>
            </form>
        </div>

        <?php if (empty($resources)): ?>
            <div class="no-results">
                No resources found. <?= isset($_SESSION['role']) && $_SESSION['role'] === 'admin' ? 'Add some in the <a href="admin/dashboard.php">Admin Panel</a>!' : '' ?>
            </div>
        <?php else: ?>
            <div class="resources-grid">
                <?php foreach ($resources as $resource): ?>
                    <div class="resource-card">
                        <?php if ($resource['thumbnail']): ?>
                            <img src="<?= htmlspecialchars($resource['thumbnail']) ?>" alt="Thumbnail" class="resource-thumb">
                        <?php else: ?>
                            <div style="height:200px; background:linear-gradient(135deg, var(--primary), var(--secondary)); display:flex; align-items:center; justify-content:center; color:white; font-size:24px;">
                                <?= htmlspecialchars($resource['title'][0] ?? 'L') ?>
                            </div>
                        <?php endif; ?>

                        <div class="resource-content">
                            <p class="resource-category"><?= htmlspecialchars($resource['category_name'] ?? 'Uncategorized') ?></p>
                            <h3 class="resource-title"><?= htmlspecialchars($resource['title']) ?></h3>
                            <p class="resource-desc"><?= htmlspecialchars(substr($resource['description'] ?? '', 0, 150)) ?><?= strlen($resource['description'] ?? '') > 150 ? '...' : '' ?></p>
                            <a href="view_resource.php?id=<?= $resource['resource_id'] ?>" class="view-btn">View Resource</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>