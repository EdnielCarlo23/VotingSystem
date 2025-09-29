<?php 
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('header.php');
// IMPORTANT: Include database connection
include('database.php'); // Assuming database.php is one directory up

// ==========================================================
// MESSAGE HANDLING
// ==========================================================
$message = '';
$message_type = '';

if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
} elseif (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'error';
    unset($_SESSION['error_message']);
}
// ==========================================================


// ==========================================================
// PHP LOGIC: Fetch Existing Election Titles for the Table
// ==========================================================
$election_titles = [];
// Assuming your election table is named 'election' and has columns: election_id, title, start_date, end_date
$query = "SELECT election_id, title, start_date, end_date FROM election ORDER BY start_date DESC";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $election_titles[] = $row;
    }
} else {
    // Set an error message if the query fails
    $message = "Error fetching titles: " . $conn->error;
    $message_type = 'error';
}

// Close connection after fetching data
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Manage Election Titles</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
    /* --- Message Styles --- */
    .alert {
        padding: 15px;
        margin: 20px auto;
        max-width: 800px;
        border: 1px solid transparent;
        border-radius: 6px;
        text-align: center;
        font-weight: 500;
    }
    .alert.success {
        color: #155724;
        background-color: #d4edda;
        border-color: #c3e6cb;
    }
    .alert.error {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }

    body {
        margin: 0;
        padding:0;
        box-sizing:border-box;
        font-family: 'Poppins', sans-serif;
        background-color: #f4f6f9;
    }

    .container {
        padding: 20px;
    }

    .management-box {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.08);
        max-width: 800px;
        margin: 20px auto;
    }

    .management-box h1 {
        color: #1a2a40;
        font-size: 1.8rem;
        margin-bottom: 25px;
        border-bottom: 2px solid #f4f6f9;
        padding-bottom: 10px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-group input[type="text"],
    .form-group input[type="date"] {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 1rem;
        box-sizing: border-box;
    }
    
    .submit-btn {
        background: #2ecc71; 
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 1rem;
        transition: background 0.2s;
    }

    .submit-btn:hover {
        background: #27ae60;
    }
    
    /* --- Table Styles for Existing Titles --- */
    .titles-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        font-size: 0.95rem;
    }
    .titles-table th, .titles-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    .titles-table th {
        background-color: #f7f7f7;
        font-weight: 600;
    }
    .titles-table td .btn-action {
        padding: 6px 10px;
        text-decoration: none;
        border-radius: 4px;
        margin-right: 5px;
        font-size: 0.85rem;
        display: inline-block;
        color: white;
    }
    .btn-edit {
        background-color: #007bff;
    }
    .btn-edit:hover {
        background-color: #0056b3;
    }
    .btn-delete {
        background-color: #dc3545;
    }
    .btn-delete:hover {
        background-color: #c82333;
    }
    .no-titles-info {
        padding: 15px;
        background-color: #fff3cd;
        border: 1px solid #ffeeba;
        color: #856404;
        border-radius: 5px;
        text-align: center;
    }
</style>
</head>
<body>
    <?php if ($message): ?>
        <div class="alert <?php echo $message_type; ?>">
            <i class="fas fa-<?php echo ($message_type === 'success' ? 'check-circle' : 'exclamation-triangle'); ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <div class="container">

        <div class="management-box">
            <h1>Create New Election Title</h1>

            <form action="process_electionTitle.php" method="POST">
                
                <div class="form-group">
                    <label for="election_title">Election Title:</label>
                    <input type="text" id="election_title" name="election_title" placeholder="e.g., Student Council Election 2025" required>
                </div>

                <div class="form-group">
                    <label for="start_date">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" required>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date:</label>
                    <input type="date" id="end_date" name="end_date" required>
                </div>
                
                <button type="submit" class="submit-btn">Save Election Title</button>
                
            </form>

            <h2 style="margin-top: 40px; color: #1a2a40; font-size: 1.5rem;">Existing Election Titles</h2>
            
            <?php if (!empty($election_titles)): ?>
            <table class="titles-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($election_titles as $title): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($title['title']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($title['start_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($title['end_date'])); ?></td>
                        <td>
                            <a href="edit_election_title.php?id=<?php echo $title['election_id']; ?>" class="btn-action btn-edit">Edit</a>
                            <a href="delete_election_title.php?id=<?php echo $title['election_id']; ?>" onclick="return confirm('Are you sure you want to delete the title: <?php echo addslashes($title['title']); ?>?')" class="btn-action btn-delete">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="no-titles-info">
                    <i class="fas fa-info-circle"></i> No election titles have been created yet.
                </div>
            <?php endif; ?>

        </div>

    </div>
</body>
</html>