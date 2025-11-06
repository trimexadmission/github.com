<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include __DIR__ . "/db.php";

// ✅ Use manual PHPMailer (no Composer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/src/Exception.php';
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "Username and password are required!";
        header("Location: index.php");
        exit();
    }

    $query = "SELECT id, username, password, role_id, email FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $db_username, $hashed_password, $role_id, $email);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            // Save temporary login session before 2FA
            $_SESSION['temp_user_id'] = $id;
            $_SESSION['temp_username'] = $db_username;
            $_SESSION['temp_role_id'] = $role_id;
            $_SESSION['temp_email'] = $email;

            // Generate OTP
            $otp = rand(100000, 999999);
            $_SESSION['otp_code'] = $otp;
            $_SESSION['otp_expiry'] = time() + 300; // valid for 5 minutes
            $_SESSION['otp_sent_time'] = time();

            // ✅ Send OTP via manual PHPMailer
            // Load email config securely
$mailConfig = include __DIR__ . '/config_mail.php';

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $mailConfig['email'];
    $mail->Password   = $mailConfig['app_password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom($mailConfig['email'], 'Trimex Colleges');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'Your 2FA Verification Code';
    $mail->Body    = "
        <h3>Your Trimex 2FA Code is: <b>$otp</b></h3>
        <p>This code will expire in 5 minutes.</p>
        <p>If it expires, a new code will be automatically sent.</p>
    ";
    $mail->AltBody = "Your 2FA Code is: $otp";

    $mail->send();
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to send verification email: " . $mail->ErrorInfo;
    header("Location: index.php");
    exit();
}


            // ✅ Redirect to verify_2fa.php (required step)
            header("Location: verify_2fa.php");
            exit();
        } else {
            $_SESSION['error'] = "Invalid username or password!";
        }
    } else {
        $_SESSION['error'] = "User not found!";
    }

    $stmt->close();
    $conn->close();
    header("Location: index.php");
    exit();
}
?>
<!-- Keep your same HTML layout -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trimex Colleges</title>
    <link href="https://trimexcolleges.edu.ph/public/assets/icon/favicon.ico" rel="shortcut icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f5f5f5; }
        .login-container { display: flex; width: 800px; box-shadow: 0 0 15px rgba(0,0,0,0.2); border-radius: 10px; overflow: hidden; }
        .login-form { padding: 40px; width: 100%; background-color: #fff; }
        .logo {text-align: center;}
        .forgot {text-align: right;}
        img { max-width: 50%; height: auto; }
        button { background-color: #e63946; color: #fff; border: none; padding: 10px; width: 100%; margin-top: 20px; cursor: pointer; }
        button:hover { background-color: #d62828; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; }
        .error { color: red; text-align: center; }
        .success { color: green; text-align: center; }
    </style>
</head>
<body>
<div class="login-container">
    <div class="login-form">
        <div class="logo">
            <img src="img/trimex_logo.png" alt="Trimex Colleges">
            <h3>Welcome Back</h3>
        </div>
        <?php 
        if (isset($_SESSION['error'])) {
            echo "<p class='error'>" . $_SESSION['error'] . "</p>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo "<p class='success'>" . $_SESSION['success'] . "</p>";
            unset($_SESSION['success']);
        }
        ?>
        <form method="POST">
            <label>Username:</label>
            <input type="text" name="username" placeholder="Username" required>
            <label>Password:</label>
            <input type="password" name="password" placeholder="Enter Password" required>
            <div class="forgot">
                <p><a href="forgot_password.php" style="color: #e63946; text-decoration: none;">Forgot Password</a></p>
            </div>
            <button type="submit">Sign In</button>
        </form>
    </div>
</div>
</body>
</html>
