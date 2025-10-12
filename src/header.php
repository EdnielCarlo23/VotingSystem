<style>
    .menu-open {
        overflow: hidden;
    }
    
    .admin-header {
        background-color: #1a2a40;
        padding: 1rem 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: white;
    }
    .logo-container {
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 1000;
    }
    .logo-img {
        height: 40px;
        border-radius: 8px;
    }
    .header-title {
        margin: 0;
        font-size: 1.5rem;
        color: white;
        white-space: nowrap; 
    }
    .admin-nav {
        display: flex; 
        gap: 20px;
        margin-bottom: 0; 
        transition: transform 0.3s ease-out;
    }
    .admin-nav a {
        color: white;
        text-decoration: none;
        font-weight: 500;
        padding: 5px 0;
        transition: color 0.2s;
    }
    .logout-link {
        color: #ff4d4d !important;
    }
    .logout-link:hover {
        color: #ff8080 !important;
    }

    .hamburger-menu {
        display: none; 
        background: none;
        border: none;
        color: white;
        font-size: 2rem;
        cursor: pointer;
        z-index: 1001; 
        padding: 0;
    }

    @media (max-width: 768px) {
        .admin-header {
            padding: 1rem 1.5rem; 
        }
        
        .hamburger-menu {
            display: block;
        }

        .admin-nav {
            position: fixed; 
            display: flex; 
            flex-direction: column;
            top: 0;
            right: 0;
            width: 70%; 
            height: 100vh; 
            background-color: #1a2a40;
            box-shadow: -4px 0 10px rgba(0, 0, 0, 0.2);
            padding: 5rem 1.5rem 1.5rem;

            transform: translateX(100%);
            z-index: 1000;
        }

        .admin-nav.active {
            transform: translateX(0);
        }

        .admin-nav a {
            padding: 1rem 0;
            font-size: 1.1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1); 
        }
        
        .admin-nav a:last-child {
            border-bottom: none;
        }
    }
</style>

<header class="admin-header">
    <div class="logo-container">
        <img src="logo.png" alt="STI Logo" class="logo-img" style="border: 2px solid white;"> 
        <h1 class="header-title">STI Voting System</h1>
    </div>

    <button class="hamburger-menu" aria-label="Toggle navigation" id="menu-button">
        <span id="menu-icon">☰</span>
    </button>

    <nav class="admin-nav" id="main-nav">
        <a href="adminDashboard.php">🏠 Dashboard</a>
        <a href="candidate.php">👤 Create Candidate</a>
        <a href="manageCandidates.php">👥 Manage Candidates</a>
        
        <a href="adminLogout.php" class="logout-link">
            ➜] Logout
        </a>
    </nav>
</header>

<script>
    // script for Toggling the Menu
    document.addEventListener('DOMContentLoaded', () => {
        const nav = document.getElementById('main-nav');
        const menuButton = document.getElementById('menu-button');
        const menuIcon = document.getElementById('menu-icon');
        const body = document.body; 

        menuButton.addEventListener('click', () => {
            const isActive = nav.classList.toggle('active');
            body.classList.toggle('menu-open', isActive);
            if (isActive) {
                menuIcon.textContent = '✕';
                menuButton.setAttribute('aria-expanded', 'true');
            } else {
                menuIcon.textContent = '☰';
                menuButton.setAttribute('aria-expanded', 'false');
            }
        });
    });
</script>
