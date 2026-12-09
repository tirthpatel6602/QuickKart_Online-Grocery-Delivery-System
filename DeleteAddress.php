
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ManageAddresses.php");
    exit();
}

$userID = (int) $_SESSION['UserID'];
$addressID = filter_input(INPUT_POST, 'AddressID', FILTER_VALIDATE_INT);

if (!$addressID || $addressID < 1) {
    header("Location: ManageAddresses.php");
    exit();
}

// Delete only an address owned by the logged-in user.
$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM UserAddresses WHERE AddressID = ? AND UserID = ?"
);

if (!$stmt) {
    $_SESSION['address_message'] = "Unable to delete address. Please try again.";
    $_SESSION['address_message_type'] = "error";
    header("Location: ManageAddresses.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ii", $addressID, $userID);
$success = mysqli_stmt_execute($stmt);
$deleted = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($success && $deleted > 0) {
    $_SESSION['address_message'] = "Address deleted successfully.";
    $_SESSION['address_message_type'] = "success";
} elseif ($success) {
    $_SESSION['address_message'] = "Address not found or already deleted.";
    $_SESSION['address_message_type'] = "error";
} else {
    $_SESSION['address_message'] = "Unable to delete address. Please try again.";
    $_SESSION['address_message_type'] = "error";
}

header("Location: ManageAddresses.php");
exit();
?>
