<?php
require_once 'config/privacy.php';
require_once 'config/audit.php';
require_once 'config/auth_store.php';
privacyStartSession();

require_once 'config/database.php';

function safeGetConnection() {
    $conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        return null;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function tableExists($connection, $tableName) {
    $tableName = $connection->real_escape_string($tableName);
    $result = $connection->query("SHOW TABLES LIKE '" . $tableName . "'");
    return $result && $result->num_rows > 0;
}

function logSystemAction($connection, $action, $tableName, $details, $ipAddress) {
    if (!$connection || !tableExists($connection, 'system_logs')) {
        return;
    }
    $stmt = $connection->prepare(
        "INSERT INTO system_logs (user_id, action, table_name, record_id, details, ip_address) VALUES (NULL, ?, ?, NULL, ?, ?)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('ssss', $action, $tableName, $details, $ipAddress);
    $stmt->execute();
    $stmt->close();
}

if (!isset($_SESSION['users'])) {
    $_SESSION['users'] = loadAuthUsers();
}

$errors = [];
$infoMessage = '';

if (isset($_GET['signup']) && $_GET['signup'] === 'success') {
    $infoMessage = 'Your account was created. You can sign in now.';
}

if (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    $infoMessage = 'Your password was updated. You can sign in now.';
}

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if (($_SESSION['role'] ?? 'patient') === 'patient') {
        header('Location: patients/create.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Please provide both username and password.';
    } elseif (!verifyStoredPassword($username, $password)) {
        $errors[] = 'Invalid username or password.';
    } else {
        $user = getStoredUser($username);
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = normalizeUserRole($user['role'] ?? 'patient');
        $_SESSION['last_activity'] = time();
        session_regenerate_id(true);

        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        logActivity($username, 'login', 'users', null, "User '{$username}' logged in successfully", $ip_address);
        $connection = safeGetConnection();
        if ($connection) {
            logSystemAction($connection, 'login', 'users', "User '{$username}' logged in successfully", $ip_address);
            $connection->close();
        }

        if (($_SESSION['role'] ?? 'patient') === 'patient') {
            header('Location: patients/create.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CHIASM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            position: relative;
            overflow: hidden;
            background: #f3f4f8;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url('./assets/login-bg.jpg');
            background-position: center;
            background-size: cover;
            background-repeat: no-repeat;
            filter: blur(5px) brightness(0.8);
            transform: scale(1.02);
            z-index: -2;
        }
        body::after {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(255, 255, 255, 0.25);
            z-index: -1;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 16px;
            position: relative;
            z-index: 1;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.08);
        }
        .login-card h2 {
            margin: 0 0 20px;
            font-size: 1.6rem;
            letter-spacing: 0.2px;
        }
        .form-control {
            border-radius: 12px;
            border: 1px solid #d7dbe6;
            background: #f9fbff;
            padding: 12px 14px;
        }
        .form-control:focus {
            border-color: #a3b7ff;
            box-shadow: none;
        }
        .btn-primary {
            border-radius: 12px;
            padding: 12px 14px;
            font-weight: 600;
        }
        .small-link {
            color: #5c6ac4;
            font-size: 0.92rem;
            text-decoration: none;
        }
        .small-link:hover {
            text-decoration: underline;
        }
        .bottom-links {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 16px 0 8px;
        }
        .note {
            color: #6b7280;
            font-size: 0.92rem;
            text-align: center;
        }
        .alert {
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <h2>CHIASM Login</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($infoMessage)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($infoMessage); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Enter username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter password">
                </div>
                <div class="bottom-links">
                    <a href="signup.php" class="small-link">Create account</a>
                    <a href="forgot_password.php" class="small-link">Forgot password?</a>
                </div>
                <button type="submit" id="loginSubmitButton" class="btn btn-primary w-100">Login</button>
            </form>

        </div>
    </div>
    <script>
        const loginForm = document.querySelector('form[action="login.php"][method="POST"]');
        const loginButton = document.getElementById('loginSubmitButton');

        if (loginForm && loginButton) {
            loginForm.addEventListener('submit', () => {
                loginButton.textContent = 'Signing in...';
                loginButton.disabled = true;
            });
        }
    </script>
</body>
</html>
