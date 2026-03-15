<?php
session_start();
require_once 'includes/db_connect.php';

// Check if user is logged in and is a reporter
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'reporter') {
    header('Location: login.php');
    exit();
}

// Get reporter's name
$reporter_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $reporter_id);
$stmt->execute();
$result = $stmt->get_result();
$reporter = $result->fetch_assoc();

// Fetch reporter's articles
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       WHERE n.postBy = ? 
                       ORDER BY n.created_at DESC");
$stmt->bind_param("i", $reporter_id);
$stmt->execute();
$articles = $stmt->get_result();

// Count articles by status
$pending = 0;
$approved = 0;
$rejected = 0;
$total = 0;

$articles_data = [];
while ($article = $articles->fetch_assoc()) {
    $articles_data[] = $article;
    $total++;
    switch($article['status']) {
        case 'pending': $pending++; break;
        case 'approved': $approved++; break;
        case 'rejected': $rejected++; break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporter Dashboard - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .article-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .status-badge {
            transition: all 0.3s;
        }
        .status-badge:hover {
            transform: scale(1.05);
        }
        .animate-fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-lg">
        <div class="container mx-auto px-4 py-6">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <div class="bg-blue-500 text-white p-3 rounded-lg">
                        <i class="fas fa-newspaper text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">News Portal</h1>
                        <p class="text-sm text-gray-600">Reporter Dashboard</p>
                    </div>
                </div>
                <div class="flex items-center space-x-6">
                    <div class="text-right">
                        <p class="text-sm text-gray-600">Welcome back,</p>
                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($reporter['name']); ?></p>
                    </div>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition duration-200 flex items-center space-x-2">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8">
        <!-- Stats Section at Top -->
        <div class="mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4 text-center">Article Stats</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
                <div class="bg-gradient-to-r from-blue-400 to-blue-600 rounded-xl shadow-lg p-6 flex items-center justify-between transform transition hover:scale-105 hover:shadow-2xl animate-fade-in">
                    <div>
                        <p class="text-blue-100">Total Articles</p>
                        <p class="text-3xl font-extrabold text-white drop-shadow"><?php echo $total; ?></p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                        <i class="fas fa-newspaper text-white text-2xl"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-yellow-300 to-yellow-500 rounded-xl shadow-lg p-6 flex items-center justify-between transform transition hover:scale-105 hover:shadow-2xl animate-fade-in" style="animation-delay: 0.1s">
                    <div>
                        <p class="text-yellow-900">Pending</p>
                        <p class="text-3xl font-extrabold text-yellow-900 drop-shadow"><?php echo $pending; ?></p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                        <i class="fas fa-clock text-yellow-900 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-green-400 to-green-600 rounded-xl shadow-lg p-6 flex items-center justify-between transform transition hover:scale-105 hover:shadow-2xl animate-fade-in" style="animation-delay: 0.2s">
                    <div>
                        <p class="text-green-100">Approved</p>
                        <p class="text-3xl font-extrabold text-white drop-shadow"><?php echo $approved; ?></p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                        <i class="fas fa-check text-white text-2xl"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-red-400 to-red-600 rounded-xl shadow-lg p-6 flex items-center justify-between transform transition hover:scale-105 hover:shadow-2xl animate-fade-in" style="animation-delay: 0.3s">
                    <div>
                        <p class="text-red-100">Rejected</p>
                        <p class="text-3xl font-extrabold text-white drop-shadow"><?php echo $rejected; ?></p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                        <i class="fas fa-times text-white text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Main Content: Articles List -->
        <div class="flex-1">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-3xl font-bold text-gray-800">Your Articles</h2>
                <a href="submit_news.php" class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition duration-200 flex items-center space-x-2 shadow-lg hover:shadow-xl">
                    <i class="fas fa-plus"></i>
                    <span>Submit New Article</span>
                </a>
            </div>
            <?php if (!empty($articles_data)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($articles_data as $index => $article): ?>
                        <div class="article-card bg-white rounded-xl shadow-md overflow-hidden animate-fade-in mx-auto" style="max-width: 370px; width: 100%; animation-delay: <?php echo ($index * 0.1); ?>s">
                            <?php if (!empty($article['image']) && file_exists("Images/news/" . $article['image'])): ?>
                                <img src="Images/news/<?php echo htmlspecialchars($article['image']); ?>" 
                                     alt="Article Image" 
                                     class="w-full h-48 object-cover hover:opacity-90 transition duration-200">
                            <?php else: ?>
                                <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-image text-4xl text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                            <div class="p-6">
                                <div class="flex items-center space-x-2 mb-4">
                                    <span class="status-badge px-3 py-1 rounded-full text-sm font-semibold <?php 
                                        echo $article['status'] === 'approved' ? 'bg-green-100 text-green-700' : 
                                            ($article['status'] === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700'); 
                                    ?>">
                                        <i class="fas fa-<?php 
                                            echo $article['status'] === 'approved' ? 'check' : 
                                                ($article['status'] === 'rejected' ? 'times' : 'clock'); 
                                        ?> mr-1"></i>
                                        <?php echo ucfirst($article['status']); ?>
                                    </span>
                                    <span class="text-gray-500 text-sm">
                                        <i class="fas fa-folder mr-1"></i>
                                        <?php echo htmlspecialchars($article['category_name']); ?>
                                    </span>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3 hover:text-blue-600 transition duration-200">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </h3>
                                <?php if (isset($article['editor_feedback']) && !empty($article['editor_feedback'])): ?>
                                    <div class="bg-gray-50 p-4 rounded-lg mb-4 border-l-4 border-blue-500">
                                        <p class="text-sm text-gray-700">
                                            <i class="fas fa-comment-alt text-blue-500 mr-2"></i>
                                            <?php echo htmlspecialchars($article['editor_feedback']); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                                <div class="flex items-center justify-between mt-4">
                                    <span class="text-gray-500 text-sm">
                                        <i class="far fa-calendar-alt mr-1"></i>
                                        <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                                    </span>
                                    <div class="flex items-center space-x-3">
                                        <a href="edit_news.php?id=<?php echo $article['id']; ?>" 
                                           class="text-blue-500 hover:text-blue-700 transition duration-200">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="delete_news.php" 
                                              onsubmit="return confirm('Are you sure you want to delete this article?');" 
                                              class="inline-block">
                                            <input type="hidden" name="id" value="<?php echo $article['id']; ?>">
                                            <button type="submit" 
                                                    class="text-red-500 hover:text-red-700 transition duration-200">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12 bg-white rounded-xl shadow-md animate-fade-in">
                    <div class="text-gray-400 mb-4">
                        <i class="fas fa-newspaper text-6xl"></i>
                    </div>
                    <p class="text-xl text-gray-600 mb-4">You haven't submitted any articles yet.</p>
                    <a href="submit_news.php" 
                       class="inline-block bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition duration-200 shadow-md hover:shadow-lg">
                        <i class="fas fa-plus mr-2"></i>
                        Submit Your First Article
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 