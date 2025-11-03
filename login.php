<?php
session_start();
require_once 'config/config.php';
require_once 'config/database.php';

$conn = getDBConnection();

// Redirect if already logged in - based on role
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    switch($role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'hod':
            header('Location: hod/dashboard.php');
            break;
        case 'technician':
            header('Location: technician/dashboard.php');
            break;
        case 'lecturer':
            header('Location: lecturer/dashboard.php');
            break;
        default:
            header('Location: admin/dashboard.php');
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("SELECT user_id, username, password, full_name, email, role, department, status, profile_picture FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] != 'active') {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            } elseif (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['department'] = $user['department'];
                $_SESSION['profile_picture'] = $user['profile_picture'];
                $_SESSION['last_activity'] = time();
                
                // Log activity
                logActivity($conn, $user['user_id'], 'Login', 'User logged in successfully');
                
                $stmt->close();
                closeDBConnection($conn);
                
                // Redirect based on user role
                $redirect_page = 'dashboard.php'; // Default dashboard
                
                switch($user['role']) {
                    case 'admin':
                        $redirect_page = 'admin/dashboard.php';
                        break;
                    case 'hod':
                        $redirect_page = 'hod/dashboard.php';
                        break;
                    case 'technician':
                        $redirect_page = 'technician/dashboard.php';
                        break;
                    case 'lecturer':
                        $redirect_page = 'lecturer/dashboard.php';
                        break;
                }
                
                header('Location: ' . $redirect_page);
                exit();
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #6c757d;
            --success-color: #198754;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #0dcaf0;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            width: 100%;
            padding: 20px;
        }
        
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            max-width: 450px;
            margin: 0 auto;
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .logo-container {
            background: white;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 20px;
            overflow: hidden;
        }
        
        .logo-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        
        .login-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 5px 0 0;
            font-size: 0.9rem;
            opacity: 0.95;
        }
        
        .login-body {
            padding: 40px 35px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
            color: #667eea;
        }
        
        .form-control {
            border-left: none;
            padding: 12px;
            font-size: 0.95rem;
        }
        
        .form-control:focus {
            box-shadow: none;
            border-color: #ced4da;
        }
        
        .input-group:focus-within .input-group-text {
            border-color: #667eea;
            color: #667eea;
        }
        
        .input-group:focus-within .form-control {
            border-color: #667eea;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        .credentials-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.85rem;
        }
        
        .credentials-info h6 {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .credentials-table {
            font-size: 0.8rem;
        }
        
        .credentials-table td {
            padding: 3px 0;
        }
        
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .back-home-link {
            display: inline-flex;
            align-items: center;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            padding: 8px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
            background: rgba(102, 126, 234, 0.1);
        }
        
        .back-home-link:hover {
            background: rgba(102, 126, 234, 0.2);
            color: #5568d3;
            transform: translateX(-3px);
        }
        
        .back-home-link i {
            transition: transform 0.3s ease;
        }
        
        .back-home-link:hover i {
            transform: translateX(-3px);
        }
        
        .institution-info {
            font-size: 0.75rem;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-container">
                    <img src="<?php echo getSystemLogo($conn); ?>" alt="Busitema University Logo">
                </div>
                <h3><?php echo SITE_NAME; ?></h3>
                <p><?php echo SITE_TITLE; ?></p>
                <p class="institution-info">
                    <?php echo INSTITUTION; ?><br>
                    <?php echo FACULTY; ?><br>
                    <?php echo CAMPUS; ?>
                </p>
            </div>
            
            <div class="login-body">
                <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   id="username" 
                                   name="username" 
                                   placeholder="Enter your username" 
                                   required 
                                   autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Enter your password" 
                                   required>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" 
                               class="form-check-input" 
                               id="remember" 
                               name="remember">
                        <label class="form-check-label" for="remember">
                            Remember me
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login w-100">
                        <i class="fas fa-sign-in-alt"></i> Login to System
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="home.php" class="back-home-link">
                        <i class="fas fa-arrow-left me-2"></i>Back to Home
                    </a>
                </div>
                <div class="credentials-info">
                    <h6><i class="fas fa-info-circle"></i> Default Login Credentials</h6>
                    <table class="credentials-table">
                        <tr>
                            <td><strong>Admin:</strong></td>
                            <td>admin / admin123</td>
                        </tr>
                        <tr>
                            <td><strong>HOD:</strong></td>
                            <td>hod_biology / admin123</td>
                        </tr>
                        <tr>
                            <td><strong>Technician:</strong></td>
                            <td>tech_biology / admin123</td>
                        </tr>
                        <tr>
                            <td><strong>Lecturer:</strong></td>
                            <td>lecturer1 / admin123</td>
                        </tr>
                    </table>
                    <small class="text-muted d-block mt-2">
                        <i class="fas fa-shield-alt"></i> Please change your password after first login
                    </small>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <small class="text-white">
                © <?php echo date('Y'); ?> Busitema University @FSE - Nagongera Campus. All rights reserved.
            </small>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
