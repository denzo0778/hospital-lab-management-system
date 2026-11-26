<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Lab Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-image: url('assets/images/hospital1.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            overflow-y: auto;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .landing-container {
            text-align: center;
            color: white;
            padding: 40px;
            max-width: 1100px;
            width: 100%;
            background: rgba(12, 28, 76, 0.42);
            border-radius: 20px;
            backdrop-filter: blur(6px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22);
        }
        .landing-container h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .landing-logo {
            display: block;
            width: min(100%, 320px);
            height: auto;
            margin: 0 auto 20px;
            border-radius: 12px;
        }
        .landing-container p {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 30px;
        }
        .button-row {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 10px;
        }
        .btn-landing {
            background: white;
            color: #667eea;
            padding: 15px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 18px;
            transition: all 0.3s;
            display: inline-block;
            min-width: 170px;
        }
        .btn-landing:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            color: #667eea;
            text-decoration: none;
        }
        .btn-landing-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        .btn-landing-outline:hover {
            background: white;
            color: #667eea;
        }
        .btn-landing-primary {
            background: #1f2a6d;
            color: #ffffff;
            border: 2px solid #1f2a6d;
        }
        .btn-landing-primary:hover {
            background: #ffffff;
            color: #1f2a6d;
        }
        .features {
            margin-top: 40px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        .feature-item {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        .feature-item i {
            font-size: 30px;
            margin-bottom: 10px;
            display: block;
        }
        .feature-item h6 {
            margin: 0;
            font-weight: 600;
        }
        .landing-footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-top: 40px;
            padding: 20px 24px 14px;
            border: 1px solid rgba(255,255,255,0.28);
            border-radius: 12px;
            background: rgba(18, 22, 76, 0.24);
            font-size: 14px;
            text-align: left;
        }
        .landing-footer strong {
            display: block;
            margin-bottom: 5px;
        }
        .landing-footer a {
            color: white;
            opacity: 0.9;
        }
        .landing-footer small {
            flex-basis: 100%;
            opacity: 0.7;
            grid-column: 1 / -1;
            padding-top: 12px;
            border-top: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        @media (max-width: 768px) {
            .features {
                grid-template-columns: repeat(2, 1fr);
            }
            .landing-container h1 {
                font-size: 32px;
            }
            .landing-footer {
                grid-template-columns: 1fr;
            }
            .landing-footer small {
                grid-column: auto;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <img class="landing-logo" src="assets/images/logo.jpg" alt="Hospital Lab Management System">
        <h1>Hospital Lab Management</h1>
        <p>Streamline your laboratory operations with our comprehensive management system</p>
        
        <div class="button-row">
            <a href="pages/login.php" class="btn-landing btn-landing-primary">🔐 Login</a>
            <a href="pages/register.php" class="btn-landing">📝 Register</a>
            <a href="pages/dashboard.php" class="btn-landing btn-landing-outline">📊 Dashboard</a>
        </div>

        <div class="features">
            <div class="feature-item">
                <i>📋</i>
                <h6>Manage Orders</h6>
                <small style="opacity:0.8;">Track lab orders</small>
            </div>
            <div class="feature-item">
                <i>👨‍⚕️</i>
                <h6>Patients</h6>
                <small style="opacity:0.8;">Patient records</small>
            </div>
            <div class="feature-item">
                <i>🧪</i>
                <h6>Test Catalog</h6>
                <small style="opacity:0.8;">Manage tests</small>
            </div>
            <div class="feature-item">
                <i>📊</i>
                <h6>Reports</h6>
                <small style="opacity:0.8;">Analytics & insights</small>
            </div>
        </div>
        
        <footer class="landing-footer">
            <div>
                <strong>Contact Us</strong><br>
                <a href="mailto:info@hospital-lab.local">info@hospital-lab.local</a>
            </div>
            <div>
                <strong>Location</strong><br>
                <a href="https://www.openstreetmap.org/?mlat=2.7746&mlon=32.2990#map=13/2.7746/32.2990" target="_blank" rel="noopener noreferrer">Gulu, Uganda - Open map</a><br>
                <a href="https://www.google.com/maps/search/Gulu%2C%20Uganda" target="_blank" rel="noopener noreferrer">Open in Google Maps</a>
            </div>
            <small>&copy; <?php echo date('Y'); ?> Hospital Lab Management System. All rights reserved.</small>
        </footer>
    </div>
</body>
</html>