<?php
session_start();
require_once 'config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // NOTE: Dalam produksi, gunakan password_verify()
        // Ini hanya untuk demo karena password disimpan tanpa hash
        if ($password === $user['password']) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Soil Monitoring System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --dark-blue: #2c3e50;
            --light-blue: #3498db;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
        }

        .login-container {
            position: relative;
            z-index: 1;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        .login-header {
            background: var(--primary-gradient);
            padding: 40px 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 20px 20px;
            opacity: 0.5;
            animation: moveBackground 20s linear infinite;
        }

        @keyframes moveBackground {
            0% { transform: translate(0, 0); }
            100% { transform: translate(20px, 20px); }
        }

        .logo-container {
            margin-bottom: 20px;
        }

        .logo-icon {
            font-size: 4rem;
            margin-bottom: 15px;
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            width: 100px;
            height: 100px;
            line-height: 100px;
            border-radius: 50%;
            backdrop-filter: blur(10px);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .login-header h1 {
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .login-header p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            border: 2px solid #e1e5eb;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--light-blue);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-control:focus + .input-icon {
            color: var(--light-blue);
        }

        .input-icon {
            position: absolute;
            right: 15px;
            top: 40px;
            color: #95a5a6;
            transition: color 0.3s ease;
        }

        .login-btn {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .login-btn:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }
            100% {
                transform: scale(100, 100);
                opacity: 0;
            }
        }

        .demo-accounts {
            background: linear-gradient(135deg, #fdfcfb 0%, #e2d1c3 100%);
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
            border-left: 4px solid var(--light-blue);
        }

        .demo-accounts h6 {
            color: var(--dark-blue);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .account-card {
            background: white;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #e1e5eb;
            transition: transform 0.2s ease;
        }

        .account-card:hover {
            transform: translateX(5px);
            border-color: var(--light-blue);
        }

        .account-card .role {
            font-size: 0.8rem;
            color: var(--light-blue);
            font-weight: 600;
        }

        .account-card .credentials {
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            color: #2c3e50;
        }

        .error-alert {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            color: white;
            border: none;
            border-radius: 10px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e1e5eb;
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .floating-elements {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            z-index: 0;
        }

        .floating-element {
            position: absolute;
            background: var(--primary-gradient);
            border-radius: 50%;
            opacity: 0.1;
            animation: floatAround 20s infinite linear;
        }

        @keyframes floatAround {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(100px, 100px) rotate(360deg); }
        }

        .feature-list {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .feature-item {
            text-align: center;
            flex: 1;
            min-width: 100px;
        }

        .feature-icon {
            font-size: 2rem;
            color: var(--light-blue);
            margin-bottom: 10px;
            display: inline-block;
        }

        .feature-text {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        @media (max-width: 768px) {
            .login-card {
                margin: 20px;
            }
            
            .login-header {
                padding: 30px 20px;
            }
            
            .login-body {
                padding: 30px 20px;
            }
            
            .logo-icon {
                width: 80px;
                height: 80px;
                line-height: 80px;
                font-size: 3rem;
            }
        }

        .version-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            backdrop-filter: blur(10px);
        }

        .language-selector {
            position: absolute;
            top: 15px;
            left: 15px;
        }

        .language-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .language-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .forgot-password {
            color: var(--light-blue);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .forgot-password:hover {
            color: #2980b9;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Floating Background Elements -->
    <div class="floating-elements">
        <div class="floating-element" style="width: 300px; height: 300px; top: -150px; left: -150px;"></div>
        <div class="floating-element" style="width: 200px; height: 200px; bottom: -100px; right: -100px;"></div>
        <div class="floating-element" style="width: 150px; height: 150px; top: 50%; right: 10%;"></div>
        <div class="floating-element" style="width: 100px; height: 100px; bottom: 20%; left: 10%;"></div>
    </div>

    <div class="container login-container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="login-card">
                    <div class="row g-0">
                        <!-- Left Column - Image/Info -->
                        <div class="col-md-6 d-none d-md-block" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <div class="h-100 d-flex flex-column justify-content-center text-white p-5">
                                <div class="logo-container text-center">
                                    <i class="bi bi-droplet-fill logo-icon"></i>
                                    <h2 class="mb-3">Soil Monitoring System</h2>
                                    <p class="mb-0">Intelligent Soil Analysis Platform</p>
                                </div>
                                
                                <div class="mt-5">
                                    <h5 class="mb-4"><i class="bi bi-check-circle-fill me-2"></i>Key Features</h5>
                                    <ul class="list-unstyled">
                                        <li class="mb-3">
                                            <i class="bi bi-graph-up me-2"></i>
                                            <strong>Real-time Monitoring</strong>
                                            <p class="small mb-0 opacity-75">Track soil parameters 24/7</p>
                                        </li>
                                        <li class="mb-3">
                                            <i class="bi bi-cpu me-2"></i>
                                            <strong>Smart Sensors</strong>
                                            <p class="small mb-0 opacity-75">IoT enabled devices</p>
                                        </li>
                                        <li class="mb-3">
                                            <i class="bi bi-bell me-2"></i>
                                            <strong>Instant Alerts</strong>
                                            <p class="small mb-0 opacity-75">Get notified of anomalies</p>
                                        </li>
                                        <li>
                                            <i class="bi bi-file-earmark-text me-2"></i>
                                            <strong>Detailed Reports</strong>
                                            <p class="small mb-0 opacity-75">Export analytics in PDF/Excel</p>
                                        </li>
                                    </ul>
                                </div>

                                <div class="feature-list mt-5">
                                    <div class="feature-item">
                                        <i class="bi bi-thermometer-half feature-icon"></i>
                                        <div class="feature-text">Temperature</div>
                                    </div>
                                    <div class="feature-item">
                                        <i class="bi bi-droplet feature-icon"></i>
                                        <div class="feature-text">Moisture</div>
                                    </div>
                                    <div class="feature-item">
                                        <i class="bi bi-speedometer2 feature-icon"></i>
                                        <div class="feature-text">pH Level</div>
                                    </div>
                                    <div class="feature-item">
                                        <i class="bi bi-lightning-charge feature-icon"></i>
                                        <div class="feature-text">Conductivity</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column - Login Form -->
                        <div class="col-md-6">
                            <div class="login-body">
                                <!-- Language Selector -->
                                <div class="language-selector">
                                    <button class="language-btn">
                                        <i class="bi bi-translate me-1"></i> ID
                                    </button>
                                </div>

                                <!-- Version Badge -->
                                <div class="version-badge">v2.1.0</div>

                                <!-- Login Form -->
                                <div class="text-center mb-4">
                                    <div class="d-inline-block p-3 rounded-circle bg-light mb-3">
                                        <i class="bi bi-person-circle" style="font-size: 2.5rem; color: var(--light-blue);"></i>
                                    </div>
                                    <h3 class="mb-2" style="color: var(--dark-blue);">Welcome Back</h3>
                                    <p class="text-muted">Sign in to access your dashboard</p>
                                </div>

                                <?php if($error): ?>
                                    <div class="alert error-alert mb-4">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" action="">
                                    <div class="form-group">
                                        <label for="username" class="form-label">
                                            <i class="bi bi-person-fill"></i> Username
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               placeholder="Enter your username" required>
                                        <i class="bi bi-person input-icon"></i>
                                    </div>

                                    <div class="form-group">
                                        <label for="password" class="form-label">
                                            <i class="bi bi-lock-fill"></i> Password
                                        </label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Enter your password" required>
                                        <i class="bi bi-key input-icon"></i>
                                    </div>

                                    <div class="remember-forgot">
                                        <div class="remember-me">
                                            <input type="checkbox" id="remember" name="remember">
                                            <label for="remember" class="mb-0">Remember me</label>
                                        </div>
                                        <a href="#" class="forgot-password">Forgot Password?</a>
                                    </div>

                                    <button type="submit" class="login-btn">
                                        <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
                                    </button>
                                </form>

                                <!-- Demo Accounts -->
                                <div class="demo-accounts">
                                    <h6><i class="bi bi-info-circle me-2"></i>Demo Accounts</h6>
                                    <div class="account-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="role">Administrator</div>
                                                <div class="credentials">admin / admin</div>
                                            </div>
                                            <i class="bi bi-shield-fill-check" style="color: var(--light-blue);"></i>
                                        </div>
                                    </div>
                                    <div class="account-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="role">Operator</div>
                                                <div class="credentials">operator / operator</div>
                                            </div>
                                            <i class="bi bi-person-gear" style="color: var(--light-blue);"></i>
                                        </div>
                                    </div>
                                    <div class="account-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="role">Viewer</div>
                                                <div class="credentials">viewer / viewer123</div>
                                            </div>
                                            <i class="bi bi-eye-fill" style="color: var(--light-blue);"></i>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer -->
                                <div class="login-footer">
                                    <p class="mb-2">
                                        <i class="bi bi-shield-check me-1"></i>
                                        Your data is securely protected
                                    </p>
                                    <p class="small mb-0">
                                        &copy; <?php echo date('Y'); ?> Soil Monitoring System. All rights reserved.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add ripple effect to login button
        document.querySelector('.login-btn').addEventListener('click', function(e) {
            let x = e.clientX - e.target.getBoundingClientRect().left;
            let y = e.clientY - e.target.getBoundingClientRect().top;
            
            let ripples = document.createElement('span');
            ripples.style.left = x + 'px';
            ripples.style.top = y + 'px';
            this.appendChild(ripples);
            
            setTimeout(() => {
                ripples.remove();
            }, 1000);
        });

        // Toggle password visibility
        const passwordInput = document.getElementById('password');
        const passwordIcon = document.querySelector('.bi-key');
        
        passwordIcon.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.classList.remove('bi-key');
                this.classList.add('bi-key-fill');
            } else {
                passwordInput.type = 'password';
                this.classList.remove('bi-key-fill');
                this.classList.add('bi-key');
            }
        });

        // Add floating animation to cards
        document.querySelectorAll('.account-card').forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });

        // Auto focus on username field
        document.getElementById('username').focus();

        // Add shake animation to form on wrong credentials
        <?php if($error): ?>
            setTimeout(() => {
                document.querySelector('form').classList.add('animate__animated', 'animate__headShake');
                setTimeout(() => {
                    document.querySelector('form').classList.remove('animate__animated', 'animate__headShake');
                }, 1000);
            }, 500);
        <?php endif; ?>

        // Add some interactive effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });

        // Simulate loading on submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const btn = this.querySelector('.login-btn');
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="bi bi-arrow-clockwise animate-spin me-2"></i> Signing In...';
            btn.disabled = true;
            
            // Revert after 3 seconds if still on page
            setTimeout(() => {
                if (btn.disabled) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            }, 3000);
        });
    </script>
</body>
</html>