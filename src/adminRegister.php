<?php

require_once 'database.php'; 

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // checks if the fields are empty
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = '<div class="error-message">All fields are required.</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="error-message">Passwords do not match.</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="error-message">Password must be at least 6 characters long.</div>';
    } else {
        
        // declaring variables for the prepared statements.
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // prepared statement
        $stmt = $conn->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");

        // passing the variables into the query 
        $stmt->bind_param("sss", $username, $email, $hashed_password);
        
        // checks if the query is sucessful
        if ($stmt->execute()) {
            $message = '<div class="success-message">✅ Admin account created successfully! You can now login.</div>';
        } else {
            if ($conn->errno == 1062) {
                $message = '<div class="error-message">Username or Email already exists.</div>';
            } else {
                $message = '<div class="error-message">Error creating account: ' . $stmt->error . '</div>';
            }
        }

    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; display: flex; justify-content: center; align-items: center; background: linear-gradient(135deg, #141e30, #243b55); }
        .login-box { 
            background: rgba(255, 255, 255, 0.1); 
            backdrop-filter: blur(12px); 
            border-radius: 15px; 
            padding: 2.5rem; 
            width: 100%; 
            max-width: 380px; 
            color: white; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.3); 
        }
        h1 { margin-bottom: 1.5rem; font-size: 1.8rem; text-align: center; }
        
        .message-box { text-align: center; margin-bottom: 1rem; font-size: 0.9rem; font-weight: 500; }
        .error-message { color: #ff4d4d; }
        .success-message { color: #5cb85c; }
        
        input { 
            width: 100%; padding: 12px; margin: 0.5rem 0 1rem; border: none; 
            border-radius: 8px; background: rgba(255, 255, 255, 0.2); 
            color: white; font-size: 1rem; 
        }
        input::placeholder { color: #ddd; }
        button { 
            width: 100%; padding: 12px; background: #00c6ff; color: #141e30; 
            border: none; border-radius: 8px; font-size: 1.1rem; cursor: pointer; 
            font-weight: 600; transition: 0.3s; 
        }
        button:hover { background: #0072ff; color: white; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>Register New Admin</h1>
        
        <div class="message-box">
            <?php echo $message; ?>
        </div>

        <form method="POST" action="adminRegister.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Password (min 6 chars)" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit">Create Admin Account</button>
        </form>

        <p style="margin-top: 15px; text-align: center; font-size: 0.9rem;">
            Already registered? <a href="adminLogin.php" style="color: #00c6ff; text-decoration: none;">Go to Login</a>
        </p>
    </div>
</body>
</html>