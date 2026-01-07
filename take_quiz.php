<?php
session_start();
require 'db_connect.php';

if (!isset($_GET['id'])) header("Location: resources.php");
$quiz_id = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE quiz_id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY question_id");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    echo "No questions in this quiz.";
    exit();
}

$score = null;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $score = 0;
    foreach ($questions as $q) {
        if (isset($_POST['q' . $q['question_id']]) && $_POST['q' . $q['question_id']] == $q['correct_option']) {
            $score++;
        }
    }
    $percentage = round(($score / count($questions)) * 100);

    // Save attempt if logged in
    if (isset($_SESSION['user_id'])) {
        $pdo->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, score) VALUES (?, ?, ?)")
            ->execute([$_SESSION['user_id'], $quiz_id, $score]);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($quiz['title']) ?> - Quiz</title>
    <style>
        /* Clean, modern quiz style */
        body { font-family: Arial; background: #f0f2f5; padding: 40px; }
        .quiz-container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h1 { text-align: center; color: #667eea; }
        .question { margin: 30px 0; padding: 20px; background: #f9f9f9; border-radius: 15px; }
        .options label { display: block; margin: 15px 0; font-size: 18px; }
        button { padding: 15px 30px; background: #667eea; color: white; border: none; border-radius: 50px; font-size: 18px; cursor: pointer; }
        .result { text-align: center; font-size: 32px; margin: 40px 0; color: #28a745; }
    </style>
</head>
<body>
    <div class="quiz-container">
        <h1><?= htmlspecialchars($quiz['title']) ?></h1>
        <?php if ($quiz['description']): ?><p style="text-align:center;"><?= htmlspecialchars($quiz['description']) ?></p><?php endif; ?>

        <?php if ($score !== null): ?>
            <div class="result">
                Your Score: <?= $score ?> / <?= count($questions) ?> (<?= $percentage ?>%)
                <br><br>
                <?php if ($percentage >= 70): ?>🎉 Excellent!<?php elseif ($percentage >= 50): ?>👍 Good effort!<?php else: ?>📚 Keep learning!<?php endif; ?>
            </div>
            <a href="take_quiz.php?id=<?= $quiz_id ?>">Retake Quiz</a>
        <?php else: ?>
            <form method="POST">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question">
                        <strong><?= $i+1 ?>. <?= htmlspecialchars($q['question_text']) ?></strong>
                        <div class="options">
                            <label><input type="radio" name="q<?= $q['question_id'] ?>" value="a" required> A. <?= htmlspecialchars($q['option_a']) ?></label>
                            <label><input type="radio" name="q<?= $q['question_id'] ?>" value="b"> B. <?= htmlspecialchars($q['option_b']) ?></label>
                            <?php if ($q['option_c']): ?><label><input type="radio" name="q<?= $q['question_id'] ?>" value="c"> C. <?= htmlspecialchars($q['option_c']) ?></label><?php endif; ?>
                            <?php if ($q['option_d']): ?><label><input type="radio" name="q<?= $q['question_id'] ?>" value="d"> D. <?= htmlspecialchars($q['option_d']) ?></label><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align:center;">
                    <button type="submit">Submit Quiz</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>