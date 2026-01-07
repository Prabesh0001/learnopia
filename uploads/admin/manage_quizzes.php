<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$errors = [];

// Add Quiz + Questions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_quiz'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    if (empty($title)) {
        $errors[] = "Quiz title is required.";
    } else {
        // Insert quiz
        $stmt = $pdo->prepare("INSERT INTO quizzes (title, description) VALUES (?, ?)");
        $stmt->execute([$title, $description]);
        $quiz_id = $pdo->lastInsertId();

        // Insert questions (up to 5)
        for ($i = 1; $i <= 5; $i++) {
            if (!empty($_POST["question_$i"])) {
                $q_text = trim($_POST["question_$i"]);
                $opt_a = trim($_POST["option_a_$i"]);
                $opt_b = trim($_POST["option_b_$i"]);
                $opt_c = trim($_POST["option_c_$i"] ?? '');
                $opt_d = trim($_POST["option_d_$i"] ?? '');
                $correct = $_POST["correct_$i"];

                if (empty($opt_a) || empty($opt_b) || empty($correct)) {
                    $errors[] = "Question $i incomplete.";
                    continue;
                }

                $stmt = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$quiz_id, $q_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct]);
            }
        }

        if (empty($errors)) {
            $success = "Quiz created successfully!";
        }
    }
}

// Fetch all quizzes
$stmt = $pdo->query("SELECT q.*, COUNT(qq.question_id) AS num_questions FROM quizzes q LEFT JOIN quiz_questions qq ON q.quiz_id = qq.quiz_id GROUP BY q.quiz_id ORDER BY q.quiz_id DESC");
$quizzes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Learnopia Admin</title>
    <!-- Same style as other admin pages (copy from manage_categories.php or dashboard) -->
    <style>
        /* Paste the same CSS from manage_categories.php for consistency */
        :root { --primary: #667eea; --secondary: #764ba2; }
        body { background: linear-gradient(135deg, var(--primary), var(--secondary)); margin: 0; }
        /* ... (full CSS for sidebar, card, etc.) */
    </style>
</head>
<body>
    <!-- Same sidebar as dashboard -->
    <div class="container">
        <aside class="sidebar"> <!-- copy sidebar code --> </aside>
        <section class="main-content">
            <div class="card">
                <h2>Create New Quiz</h2>
                <?php if ($success) echo "<div class='success'>$success</div>"; ?>
                <?php if ($errors) echo "<div class='error'><ul><li>" . implode('</li><li>', $errors) . "</li></ul></div>"; ?>

                <form method="POST">
                    <input type="hidden" name="add_quiz" value="1">
                    <label>Quiz Title</label>
                    <input type="text" name="title" required>

                    <label>Description (Optional)</label>
                    <textarea name="description"></textarea>

                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <hr><h3>Question <?= $i ?></h3>
                        <label>Question Text</label>
                        <input type="text" name="question_<?= $i ?>">

                        <label>Option A</label>
                        <input type="text" name="option_a_<?= $i ?>">

                        <label>Option B</label>
                        <input type="text" name="option_b_<?= $i ?>">

                        <label>Option C (Optional)</label>
                        <input type="text" name="option_c_<?= $i ?>">

                        <label>Option D (Optional)</label>
                        <input type="text" name="option_d_<?= $i ?>">

                        <label>Correct Answer</label>
                        <select name="correct_<?= $i ?>">
                            <option value="a">A</option>
                            <option value="b">B</option>
                            <option value="c">C</option>
                            <option value="d">D</option>
                        </select>
                    <?php endfor; ?>

                    <button type="submit">Create Quiz</button>
                </form>

                <h2 style="margin-top:50px;">Existing Quizzes</h2>
                <table>
                    <thead><tr><th>Title</th><th>Questions</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($quizzes as $q): ?>
                            <tr>
                                <td><?= htmlspecialchars($q['title']) ?></td>
                                <td><?= $q['num_questions'] ?></td>
                                <td>
                                    <a href="delete_quiz.php?id=<?= $q['quiz_id'] ?>" class="btn-delete" onclick="return confirm('Delete quiz?')">Delete</a>
                                    <a href="../take_quiz.php?id=<?= $q['quiz_id'] ?>" target="_blank" class="btn-edit">Preview</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</body>
</html>