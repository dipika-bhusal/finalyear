<?php
session_start();
require_once 'includes/db_connect.php';

// Fetch approved articles with category, reporter information, and average sentiment
//fetching and sorting post by Total sentiment
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name, u.name as reporter_name,
                     COALESCE(SUM(cm.sentiment_score), 0) as total_sentiment,
                       COUNT(cm.id) as comment_count
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       LEFT JOIN users u ON n.postBy = u.id 
                       LEFT JOIN comments cm ON n.id = cm.news_id
                       WHERE n.status = 'approved' 
                       GROUP BY n.id
                       ORDER BY 
                           CASE 
                               WHEN COALESCE(SUM(cm.sentiment_score), 0) > 0 THEN 1
                               WHEN COALESCE(SUM(cm.sentiment_score), 0) = 0 THEN 2
                               ELSE 3
                           END,
                           ABS(COALESCE(SUM(cm.sentiment_score), 0)) DESC,
                           n.created_at DESC");
$stmt->execute();
$articles = $stmt->get_result();

// Include header
include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php while ($article = $articles->fetch_assoc()): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                <?php if (!empty($article['image']) && file_exists("Images/news/" . $article['image'])): ?>
                    <div class="h-48 overflow-hidden">
                        <img src="Images/news/<?php echo htmlspecialchars($article['image']); ?>" 
                             alt="Article Image" 
                             class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                    </div>
                <?php endif; ?>
                
                <div class="p-6">
                    <div class="flex items-center space-x-2 mb-3">
                        <span class="px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-700">
                            <i class="fas fa-folder mr-1"></i>
                            <?php echo htmlspecialchars($article['category_name']); ?>
                        </span>
                        <span class="text-gray-500 text-sm">
                            <i class="far fa-calendar-alt mr-1"></i>
                            <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                        </span>
                    </div>
                    
                    <h3 class="text-xl font-bold text-gray-800 mb-3 hover:text-blue-600 transition-colors duration-200">
                        <a href="content.php?id=<?php echo $article['id']; ?>">
                            <?php echo htmlspecialchars($article['title']); ?>
                        </a>
                    </h3>
                    
                    <p class="text-gray-600 mb-4 line-clamp-3">
                        <?php echo htmlspecialchars(substr($article['description'], 0, 150)) . '...'; ?>
                    </p>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <span class="text-gray-500 text-sm">
                                <i class="fas fa-user mr-1"></i>
                                <?php echo htmlspecialchars($article['reporter_name']); ?>
                            </span>
                            <span class="text-gray-500 text-sm">
                                <i class="fas fa-comments mr-1"></i>
                                <?php echo $article['comment_count']; ?> comments
                            </span>
                        </div>
                    
                        <div class="flex items-center">
                        <?php 
                        $score = $article['total_sentiment'];
                         if ($score > 0): ?>
                         <span class="text-green-500 mr-2">
                         <i class="fas fa-smile"></i> +<?php echo $score; ?>
                         </span>
                         <?php elseif ($score < 0): ?>
                         <span class="text-red-500 mr-2">
                          <i class="fas fa-frown"></i> <?php echo $score; ?>
                         </span>
                         <?php else: ?>
                         <span class="text-gray-500 mr-2">
                         <i class="fas fa-meh"></i> 0
                        </span>
                        <?php endif; ?>
                            <a href="content.php?id=<?php echo $article['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 font-semibold">
                                Read More <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>