<?php
session_start();

// 1. Authentication Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('header.php');
include('database.php'); 

// Get the Election ID from the URL
$election_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($election_id === 0) {
    $_SESSION['error_message'] = "Invalid election ID specified for editing.";
    header('Location: manage_election_title.php');
    exit();
}

// 2. Fetch Existing Data
$stmt = $conn->prepare("SELECT election_id, title, start_date, end_date FROM election WHERE election_id = ?");
$stmt->bind_param("i", $election_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = "Election title not found.";
    header('Location: manage_election_title.php');
    exit();
}

$title_data = $result->fetch_assoc();
$stmt->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Election Title</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f6f9; }
        .container { max-width: 600px; margin: 50px auto; padding: 0 30px; }
        .management-box { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 8px rgba(0,0,0,0.08); }
        .management-box h1 { color: #1a2a40; font-size: 1.8rem; margin-bottom: 25px; border-bottom: 2px solid #f4f6f9; padding-bottom: 10px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input[type="text"],
        .form-group input[type="date"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 1rem; }
        
        .btn-update { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 1rem; transition: background 0.2s; }
        .btn-update:hover { background: #0056b3; }
        .btn-cancel { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 1rem; margin-left: 10px; text-decoration: none; display: inline-block;}
        
        .alert.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; padding: 15px; margin-bottom: 20px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <div class="management-box">
            <h1>Edit Election Title</h1>
            
            <form action="update_election_title.php" method="POST">
                
                <input type="hidden" name="election_id" value="<?php echo htmlspecialchars($title_data['election_id']); ?>">

                <div class="form-group">
                    <label for="election_title">Election Title:</label>
                    <input type="text" id="election_title" name="election_title" 
                           value="<?php echo htmlspecialchars($title_data['title']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="start_date">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" 
                           value="<?php echo htmlspecialchars($title_data['start_date']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date:</label>
                    <input type="date" id="end_date" name="end_date" 
                           value="<?php echo htmlspecialchars($title_data['end_date']); ?>" required>
                </div>
                
                <button type="submit" class="btn-update">Update Title</button>
                <a href="manage_election_title.php" class="btn-cancel">Cancel</a>
                
            </form>
        </div>
    </div>
</body>
</html>