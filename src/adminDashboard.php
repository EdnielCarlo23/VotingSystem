<?php 
    session_start(); 
    // 1. Basic Admin Authentication Check
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: adminLogin.php');
        exit();
    }

    include('header.php');
    include('fetch_dashboard_data.php'); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - STI Voting System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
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

        .cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        }

        .card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }

        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 15px auto;
        }
        .card-blue .card-icon { background: #3498db; }
        .card-purple .card-icon { background: #9b59b6; }
        .card-green .card-icon { background: #2ecc71; }
        .card-orange .card-icon { background: #f39c12; } 
        .card-yellow .card-icon { background: #f1c40f; } 
        
        .card h2 {
            margin: 10px 0 5px;
            font-size: 2.2rem;
            color: #1a2a40;
        }

        .card p {
            color: #666;
            font-size: 1rem;
        }

        .card-btn {
            display: inline-block;
            margin-top: 12px;
            padding: 8px 16px;
            color: #fff;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: background 0.2s;
            text-decoration: none;
        }
        .card-green{display:flex; justify-content:center; align-items:center; flex-direction:column;}
        
        .card-blue .card-btn { background: #3498db; }
        .card-purple .card-btn { background: #9b59b6; }
        .card-green .card-btn { background: #2ecc71; }
        .card-orange .card-btn { background: #f39c12; }
        .card-yellow .card-btn { background: #f1c40f; }
        
        .card-blue .card-btn:hover { background: #2980b9; }
        .card-purple .card-btn:hover { background: #8e44ad; }
        .card-green .card-btn:hover { background: #27ae60; }
        .card-orange .card-btn:hover { background: #e67e22; }
        .card-yellow .card-btn:hover { background: #f39c12; } 

        .card-blue .card-icon { background: #3498db; }
        .card-blue .card-btn { background: #3498db; }
        .card-blue .card-btn:hover { background: #2980b9; } 

</style>
</head>
<body>
    <div class="container">

        <div class="cards">

            <div class="card card-green">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h2><?php echo$total_voters; ?></h2>
                <p>Registered Voters</p>
            </div>

            <div class="card card-blue">
                <div class="card-icon">
                    <i class="fas fa-poll"></i> 
                </div>
                <h2>Results</h2>
                <p>Manage/Release Poll Results</p>
                <a href="manageResults.php" class="card-btn">Manage</a>
            </div>

            <div class="card card-purple">
                <div class="card-icon"><i class="fas fa-user-tie"></i></div>
                <h2><?php echo $total_candidates; ?></h2>
                <p>Total Candidates</p>
                <a href="manageCandidates.php" class="card-btn">Manage</a>
            </div>

            <div class="card card-yellow">
                <div class="card-icon">
                    <i class="fas fa-calendar-alt"></i> 
                </div>
                <h2>Title</h2>
                <p>Create Election Title</p>
                <a href="create_electionTitle.php" class="card-btn">Manage</a>
            </div>
        
        </div>
    </div>
</body>
</html>