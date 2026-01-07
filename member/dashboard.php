<?php
session_start();
require '../db_connect.php';

// Protect: only logged-in members (not guests or admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

// Fetch bookmarked resources
$stmt = $pdo->prepare("
    SELECT r.*, c.name AS category_name 
    FROM resources r 
    LEFT JOIN categories c ON r.category_id = c.category_id
    JOIN bookmarks b ON r.resource_id = b.resource_id 
    WHERE b.user_id = ?
    ORDER BY b.saved_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookmarks = $stmt->fetchAll();

// Fetch total resources viewed/bookmarked count
$total_bookmarks = count($bookmarks);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Learnopia</title>
    <style>
        :root { --primary: #667eea; --secondary: #764ba2; --light: #f8f9fa; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; background: #f0f2f5; color: #333; }
        header { background: white; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        nav { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 28px; font-weight: bold; color: var(--primary); }
        .nav-links a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; }
        .nav-links a:hover { color: var(--primary); }
        main { max-width: 1200px; margin: 40px auto; padding: 20px; }
        .welcome { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); text-align: center; margin-bottom: 40px; }
        .welcome h1 { font-size: 36px; color: var(--primary); }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); text-align: center; }
        .stat-card h3 { font-size: 40px; margin: 0; color: var(--primary); }
        .bookmarks-section h2 { color: var(--primary); margin-bottom: 20px; }
        .bookmarks-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
        .bookmark-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .bookmark-thumb { width: 100%; height: 180px; object-fit: cover; }
        .bookmark-content { padding: 20px; }
        .bookmark-title { font-size: 20px; margin: 0 0 10px; }
        .view-btn { display: block; text-align: center; padding: 10px; background: var(--primary); color: white; text-decoration: none; border-radius: 10px; margin-top: 10px; }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">Learnopia</div>
            <div class="nav-links">
    <a href="../index.php">Home</a>
    <a href="../resources.php">Resources</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="profile.php">Profile</a>
    <a href="../logout.php">Logout</a>
</div>
        </nav>
    </header>

    <main>
        <div class="welcome">
            <h1>Welcome back, <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?>!</h1>
            <p>Continue your learning journey with your bookmarked resources.</p>
        </div>

        <div class="stats">
            <div class="stat-card">
                <h3><?= $total_bookmarks ?></h3>
                <p>Bookmarked Resources</p>
            </div>
            <div class="stat-card">
                <h3>Explore</h3>
                <p><a href="../resources.php" style="color:var(--primary); text-decoration:none;">Browse All Resources →</a></p>
            </div>
        </div>

        <div class="bookmarks-section">
            <h2>Your Bookmarked Resources</h2>
            <?php if (empty($bookmarks)): ?>
                <p style="text-align:center; font-size:18px; color:#666;">You haven't bookmarked any resources yet. <a href="../resources.php">Start exploring!</a></p>
            <?php else: ?>
                <div class="bookmarks-grid">
                    <?php foreach ($bookmarks as $resource): ?>
                        <div class="bookmark-card">
                            <?php if ($resource['thumbnail']): ?>
                                <img src="../<?= htmlspecialchars($resource['thumbnail']) ?>" class="bookmark-thumb">
                            <?php else: ?>
                                <div style="height:180px; background:linear-gradient(135deg,var(--primary),var(--secondary)); display:flex; align-items:center; justify-content:center; color:white; font-size:36px;">
                                    <?= htmlspecialchars(substr($resource['title'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="bookmark-content">
                                <h3 class="bookmark-title"><?= htmlspecialchars($resource['title']) ?></h3>
                                <p style="color:#666;"><?= htmlspecialchars($resource['category_name'] ?? 'Uncategorized') ?></p>
                                <a href="../view_resource.php?id=<?= $resource['resource_id'] ?>" class="view-btn">View Resource</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>