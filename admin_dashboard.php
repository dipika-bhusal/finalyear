<?php
require_once 'includes/auth_check.php';
checkAdmin();
require_once 'includes/db_connect.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$user_management_error = '';
$user_management_success = '';

// Handle New User Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $name = trim($_POST['new_user_name']);
    $email = trim($_POST['new_user_email']);
    $password = $_POST['new_user_password'];
    $confirm_password = $_POST['new_user_confirm_password'];
    $role = $_POST['new_user_role'];

    // Basic Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "All fields are required."];
    } elseif (!preg_match('/^[A-Z][a-zA-Z\s\.]*$/', $name)) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Full Name must start with a capital letter and can only contain letters, spaces, and periods."];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Invalid email format."];
    } elseif ($password !== $confirm_password) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Passwords do not match."];
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{8,}$/', $password)) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Password must be at least 8 characters and include a letter, a number, and a symbol"];
    } elseif (!in_array($role, ['reporter', 'editor'])) {
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Invalid role selected."];
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $_SESSION['alert'] = ['status' => 'error', 'message' => "User with this email already exists."];
        } else {
            // Hash password and create user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

            if ($stmt->execute()) {
                $_SESSION['alert'] = ['status' => 'success', 'message' => "User created successfully!"];
            } else {
                $_SESSION['alert'] = ['status' => 'error', 'message' => "Error creating user. Please try again."];
            }
        }
    }
    // Redirect to the users section to show the toast notification
    header('Location: admin_dashboard.php#users');
    exit();
}

// CATEGORY MANAGEMENT
$cat_message = '';
if (isset($_POST['add_category'])) {
    $cat_name = trim($_POST['cat_name']);
    if ($cat_name !== '') {
        $stmt = $conn->prepare("INSERT INTO categories (cat_name, created_at) VALUES (?, NOW())");
        $stmt->bind_param("s", $cat_name);
        if ($stmt->execute()) {
            $cat_message = 'Category added!';
        } else {
            $cat_message = 'Error adding category.';
        }
    } else {
        $cat_message = 'Category name required!';
    }
}
if (isset($_POST['edit_category'])) {
    $cat_id = (int)$_POST['cat_id'];
    $cat_name = trim($_POST['cat_name']);
    if ($cat_name !== '') {
        $stmt = $conn->prepare("UPDATE categories SET cat_name = ? WHERE id = ?");
        $stmt->bind_param("si", $cat_name, $cat_id);
        if ($stmt->execute()) {
            $cat_message = 'Category updated!';
        } else {
            $cat_message = 'Error updating category.';
        }
    } else {
        $cat_message = 'Category name required!';
    }
}
if (isset($_POST['delete_category'])) {
    $cat_id = (int)$_POST['cat_id'];
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $cat_id);
    if ($stmt->execute()) {
        $cat_message = 'Category deleted!';
    } else {
        $cat_message = 'Error deleting category.';
    }
}

// COMMENT MANAGEMENT
$comment_message = '';
if (isset($_POST['toggle_comment'])) {
    $comment_id = (int)$_POST['comment_id'];
    $visible = (int)$_POST['visible'];
    $stmt = $conn->prepare("UPDATE comments SET visible = ? WHERE id = ?");
    $stmt->bind_param("ii", $visible, $comment_id);
    if ($stmt->execute()) {
        $comment_message = $visible ? 'Comment shown!' : 'Comment hidden!';
    } else {
        $comment_message = 'Error updating comment.';
    }
}
if (isset($_POST['delete_comment'])) {
    $comment_id = (int)$_POST['comment_id'];
    $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->bind_param("i", $comment_id);
    if ($stmt->execute()) {
        $_SESSION['alert'] = [
            'status' => 'success',
            'message' => 'Comment deleted successfully!'
        ];
        // Redirect to comments section
        header('Location: admin_dashboard.php#comments');
        exit();
    } else {
        $_SESSION['alert'] = [
            'status' => 'error',
            'message' => 'Error deleting comment.'
        ];
        // Redirect to comments section
        header('Location: admin_dashboard.php#comments');
        exit();
    }
}

// Handle news approval/rejection
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['news_id'], $_POST['action'])
) {
    $news_id = (int)$_POST['news_id'];
    $action = $_POST['action'];
    if ($action === 'approve' || $action === 'reject') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $stmt = $conn->prepare("UPDATE news SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $news_id);
        if ($stmt->execute()) {
            $_SESSION['alert'] = [
                'status' => 'success',
                'message' => $action === 'approve' ? 'News approved successfully!' : 'News rejected successfully!'
            ];
        } else {
            $_SESSION['alert'] = [
                'status' => 'error',
                'message' => 'Error updating news status.'
            ];
        }
        // Redirect to news section
        header('Location: admin_dashboard.php#news');
        exit();
    }
}

// Fetch all news articles
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       ORDER BY n.created_at DESC");
$stmt->execute();
$news_articles = $stmt->get_result();

// Fetch all users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY role, name");
$stmt->execute();
$users = $stmt->get_result();

// Fetch all categories
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY cat_name");
$stmt->execute();
$categories = $stmt->get_result();

// Fetch all comments with user name
$stmt = $conn->prepare("SELECT c.*, n.title as news_title, u.name as user_name FROM comments c LEFT JOIN news n ON c.news_id = n.id LEFT JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC");
$stmt->execute();
$comments = $stmt->get_result();

// Check if contact_us table exists
$table_exists = $conn->query("SHOW TABLES LIKE 'contact_us'")->num_rows > 0;
$contacts = null;
if ($table_exists) {
    // Fetch all contact messages
    $stmt = $conn->prepare("SELECT * FROM contact_us ORDER BY created_at DESC");
    $stmt->execute();
    $contacts = $stmt->get_result();
}

// Fetch news counts per category
$stmt = $conn->prepare("SELECT c.cat_name, COUNT(n.id) as news_count 
                       FROM categories c 
                       LEFT JOIN news n ON c.id = n.cat_id
                       WHERE (n.status = 'approved' OR n.status IS NULL)
                       GROUP BY c.cat_name
                       ORDER BY c.cat_name");
$stmt->execute();
$category_news_counts = $stmt->get_result();

// Define the color map in PHP for consistent colors
$category_colors_map_php = [
    'Business' => '#36A2EB', // Blue
    'Entertainment' => '#DC143C', // Red (Crimson)
    'Global' => '#20B2AA', // Green (Light Sea Green)
    'Health' => '#FFD700', // Yellow (Gold)
    'Politics' => '#8A2BE2', // Purple (Blue Violet)
    'Sports' => '#FF9F40' // Orange
    // Add other categories here if needed with a default color, e.g., 'Other' => '#A9A9A9'
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 15px 25px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
        }
        .toast.show {
            display: block;
        }
        .toast.success {
            border-left: 4px solid #10B981;
        }
        .toast.error {
            border-left: 4px solid #EF4444;
        }
        .progress-bar {
            height: 3px;
            background: #10B981;
            width: 100%;
            transition: width 3s linear;
        }
        .toast.error .progress-bar {
            background: #EF4444;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <div class="flex items-center">
            <div id="toastStatus" class="mr-3"></div>
            <div>
                <h2 id="toastTitle" class="font-bold"></h2>
                <p id="toastMessage"></p>
            </div>
        </div>
        <div id="toastProgressBar" class="progress-bar"></div>
    </div>

    <div class="min-h-screen">
        <!-- Sidebar -->
        <div class="fixed inset-y-0 left-0 w-64 bg-gray-800 text-white">
            <div class="p-4">
                <h2 class="text-2xl font-bold">Admin Panel</h2>
            </div>
            <nav class="mt-4">
                <a href="#dashboard" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="dashboard">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
                <a href="#news" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="news">
                    <i class="fas fa-newspaper mr-2"></i> News
                </a>
                <a href="#categories" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="categories">
                    <i class="fas fa-folder mr-2"></i> Categories
                </a>
                <a href="#users" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="users">
                    <i class="fas fa-users mr-2"></i> Users
                </a>
                <a href="#comments" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="comments">
                    <i class="fas fa-comments mr-2"></i> Comments
                </a>
                <?php if ($table_exists): ?>
                <a href="#contacts" class="block py-2 px-4 hover:bg-gray-700 section-link" data-section="contacts">
                    <i class="fas fa-envelope mr-2"></i> Contact Messages
                </a>
                <?php endif; ?>
                <a href="logout.php" class="block py-2 px-4 hover:bg-gray-700 text-red-400">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="ml-64 p-8">
            <!-- Dashboard Section -->
            <section id="dashboard" class="mb-8 section-content">
                <h2 class="text-2xl font-bold mb-4">Dashboard Overview</h2>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold">Total News</h3>
                        <p class="text-3xl font-bold"><?php echo $news_articles->num_rows; ?></p>
                    </div>
                    <div class="bg-white p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold">Total Users</h3>
                        <p class="text-3xl font-bold"><?php echo $users->num_rows; ?></p>
                    </div>
                    <div class="bg-white p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold">Total Categories</h3>
                        <p class="text-3xl font-bold"><?php echo $categories->num_rows; ?></p>
                    </div>
                    <div class="bg-white p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold">Total Comments</h3>
                        <p class="text-3xl font-bold"><?php echo $comments->num_rows; ?></p>
                    </div>
                </div>
                <div class="bg-white p-8 rounded-lg shadow mt-8">
                    <!-- Date Filter Controls in pie chart -->
                    <div class="mb-6">
                        <div class="flex flex-col md:flex-row items-center justify-center space-y-4 md:space-y-0 md:space-x-4">
                            <div class="flex items-center space-x-2">
                                <label for="startDate" class="text-gray-700 font-medium">From:</label>
                                <input type="date" id="startDate" class="border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="flex items-center space-x-2">
                                <label for="endDate" class="text-gray-700 font-medium">To:</label>
                                <input type="date" id="endDate" class="border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <button id="applyDateFilter" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition-colors">
                                Apply Filter
                            </button>
                        </div>
                    </div>
                    <!-- Titles -->
                    <div class="mb-6">
                        <h2 class="text-3xl md:text-4xl font-extrabold text-center text-gray-900 mb-2">
                            Observe the pie chart below
                        </h2>
                        <p class="text-xl md:text-2xl font-semibold text-center text-gray-800">
                            News Distribution by Category
                        </p>
                    </div>
                    <!-- Chart and Legend -->
                    <div class="flex flex-col md:flex-row items-center justify-center">
                        <!-- Pie Chart -->
                        <div class="flex flex-col items-center">
                            <div class="w-72 h-72 flex items-center justify-center">
                                <canvas id="myChart" width="288" height="288"></canvas>
                            </div>
                        </div>
                        <!-- Legend -->
                        <div class="ml-0 md:ml-16 mt-8 md:mt-0 flex flex-col items-start">
                            <span class="font-semibold mb-2 text-gray-700 text-lg">Color by:</span>
                            <ul class="space-y-2 text-base">
                                <?php 
                                // Reset the pointer to the beginning of the result set for the legend
                                $category_news_counts->data_seek(0);
                                while ($row = $category_news_counts->fetch_assoc()): 
                                    $cat_name = htmlspecialchars($row['cat_name']);
                                    // Get color from the PHP map, default to grey if not found
                                    $color = isset($category_colors_map_php[$cat_name]) ? $category_colors_map_php[$cat_name] : '#A9A9A9';
                                ?>
                                    <li>
                                        <span class="inline-block w-4 h-4 rounded-sm mr-2" style="background:<?php echo $color; ?>"></span>
                                        <span class="font-semibold text-gray-800"><?php echo $cat_name; ?>:</span>
                                        <span class="font-bold text-gray-900"><?php echo $row['news_count']; ?></span>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly News Chart -->
                <div class="bg-white p-8 rounded-lg shadow mt-8">
                    <!-- Titles -->
                    <div class="mb-6">
                        <h2 class="text-3xl md:text-4xl font-extrabold text-center text-gray-900 mb-2">
                            Observe the Area chart below
                        </h2>
                        <p class="text-xl md:text-2xl font-semibold text-center text-gray-800">
                            Number of News are shown by Date
                        </p>
                                </div>
                    <div class="w-full flex justify-center">
                         <canvas id="monthlyNewsChart"></canvas>
                    </div>
                </div>

            </section>

            <!-- News Section -->
            <section id="news" class="mb-8 section-content hidden">
                <h2 class="text-2xl font-bold mb-4">News Management</h2>
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($article = $news_articles->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($article['title']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($article['category_name']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($article['postBy']); ?></td>
                                    <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($article['created_at'])); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($article['status']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex justify-end items-center space-x-4 mt-auto">
                                            <a href="content.php?id=<?php echo $article['id']; ?>" 
                                               class="inline-flex items-center px-4 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition duration-200">
                                                <i class="fas fa-eye mr-2"></i> View
                                            </a>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="news_id" value="<?php echo $article['id']; ?>">
                                                <button type="submit" name="action" value="approve"
                                                        class="inline-flex items-center px-4 py-2 bg-green-50 text-green-600 rounded-lg hover:bg-green-100 transition duration-200">
                                                    <i class="fas fa-check mr-2"></i> Approve
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="news_id" value="<?php echo $article['id']; ?>">
                                                <button type="submit" name="action" value="reject"
                                                        class="inline-flex items-center px-4 py-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition duration-200">
                                                    <i class="fas fa-times mr-2"></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Users Section -->
            <section id="users" class="mb-8 section-content hidden">
                <h2 class="text-2xl font-bold mb-4">User Management</h2>

                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-xl font-bold mb-4">Create New User</h3>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label for="new_user_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                            <input type="text" id="new_user_name" name="new_user_name" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   required>
                        </div>
                        <div>
                            <label for="new_user_email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" id="new_user_email" name="new_user_email" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   required>
                        </div>
                        <div>
                            <label for="new_user_password" class="block text-sm font-medium text-gray-700">Password</label>
                            <input type="password" id="new_user_password" name="new_user_password" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   required>
                        </div>
                         <div>
                            <label for="new_user_confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                            <input type="password" id="new_user_confirm_password" name="new_user_confirm_password" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                   required>
                        </div>
                        <div>
                            <label for="new_user_role" class="block text-sm font-medium text-gray-700">Role</label>
                            <select id="new_user_role" name="new_user_role" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                    required>
                                <option value="reporter">Reporter</option>
                                <option value="editor">Editor</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" name="create_user" 
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                                Create User
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Existing Users Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <h3 class="text-xl font-bold mb-4 p-6">Existing Users</h3>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            // Re-fetch all users specifically for this table
                            $stmt_all_users = $conn->prepare("SELECT * FROM users ORDER BY role, name");
                            $stmt_all_users->execute();
                            $all_users_result = $stmt_all_users->get_result();

                            // Fetch all users into an array
                            $all_users_array = $all_users_result->fetch_all(MYSQLI_ASSOC);

                            foreach ($all_users_array as $user): 
                            ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php 
                                            $role = ucfirst($user['role']);
                                            $roleClass = 'font-semibold';
                                            if ($user['role'] === 'admin') $roleClass .= ' text-red-600';
                                            elseif ($user['role'] === 'editor') $roleClass .= ' text-green-600';
                                            elseif ($user['role'] === 'reporter') $roleClass .= ' text-yellow-600';
                                            else $roleClass .= ' text-blue-600'; // Default for user
                                        ?>
                                        <span class="<?php echo $roleClass; ?>">
                                            <?php echo $role; ?>
                                        </span>
                                        <?php if ($user['role'] === 'user'): ?>
                                            <span class="text-xs text-gray-500">(USER)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            </section>

            <!-- Categories Section -->
            <section id="categories" class="mb-8 section-content hidden">
                <h2 class="text-2xl font-bold mb-4">Categories</h2>
                <?php if ($cat_message): ?>
                    <div class="mb-4 text-green-600 font-semibold"><?php echo $cat_message; ?></div>
                <?php endif; ?>
                <div class="bg-white rounded-lg shadow overflow-hidden mb-4 p-4">
                    <form method="POST" class="flex flex-col md:flex-row gap-2 items-center">
                        <input type="text" name="cat_name" placeholder="Add new category" class="border px-4 py-2 rounded w-full md:w-auto">
                        <button type="submit" name="add_category" class="bg-blue-600 text-white px-4 py-2 rounded">Add</button>
                    </form>
                </div>
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created At</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($category = $categories->fetch_assoc()): ?>
                                <tr>
                                    <form method="POST" class="flex flex-col md:flex-row items-center">
                                        <td class="px-6 py-4">
                                            <input type="hidden" name="cat_id" value="<?php echo $category['id']; ?>">
                                            <input type="text" name="cat_name" value="<?php echo htmlspecialchars($category['cat_name']); ?>" class="border px-2 py-1 rounded w-full">
                                        </td>
                                        <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($category['created_at'])); ?></td>
                                        <td class="px-6 py-4 flex gap-2">
                                            <button type="submit" name="edit_category" class="bg-yellow-500 text-white px-2 py-1 rounded">Edit</button>
                                            <button type="submit" name="delete_category" class="bg-red-600 text-white px-2 py-1 rounded" onclick="return confirm('Delete this category?')">Delete</button>
                                        </td>
                                    </form>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Comments Section -->
            <section id="comments" class="mb-8 section-content hidden">
                <h2 class="text-2xl font-bold mb-4">Comments</h2>
                <?php if ($comment_message): ?>
                    <div class="mb-4 text-green-600 font-semibold"><?php echo $comment_message; ?></div>
                <?php endif; ?>
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">News Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Comment</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created At</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Visible</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($comment = $comments->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($comment['news_title']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($comment['comment']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($comment['user_name']); ?></td>
                                    <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></td>
                                    <td class="px-6 py-4">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                            <input type="hidden" name="visible" value="<?php echo $comment['visible'] ? 0 : 1; ?>">
                                            <button type="submit" name="toggle_comment" class="px-2 py-1 rounded <?php echo $comment['visible'] ? 'bg-green-500 text-white' : 'bg-gray-400 text-white'; ?>">
                                                <?php echo $comment['visible'] ? 'Hide' : 'Show'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                            <button type="submit" name="delete_comment" class="bg-red-600 text-white px-2 py-1 rounded" onclick="return confirm('Delete this comment?')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if ($table_exists): ?>
            <!-- Contact Messages Section -->
            <section id="contacts" class="mb-8 section-content hidden">
                <h2 class="text-2xl font-bold mb-4">Contact Messages</h2>
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($contact = $contacts->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($contact['name']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($contact['email']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($contact['message']); ?></td>
                                    <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($contact['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </div>
    <!-- pie chart start-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-moment@1.0.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let pieChart = null;

            // Define a mapping of category names to specific colors in JavaScript
            const categoryColorMap = <?php echo json_encode($category_colors_map_php); ?>;

            function updatePieChart(startDate, endDate) {
                // Fetch updated data from server
                fetch(`get_category_stats.php?start_date=${startDate}&end_date=${endDate}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (pieChart) {
                            pieChart.destroy();
                        }

                        const ctx = document.getElementById('myChart');
                        if (ctx) {
                            pieChart = new Chart(ctx, {
                                type: 'pie',
                                data: {
                                    labels: data.labels,
                                    datasets: [{
                                        data: data.data,
                                        backgroundColor: data.labels.map(label => 
                                            categoryColorMap[label] || '#A9A9A9'
                                        ),
                                        borderWidth: 1
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: false
                                        },
                                        datalabels: {
                                            color: '#fff',
                                            font: {
                                                weight: 'bold',
                                                size: 14
                                            },
                                            formatter: (value, ctx) => {
                                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                                const percentage = ((value / total) * 100).toFixed(1);
                                                return value > 0 ? percentage + '%' : '';
                                            }
                                        }
                                    }
                                },
                                plugins: [ChartDataLabels]
                            });
                        }

                        // Update legend
                        const legendContainer = document.querySelector('.flex.flex-col.items-start ul');
                        if (legendContainer) {
                            legendContainer.innerHTML = data.labels.map((label, index) => `
                                <li>
                                    <span class="inline-block w-4 h-4 rounded-sm mr-2" style="background:${categoryColorMap[label] || '#A9A9A9'}"></span>
                                    <span class="font-semibold text-gray-800">${label}:</span>
                                    <span class="font-bold text-gray-900">${data.data[index]}</span>
                                </li>
                            `).join('');
                        }
                    })
                    .catch(error => console.error('Error fetching chart data:', error));
            }

            // Initialize with default date range (last 30 days)
            const today = new Date();
            const thirtyDaysAgo = new Date(today);
            thirtyDaysAgo.setDate(today.getDate() - 30);

            document.getElementById('startDate').value = thirtyDaysAgo.toISOString().split('T')[0];
            document.getElementById('endDate').value = today.toISOString().split('T')[0];

            // Apply initial filter
            updatePieChart(
                document.getElementById('startDate').value,
                document.getElementById('endDate').value
            );

            // Add event listener for filter button
            document.getElementById('applyDateFilter').addEventListener('click', function() {
                const startDate = document.getElementById('startDate').value;
                const endDate = document.getElementById('endDate').value;
                
                if (startDate && endDate) {
                    updatePieChart(startDate, endDate);
                }
            });

            // Area Chart Data
            <?php
                // Get the min and max date
                $stmt = $conn->prepare("SELECT MIN(DATE(created_at)) as min_date, MAX(DATE(created_at)) as max_date FROM news");
                $stmt->execute();
                $range = $stmt->get_result()->fetch_assoc();
                $min_date = $range['min_date'];
                $max_date = $range['max_date'];

                // Get counts per date
                $counts = [];
                $stmt = $conn->prepare("SELECT DATE(created_at) as post_date, COUNT(*) as count 
                                      FROM news 
                                      GROUP BY DATE(created_at) 
                                      ORDER BY post_date");
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $counts[$row['post_date']] = (int)$row['count'];
                }

                // Fill all dates from min to max
                $all_dates = [];
                $current = strtotime($min_date);
                $end = strtotime($max_date);
                while ($current <= $end) {
                    $date_str = date('Y-m-d', $current);
                    $all_dates[] = $date_str;
                    $current = strtotime('+1 day', $current);
                }

                $chart_labels = [];
                $chart_data = [];
                foreach ($all_dates as $date) {
                    $chart_labels[] = $date;
                    $chart_data[] = isset($counts[$date]) ? $counts[$date] : 0;
                }
            ?>

            // Initialize Area Chart
            const monthlyNewsCtx = document.getElementById('monthlyNewsChart');
            if (monthlyNewsCtx) {
                new Chart(monthlyNewsCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($chart_labels); ?>,
                        datasets: [{
                            label: 'Number of News Posts',
                            data: <?php echo json_encode($chart_data); ?>,
                            borderColor: 'rgb(75, 192, 192)',
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            },
                            x: {
                                type: 'time',
                                time: {
                                    unit: 'day',
                                    displayFormats: {
                                        day: 'MMM D'
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        }
                    }
                });
            }
        });

        // Hide all sections except dashboard by default
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('.section-link');
            const sections = document.querySelectorAll('.section-content');
            
            // Function to show a specific section
            function showSection(sectionId) {
                sections.forEach(sec => {
                    if (sec.id === sectionId) {
                        sec.classList.remove('hidden');
                    } else {
                        sec.classList.add('hidden');
                    }
                });
            }

            // Check if there's a hash in the URL
            if (window.location.hash) {
                const sectionId = window.location.hash.substring(1);
                showSection(sectionId);
            }

            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sectionId = this.getAttribute('data-section');
                    showSection(sectionId);
                });
            });

            // Show toast if there's an alert in session
            <?php if (isset($_SESSION['alert'])): ?>
                showToast(<?php echo json_encode($_SESSION['alert']); ?>);
                <?php unset($_SESSION['alert']); ?>
            <?php endif; ?>
        });

        function showToast(response) {
            const toast = document.getElementById('toast');
            const toastStatus = document.getElementById('toastStatus');
            const toastTitle = document.getElementById('toastTitle');
            const toastMessage = document.getElementById('toastMessage');
            const toastProgressBar = document.getElementById('toastProgressBar');
            
            // Reset classes
            toast.classList.remove('success', 'error');
            toastStatus.classList.remove('success', 'error');
            
            if(response.status === "success") {
                toastStatus.innerHTML = '<i class="fas fa-check text-green-500"></i>';
                toast.classList.add('success');
            } else {
                toastStatus.innerHTML = '<i class="fas fa-times text-red-500"></i>';
                toast.classList.add('error');
            }
            
            toastTitle.innerHTML = response.status;
            toastMessage.innerHTML = response.message;
            
            // Show toast
            toast.classList.add('show');
            
            // Reset and start progress bar
            toastProgressBar.style.width = '100%';
            setTimeout(() => {
                toastProgressBar.style.width = '0%';
            }, 100);

            // Hide toast after 3 seconds
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    </script>
</body>
</html> 