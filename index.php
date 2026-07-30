<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMUCT IEMS - Smart University Portal</title>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #090d16;
            --primary: #38bdf8;
            --primary-glow: rgba(56, 189, 248, 0.4);
            --accent-purple: #818cf8;
            --accent-green: #34d399;
            --glass-bg: rgba(15, 23, 42, 0.65);
            --glass-border: rgba(255, 255, 255, 0.12);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-x: hidden;
            position: relative;
        }

        /* Ambient Glow Background Orbs */
        .ambient-orb-1 {
            position: absolute;
            top: -150px;
            left: -150px;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.15) 0%, rgba(0, 0, 0, 0) 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        .ambient-orb-2 {
            position: absolute;
            bottom: -150px;
            right: -150px;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(129, 140, 248, 0.18) 0%, rgba(0, 0, 0, 0) 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        /* Navbar Header */
        header {
            position: relative;
            z-index: 10;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }
        .logo-container {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .logo-icon-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 0 20px var(--primary-glow);
            border: 2px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-icon-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .logo-text h3 { font-size: 20px; font-weight: 800; tracking-spacing: -0.5px; background: linear-gradient(to right, #fff, #94a3b8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .logo-text p { font-size: 11px; color: var(--text-muted); font-weight: 600; letter-spacing: 1px; }

        .system-status {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(52, 211, 153, 0.1);
            border: 1px solid rgba(52, 211, 153, 0.3);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 12px;
            color: var(--accent-green);
            font-weight: 600;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            background-color: var(--accent-green);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--accent-green);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
        }

        /* Main Container */
        main {
            position: relative;
            z-index: 10;
            max-width: 1140px;
            margin: 0 auto;
            padding: 60px 20px;
            width: 100%;
        }

        .hero-section {
            text-align: center;
            margin-bottom: 55px;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 30px;
            color: var(--primary);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .hero-title {
            font-size: 46px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 16px;
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 50%, #94a3b8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-title span {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent-purple) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-desc {
            font-size: 17px;
            color: var(--text-muted);
            max-width: 620px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
        }

        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 38px 30px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: transparent;
            transition: background 0.35s ease;
        }

        .card:hover {
            transform: translateY(-8px);
            border-color: rgba(255, 255, 255, 0.25);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.6);
        }

        .card-teacher:hover::before { background: linear-gradient(90deg, #38bdf8, #0284c7); }
        .card-student:hover::before { background: linear-gradient(90deg, #818cf8, #4f46e5); }
        .card-login:hover::before { background: linear-gradient(90deg, #34d399, #059669); }

        .card-icon-wrapper {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 24px;
        }
        .icon-teacher { background: rgba(56, 189, 248, 0.12); color: var(--primary); border: 1px solid rgba(56, 189, 248, 0.2); }
        .icon-student { background: rgba(129, 140, 248, 0.12); color: var(--accent-purple); border: 1px solid rgba(129, 140, 248, 0.2); }
        .icon-login { background: rgba(52, 211, 153, 0.12); color: var(--accent-green); border: 1px solid rgba(52, 211, 153, 0.2); }

        .card h2 {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 12px;
        }
        .card p {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .btn-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 14px 20px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s ease;
        }
        
        .btn-teacher {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(2, 132, 199, 0.3);
        }
        .btn-teacher:hover {
            box-shadow: 0 6px 20px rgba(2, 132, 199, 0.5);
            transform: scale(1.02);
        }

        .btn-student {
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
        }
        .btn-student:hover {
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.5);
            transform: scale(1.02);
        }

        .btn-login {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
        }
        .btn-login:hover {
            box-shadow: 0 6px 20px rgba(5, 150, 105, 0.5);
            transform: scale(1.02);
        }

        /* Footer */
        footer {
            position: relative;
            z-index: 10;
            text-align: center;
            padding: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 13px;
            color: var(--text-muted);
        }

        @media (max-width: 768px) {
            header { padding: 18px 20px; }
            .hero-title { font-size: 32px; }
            .hero-desc { font-size: 15px; }
        }
    </style>
</head>
<body>

    <div class="ambient-orb-1"></div>
    <div class="ambient-orb-2"></div>

    <header>
        <div class="logo-container">
            <div class="logo-icon-img">
                <img src="logo.png" alt="SMUCT CSE & CSIT Logo">
            </div>
            <div class="logo-text">
                <h3>SMUCT IEMS</h3>
                <p>DEPARTMENT OF CSE & CSIT</p>
            </div>
        </div>

        <div class="system-status">
            <span class="status-dot"></span>
            System Online
        </div>
    </header>

    <main>
        <div class="hero-section">
            <div class="hero-badge">
                <i class="fa-solid fa-sparkles"></i> Next-Gen Academic Portal
            </div>
            <h1 class="hero-title">Unified University <span>Management System</span></h1>
            <p class="hero-desc">Connecting teachers and students seamlessly. Register as an advisor, enroll with your mentor, and manage your academic lifecycle securely.</p>
        </div>

        <div class="cards-grid">
            <!-- Teacher Card -->
            <div class="card card-teacher">
                <div>
                    <div class="card-icon-wrapper icon-teacher">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                    <h2>Teacher Sign Up</h2>
                    <p>Faculty members register first to receive a unique Teacher ID for student advisement and course management.</p>
                </div>
                <a href="teacher_register.php" class="btn-action btn-teacher">
                    Register as Teacher <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <!-- Student Card -->
            <div class="card card-student">
                <div>
                    <div class="card-icon-wrapper icon-student">
                        <i class="fa-solid fa-user-graduate"></i>
                    </div>
                    <h2>Student Sign Up</h2>
                    <p>Students enroll by selecting their assigned advisor from registered teachers and creating a verified profile.</p>
                </div>
                <a href="student_register.php" class="btn-action btn-student">
                    Register as Student <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <!-- Login Card -->
            <div class="card card-login">
                <div>
                    <div class="card-icon-wrapper icon-login">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h2>Login Portal</h2>
                    <p>Already registered? Access your personalized dashboard for real-time student and faculty oversight.</p>
                </div>
                <a href="login.php" class="btn-action btn-login">
                    Access Dashboard <i class="fa-solid fa-right-to-bracket"></i>
                </a>
            </div>
        </div>
    </main>

    <footer>
        &copy; <?php echo date("Y"); ?> SMUCT IEMS. Department of CSE & CSIT, Shanto-Mariam University of Creative Technology.
    </footer>

</body>
</html>
