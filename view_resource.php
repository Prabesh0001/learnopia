<?php
session_start();
require 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: resources.php");
    exit();
}

$resource_id = $_GET['id'];

// Fetch resource with category
$stmt = $pdo->prepare("SELECT r.*, c.name AS category_name, u.username AS uploaded_by_name 
                       FROM resources r 
                       LEFT JOIN categories c ON r.category_id = c.category_id
                       LEFT JOIN users u ON r.uploaded_by = u.user_id
                       WHERE r.resource_id = ?");
$stmt->execute([$resource_id]);
$resource = $stmt->fetch();

if (!$resource) {
    header("Location: resources.php");
    exit();
}

// Handle Bookmark (for logged-in members)
$bookmarked = false;
$bookmark_message = '';
if (isset($_SESSION['user_id']) && $_POST['action'] ?? '' === 'bookmark') {
    $user_id = $_SESSION['user_id'];

    // Check if already bookmarked
    $stmt = $pdo->prepare("SELECT * FROM bookmarks WHERE user_id = ? AND resource_id = ?");
    $stmt->execute([$user_id, $resource_id]);
    if ($stmt->rowCount() > 0) {
        $bookmark_message = "Already bookmarked!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO bookmarks (user_id, resource_id) VALUES (?, ?)");
        if ($stmt->execute([$user_id, $resource_id])) {
            $bookmark_message = "Bookmarked successfully!";
        } else {
            $bookmark_message = "Failed to bookmark.";
        }
    }
}

// Check if current user has bookmarked
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM bookmarks WHERE user_id = ? AND resource_id = ?");
    $stmt->execute([$_SESSION['user_id'], $resource_id]);
    $bookmarked = $stmt->rowCount() > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($resource['title']) ?> - Learnopia</title>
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
        .logo { font-size: 28px; font-weight: bold; color: var(--primary); }
        .nav-links a { margin-left: 25px; text-decoration: none; color: var(--dark); font-weight: 500; }
        .nav-links a:hover { color: var(--primary); }
        main {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .resource-detail {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .resource-header {
            position: relative;
        }
        .resource-thumb {
            width: 100%;
            height: 400px;
            object-fit: cover;
        }
        .no-thumb {
            height: 400px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
            font-weight: bold;
        }
        .resource-info {
            padding: 40px;
        }
        .resource-title {
            font-size: 36px;
            margin: 0 0 15px;
            color: var(--dark);
        }
        .meta {
            color: #666;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .meta span {
            margin-right: 20px;
        }
        .resource-desc {
            font-size: 18px;
            line-height: 1.8;
            color: #444;
            margin-bottom: 40px;
        }
        .embed-container {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 aspect ratio */
            height: 0;
            overflow: hidden;
            margin-bottom: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .embed-container iframe,
        .embed-container object,
        .embed-container embed {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        .bookmark-form {
            text-align: center;
            margin: 30px 0;
        }
        .bookmark-btn {
            padding: 15px 40px;
            font-size: 18px;
            border-radius: 50px;
            cursor: pointer;
            transition: 0.3s;
        }
        .bookmark-btn.bookmarked {
            background: #28a745;
            color: white;
            border: none;
        }
        .bookmark-btn.available {
            background: transparent;
            color: var(--primary);
            border: 3px solid var(--primary);
        }
        .bookmark-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .message {
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-size: 18px;
        }
        .success { background: #d4edda; color: #155724; }
        .info { background: #d1ecf1; color: #0c5460; }
        .back-link {
            display: block;
            text-align: center;
            margin: 40px 0;
            font-size: 18px;
        }
        .back-link a {
            color: var(--primary);
            text-decoration: none;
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
        <div class="resource-detail">
            <div class="resource-header">
                <?php if ($resource['thumbnail']): ?>
                    <img src="<?= htmlspecialchars($resource['thumbnail']) ?>" alt="<?= htmlspecialchars($resource['title']) ?>" class="resource-thumb">
                <?php else: ?>
                    <div class="no-thumb"><?= htmlspecialchars(substr($resource['title'], 0, 2)) ?></div>
                <?php endif; ?>
            </div>

            <div class="resource-info">
                <h1 class="resource-title"><?= htmlspecialchars($resource['title']) ?></h1>
                <div class="meta">
                    <span>Category: <?= htmlspecialchars($resource['category_name'] ?? 'Uncategorized') ?></span>
                    <span>Uploaded by: <?= htmlspecialchars($resource['uploaded_by_name'] ?? 'Admin') ?></span>
                    <span>Date: <?= date('F j, Y', strtotime($resource['created_at'])) ?></span>
                </div>

                <?php if ($resource['description']): ?>
                    <p class="resource-desc"><?= nl2br(htmlspecialchars($resource['description'])) ?></p>
                <?php endif; ?>

                <?php if ($bookmark_message): ?>
                    <div class="message <?= strpos($bookmark_message, 'success') !== false ? 'success' : 'info' ?>">
                        <?= $bookmark_message ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] !== 'admin'): ?>
                    <div class="bookmark-form">
                        <form method="POST">
                            <input type="hidden" name="action" value="bookmark">
                            <button type="submit" class="bookmark-btn <?= $bookmarked ? 'bookmarked' : 'available' ?>">
                                <?= $bookmarked ? '✓ Bookmarked' : '☆ Bookmark this Resource' ?>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="embed-container">
                    <?php
                    // Safely render embed code or plain text
                    if ($resource['content_type'] === 'video' && $resource['url_or_embed']) {
                        echo $resource['url_or_embed']; // YouTube embed code is safe if from admin
                    } elseif ($resource['content_type'] === 'article') {
                        echo '<div style="padding:40px; font-size:18px; line-height:1.8;">' . nl2br(htmlspecialchars($resource['url_or_embed'])) . '</div>';
                    } else {
                        echo '<div style="padding:40px; font-size:18px; text-align:center; color:#666;">' . htmlspecialchars($resource['url_or_embed']) . '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <div class="back-link">
            <a href="resources.php">← Back to All Resources</a>
        </div>
    </main>
</body>
</html>