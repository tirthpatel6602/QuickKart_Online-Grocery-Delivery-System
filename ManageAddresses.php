
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

$userID = (int) $_SESSION['UserID'];
$message = "";
$messageType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientName = trim($_POST['RecipientName'] ?? '');
    $phone = trim($_POST['Phone'] ?? '');
    $addressLine = trim($_POST['AddressLine'] ?? '');
    $landmark = trim($_POST['Landmark'] ?? '');
    $city = trim($_POST['City'] ?? '');
    $pincode = trim($_POST['Pincode'] ?? '');
    $addressType = $_POST['AddressType'] ?? 'Home';

    $allowedTypes = ['Home', 'Work', 'Other'];

    if (
        $recipientName === '' ||
        !preg_match('/^[0-9]{10}$/', $phone) ||
        $addressLine === '' ||
        $city === '' ||
        ($pincode !== '' && !preg_match('/^[0-9]{6}$/', $pincode)) ||
        !in_array($addressType, $allowedTypes, true)
    ) {
        $message = "Please enter valid address details. Phone must be 10 digits.";
        $messageType = "error";
    } else {
        $sql = "INSERT INTO UserAddresses
                (UserID, RecipientName, Phone, AddressLine, Landmark,
                 City, Pincode, AddressType, IsDefault)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "isssssss",
                $userID,
                $recipientName,
                $phone,
                $addressLine,
                $landmark,
                $city,
                $pincode,
                $addressType
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: ManageAddresses.php?saved=1");
                exit();
            } else {
                $message = "Address could not be saved. Please try again.";
                $messageType = "error";
                mysqli_stmt_close($stmt);
            }
        } else {
            $message = "Something went wrong. Please try again.";
            $messageType = "error";
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $message = "Address saved successfully!";
    $messageType = "success";
}

$sql = "SELECT AddressID, RecipientName, Phone, AddressLine, Landmark,
               City, Pincode, AddressType, IsDefault
        FROM UserAddresses
        WHERE UserID = ?
        ORDER BY IsDefault DESC, AddressID DESC";

$stmt = mysqli_prepare($conn, $sql);
$addresses = [];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $addresses[] = $row;
    }

    mysqli_stmt_close($stmt);
}

function addressEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

include 'Includes/header.php';
?>

<link rel="stylesheet" href="CSS/account.css">

<main class="account-page">
    <div class="account-page-header">
        <h1>My Delivery Addresses</h1>
        <p>Manage the addresses where you receive your QuickKart orders.</p>
    </div>

    <?php if ($message !== ''): ?>
        <p class="account-alert <?php echo addressEscape($messageType); ?>">
            <?php echo addressEscape($message); ?>
        </p>
    <?php endif; ?>

    <section class="account-card">
        <div class="account-card-heading">
            <span>➕</span>
            <h2>Add New Address</h2>
        </div>

        <form method="POST" action="ManageAddresses.php" class="account-edit-form">
            <label for="RecipientName">Recipient Name *</label>
            <input type="text" id="RecipientName" name="RecipientName"
                   maxlength="100" required>

            <label for="Phone">Mobile Number *</label>
            <input type="tel" id="Phone" name="Phone"
                   inputmode="numeric" pattern="[0-9]{10}"
                   maxlength="10" minlength="10" required>

            <label for="AddressLine">Full Address *</label>
            <textarea id="AddressLine" name="AddressLine"
                      maxlength="255" rows="3" required></textarea>

            <label for="Landmark">Landmark (optional)</label>
            <input type="text" id="Landmark" name="Landmark"
                   maxlength="150">

            <label for="City">City *</label>
            <input type="text" id="City" name="City"
                   maxlength="100" value="Ahmedabad" required>

            <label for="Pincode">PIN Code (optional)</label>
            <input type="text" id="Pincode" name="Pincode"
                   inputmode="numeric" pattern="[0-9]{6}"
                   maxlength="6" minlength="6">

            <label for="AddressType">Address Type *</label>
            <select id="AddressType" name="AddressType" required>
                <option value="Home">Home</option>
                <option value="Work">Work</option>
                <option value="Other">Other</option>
            </select>

            <div class="account-form-actions">
                <button type="submit" class="account-edit-button">
                    Save Address
                </button>

                <a href="MyAccount.php" class="account-cancel-button">
                    Back to My Account
                </a>
            </div>
        </form>
    </section>

    <section class="account-card">
        <div class="account-card-heading">
            <span>📍</span>
            <h2>Saved Addresses</h2>
        </div>

        <?php if (empty($addresses)): ?>
            <p>You haven't saved any delivery addresses yet.</p>
        <?php else: ?>
            <?php foreach ($addresses as $address): ?>
                <div class="saved-address">
                    <h3>
                        <?php echo addressEscape($address['AddressType']); ?>
                        <?php if ((int)$address['IsDefault'] === 1): ?>
                            <span> • Default</span>
                        <?php endif; ?>
                    </h3>

                    <p><strong><?php echo addressEscape($address['RecipientName']); ?></strong></p>
                    <p><?php echo addressEscape($address['Phone']); ?></p>
                    <p><?php echo addressEscape($address['AddressLine']); ?></p>

                    <?php if (!empty($address['Landmark'])): ?>
                        <p>Landmark: <?php echo addressEscape($address['Landmark']); ?></p>
                    <?php endif; ?>

                    <p>
                        <?php echo addressEscape($address['City']); ?>
                        <?php if (!empty($address['Pincode'])): ?>
                            - <?php echo addressEscape($address['Pincode']); ?>
                        <?php endif; ?>
                    </p>

                    
                    <div class="account-form-actions">
                        
                        <?php if ((int)$address['IsDefault'] !== 1): ?>
                            <form method="POST" action="SetDefaultAddress.php">
                                <input
                                    type="hidden"
                                    name="AddressID"
                                    value="<?php echo (int)$address['AddressID']; ?>"
                                >

                                <button type="submit" class="account-edit-button">
                                    ⭐ Set as Default
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="account-note">⭐ Default Address</span>
                        <?php endif; ?>

                        <a
                            href="EditAddress.php?id=<?php echo (int)$address['AddressID']; ?>"
                            class="account-edit-button"
                        >
                            ✏️ Edit
                        </a>

                        <form
                            method="POST"
                            action="DeleteAddress.php"
                            onsubmit="return confirm('Are you sure you want to delete this address?');"
                        >
                            <input
                                type="hidden"
                                name="AddressID"
                                value="<?php echo (int)$address['AddressID']; ?>"
                            >

                            <button type="submit" class="account-cancel-button">
                                🗑️ Delete
                            </button>
                        </form>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

<?php include 'Includes/footer.php'; ?>
