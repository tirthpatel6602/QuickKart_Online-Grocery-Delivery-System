
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

$userID = (int) $_SESSION['UserID'];
$addressID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$addressID || $addressID < 1) {
    header("Location: ManageAddresses.php");
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM UserAddresses WHERE AddressID = ? AND UserID = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $addressID, $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$address = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$address) {
    header("Location: ManageAddresses.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['RecipientName'] ?? '');
    $phone = trim($_POST['Phone'] ?? '');
    $line = trim($_POST['AddressLine'] ?? '');
    $landmark = trim($_POST['Landmark'] ?? '');
    $city = trim($_POST['City'] ?? '');
    $pincode = trim($_POST['Pincode'] ?? '');
    $type = $_POST['AddressType'] ?? 'Home';

    if (
        $name === '' ||
        !preg_match('/^[0-9]{10}$/', $phone) ||
        $line === '' ||
        $city === '' ||
        ($pincode !== '' && !preg_match('/^[0-9]{6}$/', $pincode)) ||
        !in_array($type, ['Home', 'Work', 'Other'], true)
    ) {
        $error = "Please enter valid details. Phone must be 10 digits.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE UserAddresses
             SET RecipientName=?, Phone=?, AddressLine=?, Landmark=?,
                 City=?, Pincode=?, AddressType=?
             WHERE AddressID=? AND UserID=?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssii",
                $name,
                $phone,
                $line,
                $landmark,
                $city,
                $pincode,
                $type,
                $addressID,
                $userID
            );

            $updated = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($updated) {
                header("Location: ManageAddresses.php?updated=1");
                exit();
            }

            $error = "Address update failed. Please try again.";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }

    $address['RecipientName'] = $name;
    $address['Phone'] = $phone;
    $address['AddressLine'] = $line;
    $address['Landmark'] = $landmark;
    $address['City'] = $city;
    $address['Pincode'] = $pincode;
    $address['AddressType'] = $type;
}

function editEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

include 'Includes/header.php';
?>

<link rel="stylesheet" href="CSS/account.css">

<main class="account-page">
    <section class="account-card">
        <div class="account-card-heading">
            <span>✏️</span>
            <h2>Edit Delivery Address</h2>
        </div>

        <?php if ($error !== ''): ?>
            <p class="account-alert error">
                <?php echo editEscape($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST"
              action="EditAddress.php?id=<?php echo $addressID; ?>"
              class="account-edit-form">

            <label for="RecipientName">Recipient Name *</label>
            <input id="RecipientName" name="RecipientName" maxlength="100"
                   value="<?php echo editEscape($address['RecipientName']); ?>" required>

            <label for="Phone">Mobile Number *</label>
            <input id="Phone" name="Phone" type="tel" inputmode="numeric"
                   pattern="[0-9]{10}" maxlength="10" minlength="10"
                   value="<?php echo editEscape($address['Phone']); ?>" required>

            <label for="AddressLine">Full Address *</label>
            <textarea id="AddressLine" name="AddressLine" maxlength="255"
                      rows="3" required><?php echo editEscape($address['AddressLine']); ?></textarea>

            <label for="Landmark">Landmark</label>
            <input id="Landmark" name="Landmark" maxlength="150"
                   value="<?php echo editEscape($address['Landmark']); ?>">

            <label for="City">City *</label>
            <input id="City" name="City" maxlength="100"
                   value="<?php echo editEscape($address['City']); ?>" required>

            <label for="Pincode">PIN Code</label>
            <input id="Pincode" name="Pincode" inputmode="numeric"
                   pattern="[0-9]{6}" maxlength="6" minlength="6"
                   value="<?php echo editEscape($address['Pincode']); ?>">

            <label for="AddressType">Address Type *</label>
            <select id="AddressType" name="AddressType" required>
                <option value="Home" <?php echo $address['AddressType'] === 'Home' ? 'selected' : ''; ?>>Home</option>
                <option value="Work" <?php echo $address['AddressType'] === 'Work' ? 'selected' : ''; ?>>Work</option>
                <option value="Other" <?php echo $address['AddressType'] === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>

            <div class="account-form-actions">
                <button type="submit" class="account-edit-button">
                    Save Changes
                </button>

                <a href="ManageAddresses.php" class="account-cancel-button">
                    Cancel
                </a>
            </div>
        </form>
    </section>
</main>

<?php include 'Includes/footer.php'; ?>
