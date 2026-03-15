<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/sentiment_analyzer.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['news_id']) || !isset($_POST['comment'])) {
    header('Location: index.php');
    exit();
}

$news_id = (int)$_POST['news_id'];
$user_id = (int)$_SESSION['user_id'];
$comment = trim($_POST['comment']);

if (empty($comment)) {
    header('Location: content.php?id=' . $news_id . '&error=empty_comment');
    exit();
}

// Analyze sentiment
$analyzer = new SentimentAnalyzer();
$raw_score = $analyzer->analyze($comment);
if ($raw_score > 0) {
    $sentiment_score = 1;
} elseif ($raw_score < 0) {
    $sentiment_score = -1;
} else {
    $sentiment_score = 0;
}

// Insert comment
$stmt = $conn->prepare("INSERT INTO comments (news_id, user_id, comment, sentiment_score) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iisd", $news_id, $user_id, $comment, $sentiment_score);

if ($stmt->execute()) {
    header('Location: content.php?id=' . $news_id . '&msg=comment_added');
} else {
    header('Location: content.php?id=' . $news_id . '&error=comment_failed');
}
exit(); 