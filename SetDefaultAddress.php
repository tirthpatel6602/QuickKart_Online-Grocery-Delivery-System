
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

mysqli_begin_transaction($conn);

try {
    // Confirm that this address belongs to the logged-in user.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT AddressID FROM UserAddresses
         WHERE AddressID = ? AND UserID = ? FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception("Unable to check address.");
    }

    mysqli_stmt_bind_param($stmt, "ii", $addressID, $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $address = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$address) {
        throw new Exception("Address not found.");
    }

    // Clear the current default for this user.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE UserAddresses SET IsDefault = 0 WHERE UserID = ?"
    );

    if (!$stmt) {
        throw new Exception("Unable to update default address.");
    }

    mysqli_stmt_bind_param($stmt, "i", $userID);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Unable to update default address.");
    }
    mysqli_stmt_close($stmt);

    // Set the selected address as default.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE UserAddresses
         SET IsDefault = 1
         WHERE AddressID = ? AND UserID = ?"
    );

    if (!$stmt) {
        throw new Exception("Unable to set default address.");
    }

    mysqli_stmt_bind_param($stmt, "ii", $addressID, $userID);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Unable to set default address.");
    }
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    $_SESSION['address_message'] = "Default address updated successfully.";
    $_SESSION['address_message_type'] = "success";

} catch (Throwable $e) {
    mysqli_rollback($conn);

    $_SESSION['address_message'] = "Could not update default address. Please try again.";
    $_SESSION['address_message_type'] = "error";
}

header("Location: ManageAddresses.php");
exit();
?>
