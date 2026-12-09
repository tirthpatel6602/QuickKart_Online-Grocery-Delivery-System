
<?php
include 'Includes/db.php';

$message = "";
$messageType = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } else {

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO Users (Name, Email, Password)
                VALUES (?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if (mysqli_stmt_execute($stmt)) {

                $message = "Registration Successful! You can now login.";
                $messageType = "success";

            } else {

                if (mysqli_stmt_errno($stmt) == 1062) {
                    $message = "This email is already registered.";
                } else {
                    $message = "Registration failed. Please try again.";
                }

                $messageType = "error";
            }

            mysqli_stmt_close($stmt);

        } else {

            $message = "Something went wrong. Please try again.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - QuickKart</title>

    <link rel="stylesheet" href="CSS/auth.css">
</head>

<body>

    <div class="auth-container">

        <div class="auth-logo">
            <h1>QuickKart</h1>
            <p>Fresh groceries, delivered fast!</p>
        </div>

        <h2>Create Account</h2>

        <p class="auth-description">
            Join QuickKart for quick grocery delivery
        </p>

        <?php if ($message !== "") { ?>
            <div class="auth-message <?php echo $messageType === 'success' ? 'auth-success' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="" class="auth-form">

            <label for="name">Full Name</label>

            <input
                type="text"
                id="name"
                name="name"
                placeholder="Enter your full name"
                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                autocomplete="name"
                required
            >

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
                placeholder="Create a password"
                autocomplete="new-password"
                required
            >

            <button
                type="submit"
                name="register"
                class="auth-btn"
            >
                Create Account
            </button>

        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

        <p class="auth-footer">
            © <?php echo date('Y'); ?> QuickKart
        </p>

    </div>

</body>
</html> 