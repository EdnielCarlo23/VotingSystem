<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: BallotPosition.php");
    exit();
}

$voter_name = $_SESSION['firstname'] ?? 'Voter';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Submitted</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .success-container {
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
            border-top: 5px solid #28a745;
        }
        .success-container h1 {
            color: #28a745;
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        .success-container p {
            color: #555;
            font-size: 1.1rem;
            margin-bottom: 30px;
        }
        .success-icon {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 25px;
            animation: pulse 1.5s infinite;
        }
        .btn-return {
            background-color: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 1rem;
            transition: background-color 0.3s;
        }
        .btn-return:hover {
            background-color: #0056b3;
        }
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <i class="fas fa-check-circle success-icon"></i>
        <h1>Success!</h1>
        <p>Thank you! Your votes have been submitted successfully.</p>
        <p>You may now return to the dashboard.</p>
        <a href="Dashboard.php" class="btn-return"><i class="fas fa-arrow-left"></i> Go to Dashboard</a>
    </div>
</body>
</html>