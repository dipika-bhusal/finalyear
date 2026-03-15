<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - News Portal</title>
    <!-- fontawesome cdn  -->
    <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css"
        integrity="sha384-AYmEC3Yw5cVb3ZcuHtOA93w35dYTsvhLPVnYs9eStHfGJvOvKxVfELGroGkvsg+p" crossorigin="anonymous" />
    <link rel="stylesheet" href="toastify/toastify.css">
    <script src="toastify/toastify.js"></script>
     <!-- custom css -->
     <link rel="stylesheet" href="css/style.css">
    <script src="js/tailstyle.js"></script>
</head>

<body>

    <?php
    session_start();
    require_once 'includes/db_connect.php';

    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($email) || empty($password)) {
            $error = "All fields are required";
        } else {
            // Check user credentials
            $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Redirect based on role
                    switch ($user['role']) {
                        case 'admin':
                            header('Location: admin_dashboard.php');
                            break;
                        case 'editor':
                            header('Location: editor_dashboard.php');
                            break;
                        case 'reporter':
                            header('Location: reporter_dashboard.php');
                            break;
                        default:
                            header('Location: index.php');
                    }
                    exit();
                } else {
                    $error = "Invalid email or password";
                }
            } else {
                $error = "Invalid email or password";
            }
        }
    }

    ?>

    <!-- toast  -->
    <section id="toast"  class="toast top-[85px]  shadow-xl text-white">
            <div class="flex px-2  py-2 ">
                <div  class="my-1 mr-3">
                    <button id="toastStatus" class=" rounded-full bg-transparent border-2 border-solid">

                    </button>
                </div>
                <div>
                    <h2 id="toastTitle" class="font-bold "></h2>
                    <p id="toastMessage"></p>
                </div>
            </div>
            <div id="toastProgressBar" class="progress-bar"></div>
    </section>
    <!-- toast end -->


    <!-- Login page starts  -->

    <div class="min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-white rounded-lg shadow-md p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Login</h2>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Login
                    </button>
                </div>

                <div class="text-center">
                    <p class="text-gray-600">Don't have an account? 
                        <a href="register.php" class="text-blue-500 hover:text-blue-600">
                            Register here
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Login page ends  -->
</body>

<script>
        <?php
            if (isset($_SESSION['alert']))
            {


                $response = json_encode($_SESSION['alert']);
                echo "
                console.log('hi');
                showToast($response);
                unsetSession();
                
                ";
        
            }
        ?>
        function showToast(response)
        {
            console.log(response.status);
            var toast = document.getElementById('toast');
            var toastStatus = document.getElementById('toastStatus');
            var toastTitle = document.getElementById('toastTitle');
            var toastMessage = document.getElementById('toastMessage');
            var toastProgressBar = document.getElementById('toastProgressBar');
            if(response.status =="success")
            {
                toastStatus.innerHTML='<i class="fas fa-check"></i>';
                toastStatus.classList.add('success');
                toast.classList.add('success');

            }
            else
            {
                toastStatus.innerHTML='<i class="fa fa-times"></i>';
                toastStatus.classList.add('error');
                toast.classList.add('error');

            }
            toastTitle.innerHTML=response.status;
            toastMessage.innerHTML=response.message;
            toast.classList.add('show');

            toastProgressBar.style.width = '100%';
            toastProgressBar.style.width = '0%';

            setTimeout(function()
            {
                toast.classList.remove('show');
            }, 3000);
        }
        function unsetSession()
        {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'unset_session.php', true);
            xhr.send();
        }


    </script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


</html>