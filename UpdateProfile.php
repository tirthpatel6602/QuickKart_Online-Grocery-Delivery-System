
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: MyAccount.php");
    exit();
}

$userID = (int) $_SESSION['UserID'];
$name = trim($_POST['Name'] ?? '');
$phone = trim($_POST['Phone'] ?? '');

if ($name === '' || mb_strlen($name) > 100) {
    $_SESSION['account_message'] = 'Please enter a valid name.';
    $_SESSION['account_message_type'] = 'error';
    header("Location: MyAccount.php");
    exit();
}

if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
    $_SESSION['account_message'] = 'Enter a valid 10-digit mobile number.';
    $_SESSION['account_message_type'] = 'error';
    header("Location: MyAccount.php");
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "UPDATE Users SET Name = ?, Phone = ? WHERE UserID = ?"
);

if (!$stmt) {
    $_SESSION['account_message'] = 'Unable to prepare profile update.';
    $_SESSION['account_message_type'] = 'error';
    header("Location: MyAccount.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssi", $name, $phone, $userID);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($success) {
    $_SESSION['Name'] = $name;

    $_SESSION['account_message'] = 'Profile updated successfully!';
    $_SESSION['account_message_type'] = 'success';
} else {
    $_SESSION['account_message'] = 'Profile update failed. Please try again.';
    $_SESSION['account_message_type'] = 'error';
}

header("Location: MyAccount.php");
exit();
