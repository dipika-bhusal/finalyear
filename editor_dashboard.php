<?php
session_start();
require_once 'includes/db_connect.php';

// Check if user is logged in and is an editor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'editor') {
    header('Location: login.php');
    exit();
}

// Get editor's name
$editor_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $editor_id);
$stmt->execute();
$result = $stmt->get_result();
$editor = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor Dashboard - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-blue-100 min-h-screen">

    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-white shadow-lg rounded-r-3xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center mb-8">
                    <span class="text-3xl text-blue-600 mr-3"><i class="fas fa-user-edit"></i></span>
                    <span class="text-xl font-bold text-gray-800">Editor Panel</span>
                </div>
                <nav class="space-y-4">
                    <a href="editor_dashboard.php" class="flex items-center px-4 py-2 rounded-lg bg-blue-100 text-blue-700 font-semibold"><i class="fas fa-home mr-2"></i> Dashboard</a>
                    <a href="content_review.php" class="flex items-center px-4 py-2 rounded-lg hover:bg-blue-50 text-gray-700"><i class="fas fa-edit mr-2"></i> Content Review</a>
                </nav>
            </div>
            <div class="mt-8">
                <a href="logout.php" class="flex items-center px-4 py-2 rounded-lg bg-red-100 text-red-700 font-semibold hover:bg-red-200"><i class="fas fa-sign-out-alt mr-2"></i> Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-10">
            <!-- Hero Section -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-400 rounded-3xl shadow-lg p-8 mb-10 flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-extrabold text-white mb-2">Welcome, <?php echo htmlspecialchars($editor['name']); ?>!</h1>
                    <p class="text-blue-100 text-lg">Manage, review, and elevate the quality of news content.</p>
                </div>
                <div class="hidden md:block">
                    <i class="fas fa-newspaper text-7xl text-blue-200 opacity-80"></i>
                </div>
            </div>

            <!-- Dashboard Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
                <!-- Content Review Card -->
                <div class="bg-white rounded-2xl shadow-lg p-8 flex items-center hover:shadow-2xl transition-shadow">
                    <div class="bg-blue-100 p-4 rounded-full mr-6">
                        <i class="fas fa-edit text-3xl text-blue-600"></i>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">Content Review & Editing</h2>
                        <p class="text-gray-600 mb-4">Review and edit submitted news articles for quality and accuracy.</p>
                        <a href="content_review.php" class="inline-block bg-blue-500 text-white px-6 py-2 rounded-lg font-semibold hover:bg-blue-600 transition">Review Articles</a>
                    </div>
                </div>
            </div>

            <!-- Unpublished News Section -->
            <div class="bg-white rounded-2xl shadow-lg p-8 mb-10">
                <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-newspaper mr-3 text-blue-500"></i>Unpublished News
                </h2>
                <div class="space-y-4">
                    <?php
                    $news_sql = "SELECT id, title FROM news WHERE status = 'unpublished'";
                    $news_result = $conn->query($news_sql);
                    if ($news_result->num_rows > 0) {
                        while ($news = $news_result->fetch_assoc()) {
                            echo '<div class="flex items-center justify-between bg-blue-50 p-4 rounded-lg">';
                            echo '<span class="font-semibold text-gray-800">' . htmlspecialchars($news['title']) . '</span>';
                            echo '<a href="edit_news.php?id=' . $news['id'] . '" class="bg-yellow-400 text-white px-4 py-2 rounded-lg font-semibold hover:bg-yellow-500 transition">Edit</a>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p class="text-gray-600">No unpublished news articles.</p>';
                    }
                    ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center"><i class="fas fa-history mr-3 text-blue-500"></i>Recent Activity</h2>
                <div class="space-y-4">
                    <!-- Activity items will be populated here -->
                    <p class="text-gray-600">No recent activity to display.</p>
                </div>
            </div>
        </main>
    </div>
</body>
</html> 