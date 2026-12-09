
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

$userID = (int) $_SESSION['UserID'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT UserID, Name, Email, Phone, created_at
     FROM Users
     WHERE UserID = ?"
);

if (!$stmt) {
    die("Unable to load account. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

include 'Includes/header.php';
?>

<link rel="stylesheet" href="CSS/account.css">

<main class="account-page">
    <div class="account-heading">
        <p class="account-eyebrow">YOUR QUICKKART ACCOUNT</p>
        <h1>My Account</h1>
        <p>Manage your profile, delivery addresses and orders.</p>
    </div>

    <section class="account-welcome">
        <div class="account-avatar">👤</div>
        <div>
            <p>Welcome back,</p>
            <h2>
                <?= htmlspecialchars($user['Name'], ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <span>
                <?= htmlspecialchars($user['Email'], ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
    </section>

    <div class="account-grid">

        <section class="account-card">
            <div class="account-card-heading">
                <span>👤</span>
                <h2>Personal Information</h2>
            </div>

            <div class="account-detail">
                <span>Full Name</span>
                <strong>
                    <?= htmlspecialchars($user['Name'], ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="account-detail">
                <span>Email Address</span>
                <strong>
                    <?= htmlspecialchars($user['Email'], ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="account-detail">
                <span>Mobile Number</span>
                <strong>
                    <?php if (!empty($user['Phone'])): ?>
                        <?= htmlspecialchars($user['Phone'], ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        Not added yet
                    <?php endif; ?>
                </strong>
            </div>

            <p class="account-note">
                Profile editing will be enabled in the next step.
            </p>

            
        <?php if (isset($_SESSION['account_message'])): ?>
            <p class="account-alert <?= ($_SESSION['account_message_type'] ?? '') === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($_SESSION['account_message'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php
            unset($_SESSION['account_message'], $_SESSION['account_message_type']);
            ?>
        <?php endif; ?>

        <button type="button"
                class="account-button"
                id="editProfileButton">
            Edit Profile
        </button>

        <form action="UpdateProfile.php"
            method="POST"
            id="editProfileForm"
            class="account-edit-form"
            hidden>

            <label for="profileName">Full Name</label>
            <input type="text"
                id="profileName"
                name="Name"
                maxlength="100"
                value="<?= htmlspecialchars($user['Name'], ENT_QUOTES, 'UTF-8') ?>"
                required>

            <label for="profilePhone">Mobile Number</label>
            <input type="tel"
                id="profilePhone"
                name="Phone"
                inputmode="numeric"
                pattern="[0-9]{10}"
                maxlength="10"
                value="<?= htmlspecialchars($user['Phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Enter 10-digit mobile number">

            <p class="account-form-note">
                Mobile number ખાલી રાખી શકાય છે. દાખલ કરો તો 10 અંકનો હોવો જોઈએ.
            </p>

            <div class="account-form-actions">
                <button type="submit" class="account-button">
                    Save Changes
                </button>

                <button type="button"
                        class="account-cancel-button"
                        id="cancelProfileButton">
                    Cancel
                </button>
            </div>
        </form>

        <script>
        (function () {
            const editButton = document.getElementById('editProfileButton');
            const form = document.getElementById('editProfileForm');
            const cancelButton = document.getElementById('cancelProfileButton');

            editButton.addEventListener('click', function () {
                form.hidden = false;
                editButton.hidden = true;
                document.getElementById('profileName').focus();
            });

            cancelButton.addEventListener('click', function () {
                form.hidden = true;
                editButton.hidden = false;
            });
        })();
        </script>

        </section>

        
        <section class="account-card">
            <div class="account-card-heading">
                <span>📍</span>
                <h2>Delivery Addresses</h2>
            </div>

            <p>
                Save your home or work address for easier grocery delivery.
            </p>

            <a href="ManageAddresses.php" class="account-edit-button">
                + Add New Address
            </a>
        </section>


        <section class="account-card account-orders">
            <div class="account-card-heading">
                <span>📦</span>
                <h2>My Orders</h2>
            </div>

            <p>
                Your previous orders and delivery status will appear here.
            </p>

            <p class="account-note">
                Order history will appear after orders are saved in the database.
            </p>

            <a href="MyOrders.php" class="account-button">
                View My Orders
            </a>
        </section>

        <section class="account-card account-logout">
            <div>
                <h2>Sign Out</h2>
                <p>Log out of your QuickKart account on this device.</p>
            </div>

            <a href="logout.php" class="account-logout-button">
                Logout
            </a>
        </section>

    </div>
</main>

<?php include 'Includes/footer.php'; ?>
