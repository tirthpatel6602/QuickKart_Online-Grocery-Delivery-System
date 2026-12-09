<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Customer Login Check
if (empty($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/Includes/db.php';

$userID = (int) $_SESSION['UserID'];
$cart = $_SESSION['cart'] ?? [];

// Empty Cart Check
if (empty($cart)) {
    header("Location: Products.php");
    exit();
}

// Helper: Secure Output
function checkoutEscape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Fetch Customer Details
$userStmt = mysqli_prepare(
    $conn,
    "SELECT Name, Phone
     FROM Users
     WHERE UserID = ?
     LIMIT 1"
);

if (!$userStmt) {
    exit('Unable to load customer details. Please check the Users table structure.');
}

mysqli_stmt_bind_param($userStmt, "i", $userID);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);

if (!$user) {
    header("Location: login.php");
    exit();
}

// Fetch Saved Addresses
$addresses = [];

$addressStmt = mysqli_prepare(
    $conn,
    "SELECT
        AddressID,
        RecipientName,
        Phone,
        AddressLine,
        Landmark,
        City,
        Pincode,
        AddressType,
        IsDefault
     FROM UserAddresses
     WHERE UserID = ?
     ORDER BY IsDefault DESC, AddressID DESC"
);

if (!$addressStmt) {
    exit('Unable to load saved addresses. Please check the UserAddresses table structure.');
}

mysqli_stmt_bind_param($addressStmt, "i", $userID);
mysqli_stmt_execute($addressStmt);

$addressResult = mysqli_stmt_get_result($addressStmt);

while ($row = mysqli_fetch_assoc($addressResult)) {
    $addresses[] = $row;
}

mysqli_stmt_close($addressStmt);

// Find Default Address
$defaultAddress = null;

foreach ($addresses as $savedAddress) {
    if ((int) $savedAddress['IsDefault'] === 1) {
        $defaultAddress = $savedAddress;
        break;
    }
}

if ($defaultAddress === null && !empty($addresses)) {
    $defaultAddress = $addresses[0];
}

// Convert Address Into Full Text
function addressFullText($address)
{
    $parts = [];

    if (!empty($address['AddressLine'])) {
        $parts[] = $address['AddressLine'];
    }

    if (!empty($address['Landmark'])) {
        $parts[] = $address['Landmark'];
    }

    if (!empty($address['City'])) {
        $parts[] = $address['City'];
    }

    if (!empty($address['Pincode'])) {
        $parts[] = $address['Pincode'];
    }

    return implode(', ', $parts);
}

// Calculate Cart Total
$total = 0;

foreach ($cart as $item) {
    $quantity = (int) ($item['quantity'] ?? 0);
    $price = (float) ($item['price'] ?? 0);

    if ($quantity > 0 && $price >= 0) {
        $total += $price * $quantity;
    }
}

$total = round($total, 2);

// Generate CSRF Token
if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

// Initial Customer Details
$initialName = $defaultAddress['RecipientName']
    ?? $user['Name']
    ?? '';

$initialPhone = $defaultAddress['Phone']
    ?? $user['Phone']
    ?? '';

$initialAddress = $defaultAddress
    ? addressFullText($defaultAddress)
    : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Checkout - QuickKart</title>

    <link rel="stylesheet"
          href="CSS/style.css">

    <link rel="stylesheet"
          href="CSS/checkout.css?v=4">

</head>

<body>

<div class="checkout-page">

    <!-- Checkout Header -->
    <div class="checkout-header">

        <a href="Products.php" class="back-to-shopping">
            ← Continue Shopping
        </a>

        <h1>Checkout</h1>

        <p>
            Just a few details and your groceries will be on their way.
        </p>

    </div>


    <div class="checkout-layout">

        <!-- Error Message -->
        <?php if (!empty($_SESSION['checkout_error'])): ?>

            <div class="checkout-alert error">

                <?= checkoutEscape($_SESSION['checkout_error']) ?>

            </div>

            <?php unset($_SESSION['checkout_error']); ?>

        <?php endif; ?>


        <!-- Delivery Details -->
        <section class="checkout-card">

            <div class="checkout-section-title">

                <div class="checkout-title-icon">
                    📍
                </div>

                <div>
                    <h2>Delivery Details</h2>

                    <p>
                        Where should we deliver your order?
                    </p>
                </div>

            </div>


            <form
                action="place_order.php"
                method="POST"
                class="checkout-form"
            >

                <!-- CSRF Token -->
                <input
                    type="hidden"
                    name="checkout_csrf"
                    value="<?= checkoutEscape($_SESSION['checkout_csrf']) ?>"
                >


                <!-- Saved Address -->
                <?php if (!empty($addresses)): ?>

                    <div class="form-group">

                        <label for="saved_address">
                            Choose a Saved Address
                        </label>

                        <select
                            id="saved_address"
                            name="saved_address"
                        >

                            <option value="0">
                                Enter a Different Address
                            </option>

                            <?php foreach ($addresses as $saved): ?>

                                <option
                                    value="<?= (int) $saved['AddressID'] ?>"
                                    data-name="<?= checkoutEscape($saved['RecipientName']) ?>"
                                    data-phone="<?= checkoutEscape($saved['Phone']) ?>"
                                    data-address="<?= checkoutEscape(addressFullText($saved)) ?>"
                                    <?= (
                                        $defaultAddress &&
                                        (int) $saved['AddressID'] ===
                                        (int) $defaultAddress['AddressID']
                                    ) ? 'selected' : '' ?>
                                >

                                    <?= checkoutEscape($saved['AddressType']) ?>

                                    <?= (int) $saved['IsDefault'] === 1
                                        ? ' (Default)'
                                        : '' ?>

                                    — <?= checkoutEscape($saved['AddressLine']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php endif; ?>


                <!-- Full Name -->
                <div class="form-group">

                    <label for="name">
                        Full Name <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        autocomplete="name"
                        placeholder="Enter your full name"
                        value="<?= checkoutEscape($initialName) ?>"
                        required
                    >

                </div>


                <!-- Phone -->
                <div class="form-group">

                    <label for="phone">
                        Mobile Number <span>*</span>
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        pattern="[0-9]{10}"
                        maxlength="10"
                        minlength="10"
                        inputmode="numeric"
                        autocomplete="tel"
                        placeholder="Enter 10-digit mobile number"
                        value="<?= checkoutEscape($initialPhone) ?>"
                        required
                    >

                </div>


                <!-- Address -->
                <div class="form-group">

                    <label for="address">
                        Complete Delivery Address <span>*</span>
                    </label>

                    <textarea
                        id="address"
                        name="address"
                        rows="4"
                        maxlength="500"
                        autocomplete="street-address"
                        placeholder="House no., street, area, landmark, city and pincode"
                        required
                    ><?= checkoutEscape($initialAddress) ?></textarea>

                </div>


                <!-- Payment Method -->
                <div class="form-group payment-method-group">

                    <label>
                        Choose Payment Method <span>*</span>
                    </label>


                    <label class="payment-option">

                        <input
                            type="radio"
                            name="payment_method"
                            value="COD"
                            checked
                            required
                        >

                        <span>
                            💵 Cash on Delivery (COD)
                        </span>

                    </label>


                    <label class="payment-option">

                        <input
                            type="radio"
                            name="payment_method"
                            value="UPI"
                            required
                        >

                        <span>
                            📱 UPI QR Payment
                        </span>

                    </label>


                    <!-- UPI QR Box -->
                    <div
                        id="upi-payment-box"
                        class="upi-payment-box"
                        hidden
                    >

                        <h3>Scan &amp; Pay</h3>

                        <p>
                            Open your UPI app and scan this QR code.
                        </p>

                        <img
                            src="Images/upi-qr.png"
                            alt="UPI QR Code"
                            class="upi-qr-image"
                        >

                        <p class="upi-amount">

                            Order Amount:

                            <strong>
                                ₹<?= number_format($total, 2) ?>
                            </strong>

                        </p>

                        <p class="upi-note">
                            Your payment will remain pending until verified.
                        </p>

                    </div>

                </div>


                <!-- Delivery Note -->
                <div class="checkout-delivery-note">

                    <span class="note-icon">🚚</span>

                    <p>
                        <strong>QuickKart Delivery</strong>

                        Please verify your delivery address and mobile number.
                    </p>

                </div>


                <!-- Mobile Total -->
                <div class="mobile-order-total">

                    <span>Total Amount</span>

                    <strong>
                        ₹<?= number_format($total, 2) ?>
                    </strong>

                </div>


                <!-- Place Order -->
                <button
                    type="submit"
                    name="place_order"
                    value="1"
                    class="place-order-btn"
                >

                    Place Order <span>→</span>

                </button>


                <p class="checkout-secure-note">
                    Please verify your delivery details before placing your order.
                </p>

            </form>

        </section>


        <!-- Order Summary -->
        <aside class="checkout-summary">

            <h2>Order Summary</h2>

            <p class="summary-description">
                Here's a summary of your grocery order.
            </p>


            <div class="checkout-summary-items">

                <?php foreach ($cart as $item): ?>

                    <?php
                    $itemName = $item['name'] ?? 'Product';
                    $itemQuantity = (int) ($item['quantity'] ?? 0);
                    $itemPrice = (float) ($item['price'] ?? 0);
                    $itemTotal = $itemPrice * $itemQuantity;
                    ?>

                    <div class="checkout-summary-item">

                        <span>

                            <?= checkoutEscape($itemName) ?>

                            <small>
                                × <?= $itemQuantity ?>
                            </small>

                        </span>

                        <strong>
                            ₹<?= number_format($itemTotal, 2) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>


            <div class="checkout-summary-divider"></div>


            <div class="checkout-summary-row">

                <span>Subtotal</span>

                <strong>
                    ₹<?= number_format($total, 2) ?>
                </strong>

            </div>


            <div class="checkout-summary-row">

                <span>Delivery Fee</span>

                <strong>₹0.00</strong>

            </div>


            <div class="checkout-total">

                <span>Total Amount</span>

                <strong>
                    ₹<?= number_format($total, 2) ?>
                </strong>

            </div>


            <div class="checkout-summary-footer">
                💚 Thank you for choosing QuickKart!
            </div>

        </aside>

    </div>

</div>


<script>

// Saved Address Selection
const addressSelect = document.getElementById('saved_address');

const nameInput = document.getElementById('name');
const phoneInput = document.getElementById('phone');
const addressInput = document.getElementById('address');

if (addressSelect) {

    addressSelect.addEventListener('change', function () {

        const selectedOption =
            this.options[this.selectedIndex];

        if (this.value === '0') {

            nameInput.value = '';
            phoneInput.value = '';
            addressInput.value = '';

            return;
        }

        nameInput.value =
            selectedOption.dataset.name || '';

        phoneInput.value =
            selectedOption.dataset.phone || '';

        addressInput.value =
            selectedOption.dataset.address || '';

    });


    // If customer edits details manually,
    // switch saved address selection to custom address.
    [nameInput, phoneInput, addressInput].forEach(function (input) {

        input.addEventListener('input', function () {

            if (addressSelect.value !== '0') {
                addressSelect.value = '0';
            }

        });

    });

}


// Payment Method Selection
const paymentOptions = document.querySelectorAll(
    'input[name="payment_method"]'
);

const upiPaymentBox =
    document.getElementById('upi-payment-box');


function toggleUpiBox() {

    const selectedPayment = document.querySelector(
        'input[name="payment_method"]:checked'
    );

    upiPaymentBox.hidden =
        !selectedPayment ||
        selectedPayment.value !== 'UPI';

}


paymentOptions.forEach(function (option) {

    option.addEventListener('change', toggleUpiBox);

});

toggleUpiBox();

</script>

</body>
</html>