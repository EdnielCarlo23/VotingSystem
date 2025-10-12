<?php
require_once 'database.php';
session_start();

$login_error_message = '';

// Redirect to dashboard if already logged in
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: Dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']); 
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $login_error_message = 'Please enter both username and password.';
    } else {
        // Only check user_ID and password
        $sql = "SELECT user_ID, password FROM users WHERE username = ?"; 
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("s", $username); 
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['user_ID'];  
                    $_SESSION['username'] = $username;
                    $_SESSION['loggedin'] = true;

                    header("Location: Dashboard.php");
                    exit();
                } else {
                    $login_error_message = 'Invalid username or password.';
                }
            } else {
                $login_error_message = 'Invalid username or password.';
            }

            $stmt->close();
        } else {
            $login_error_message = 'Database error. Please try again later.';
        }
    }
}

$show_modal = !empty($login_error_message);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting System Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: #ffffff; color: #1a202c; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #2b2f3a; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #4a5568; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #5a6578; }
        .navbar { height: 70px; background: #010a24ff; padding: 1rem 1.5rem 1rem 1rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .navbar a { text-decoration: none; }
        .navbar li { list-style: none; }
        .logo { color: #ffffffff; font-size: 1.5rem; font-weight: 700; letter-spacing: 0.05em; }
        .menu-items { display: flex; align-items: center; gap: 1.5rem; }
        .menu-items a { color: #d1d5db; transition: color 200ms ease-in-out; }
        .menu-items a:hover { color: #ffffff; }
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: hidden; }
        .hero-section { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.5rem; background-color: beige; color: #1a202c; min-height: 100vh; }
        .text-column { max-width: 50%; text-align: center; margin-bottom: 2rem; padding-right: 0; }
        .text-column h1 { font-size: 3rem; font-weight: 800; line-height: 1.25; margin-bottom: 1rem; }
        .text-column p { font-size: 1.25rem; font-weight: 300; margin-bottom: 2rem; }
        .animation-column { width: 100%; display: flex; align-items: center; justify-content: center; }
        #LoginBtn { background: #FEE100; color: #000080; height: 40px; font-weight: bold; font-size: 1rem; width: 120px; border: none; padding: 10px; border-radius: 10px; transition: background 0.3s ease, color 0.4s ease-in; }
        #LoginBtn:hover { color: white; background: #000080; }
        @media (min-width: 768px) {
            .hero-section { flex-direction: row; padding: 3rem; }
            .text-column { width: 50%; text-align: left; margin-bottom: 0; padding-right: 3rem; }
            .text-column h1 { font-size: 4.5rem; }
            .text-column p { font-size: 1.5rem; }
            .animation-column { width: 50%; }
        }
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background-color: #fff; padding: 2.5rem; border-radius: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); width: 90%; max-width: 400px; animation: fadeIn 0.3s ease-in-out; position: relative; }
        .modal-content h2 { font-size: 2rem; font-weight: 700; margin-bottom: 2rem; text-align: center; color: #2B5EA8; }
        .modal-content label { font-size: 0.9rem; font-weight: 600; display: block; margin-bottom: 0.5rem; color: #4a5568; }
        .modal-content input { width: 100%; padding: 0.75rem 0.5rem; border: none; border-bottom: 2px solid #e2e8f0; margin-bottom: 2rem; font-size: 1rem; outline: none; transition: border-color 0.3s ease; }
        .modal-content input:focus { border-color: #2B5EA8; }
        .modal-content form { display: flex; flex-direction: column; align-items: center; }
        .modal-content .login-btn { background-color: #2B5EA8; color: #ffffff; font-weight: 600; padding: 0.75rem 2rem; border-radius: 0.75rem; border: none; cursor: pointer; transition: background-color 0.3s ease, transform 0.2s ease; width: 100%; margin-bottom: 1rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .modal-content .login-btn:hover { background-color: #1f427d; transform: translateY(-2px); }
        .modal-content a { color: #2B5EA8; font-size: 0.875rem; text-decoration: none; transition: text-decoration 0.3s ease; }
        .modal-content a:hover { text-decoration: underline; }
        .error-message { color: #e53e3e; font-size: 0.875rem; font-weight: 500; margin-top: -1.5rem; margin-bottom: 1.5rem; text-align: center; display: block; }
        
        /* ----------------------------------------------------------- */
        /* --- CORRECTED CSS FOR PASSWORD ICON ALIGNMENT AND MARGINS --- */
        /* ----------------------------------------------------------- */
        .password-container { 
            position: relative; 
            display: block; 
            /* FIX: Ensure container takes full width of the form parent */
            width: 100%; 
            margin-bottom: 2rem; 
        }
        
        /* FIX: Ensure the input inside the container takes 100% of the container width */
        .password-container input {
            width: 100%; 
            margin-bottom: 0; 
            padding-right: 40px; /* Make space for the icon */
        }
        
        /* ADJUSTMENT: Icon positioning for better vertical alignment (14px works well here) */
        .toggle-password { 
            position: absolute; 
            right: 10px; 
            top: 14px; 
            cursor: pointer; 
            font-size: 1.0em; 
            z-index: 10; 
        }
        /* ----------------------------------------------------------- */
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-white text-gray-900 flex flex-col h-screen overflow-hidden">

    <nav class="navbar">
        <div class="Logo-Container" style="display:flex; align-items:center; gap:15px;">
            <img src="/STI VOTING SYSTEM/src/img/logo.png" alt="school-logo" style="height:50px; width:50px; border-radius:15px;">
            <div class="logo">STI Voting System</div>
        </div>
        <div class="btn-container">
            <button type="button" id="LoginBtn">Login</button>
        </div>
    </nav>

    <main class="main-content">
        <div class="hero-section">
            <div class="text-column">
                <h1>Welcome to <br> STI Voting System</h1>
                <p>Empowering every voice, shaping our future—one vote at a time.</p>
            </div>

            <div style="min-width:40%; height:100vh; display:grid; place-items:center;">
                <img src="https://media3.giphy.com/media/v1.Y2lkPTc5MGI3NjExMjRpOXc1Zml1ajE4cHNqd21nOHdiczN5NHdhc3ZkcjV6N2xrY3k4aCZlcD12MV9pbnRlcm5hbF9naWZfYnlfaWQmY3Q9Zw/muJhgm6uTO59MuYz7q/giphy.gif" alt="vote.gif"
                style="max-width:300px; height:300px; border-radius:10%; box-shadow:13px 13px black;">
            </div>
        </div>
    </main>

    <div id="loginModal" class="modal" style="display: <?php echo $show_modal ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <h2>Log in</h2>
            <form action="index.php" method="post">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">

                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" placeholder="Enter password">
                    <span class="toggle-password" id="togglePassword">👀</span>
                </div>
                
                <?php if (!empty($login_error_message)): ?>
                    <span class="error-message"><?php echo htmlspecialchars($login_error_message); ?></span>
                <?php endif; ?>

                <button type="submit" class="login-btn">Sign in</button>
                <a href="Registration.php">Don't have an account yet?</a>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const loginBtn = document.getElementById('LoginBtn');
            const modal = document.getElementById('loginModal');

            loginBtn.addEventListener('click', () => modal.style.display = 'flex');

            window.addEventListener('click', (event) => {
                if (event.target === modal) modal.style.display = 'none';
            });

            <?php if ($show_modal): ?>
                modal.style.display = 'flex';
            <?php endif; ?>
            
            // Simplified JavaScript for the password toggle functionality
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');

            if (togglePassword && password) {
                togglePassword.addEventListener('click', function () {
    
                    if (password.type === 'password') {
                        password.type = 'text';
                        this.textContent = '👁️'; 
                    } else {
                        password.type = 'password';
                        this.textContent = '👀'; 
                    }
                    
                });
            }
        });
    </script>

</body>
</html>