
<?php
session_start();
include 'Includes/db.php';

$message = "";

if (isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Secure database query
    $sql = "SELECT UserID, Name, Email, Password
            FROM Users
            WHERE Email = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {

            if (password_verify($password, $user['Password'])) {

                // Regenerate session ID after successful login
                session_regenerate_id(true);

                $_SESSION['UserID'] = $user['UserID'];
                $_SESSION['Name'] = $user['Name'];
                $_SESSION['Email'] = $user['Email'];

                header("Location: index.php");
                exit();

            } else {
                $message = "Invalid Email or Password";
            }

        } else {
            $message = "Invalid Email or Password";
        }

        mysqli_stmt_close($stmt);

    } else {
        $message = "Something went wrong. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - QuickKart</title>

    <link rel="stylesheet" href="CSS/auth.css">
</head>

<body>

    <div class="auth-container">

        <div class="auth-logo">
            <h1>QuickKart</h1>
            <p>Fresh groceries, delivered fast!</p>
        </div>

        <h2>Welcome Back!</h2>

        <p class="auth-description">
            Login to your account
        </p>

        <?php if ($message !== "") { ?>
            <div class="auth-message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="" class="auth-form">

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <button
                type="submit"
                name="login"
                class="auth-btn"
            >
                Login to QuickKart
            </button>

        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

        <p class="auth-footer">
            © <?php echo date('Y'); ?> QuickKart
        </p>

    </div>

</body>
</html>