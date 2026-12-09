
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Includes/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function orderEscape($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


function orderAddressText($address)
{
    $parts = [];

    foreach (['AddressLine', 'Landmark', 'City', 'Pincode'] as $field) {
        if (!empty($address[$field])) {
            $parts[] = trim($address[$field]);
        }
    }

    return implode(', ', $parts);
}


function orderRedirect($url)
{
    header("Location: " . $url);
    exit();
}


// ==========================================
// SHOW ORDER SUCCESS PAGE AFTER REDIRECT
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['success']) &&
    $_GET['success'] === '1'
) {

    if (empty($_SESSION['last_order'])) {
        orderRedirect('Products.php');
    }

    $order = $_SESSION['last_order'];

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================================
    // LOGIN CHECK
    // ======================================

    if (empty($_SESSION['UserID'])) {
        orderRedirect('login.php');
    }

    // ======================================
    // CSRF VALIDATION
    // ======================================

    if (
        empty($_SESSION['checkout_csrf']) ||
        empty($_POST['checkout_csrf']) ||
        !hash_equals(
            $_SESSION['checkout_csrf'],
            (string)$_POST['checkout_csrf']
        )
    ) {
        $_SESSION['checkout_error'] =
            "Your checkout session expired. Please try again.";

        orderRedirect('Checkout.php');
    }

    // ======================================
    // CART VALIDATION
    // ======================================

    $userID = (int)$_SESSION['UserID'];
    $cart = $_SESSION['cart'] ?? [];

    if (empty($cart) || !is_array($cart)) {
        $_SESSION['checkout_error'] = "Your cart is empty.";
        orderRedirect('Products.php');
    }

    // ======================================
    // CUSTOMER DETAILS
    // ======================================

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addressText = trim($_POST['address'] ?? '');

    if (
        $name === '' ||
        mb_strlen($name) > 100 ||
        !preg_match('/^[0-9]{10}$/', $phone) ||
        $addressText === '' ||
        mb_strlen($addressText) > 500
    ) {
        $_SESSION['checkout_error'] =
            "Please enter a valid name, 10-digit phone number and address.";

        orderRedirect('Checkout.php');
    }

    // ======================================
    // PAYMENT METHOD
    // ======================================

    $paymentMethod = $_POST['payment_method'] ?? '';

    if (!in_array($paymentMethod, ['COD', 'UPI'], true)) {
        $_SESSION['checkout_error'] =
            "Please select a valid payment method.";

        orderRedirect('Checkout.php');
    }

    // UPI QR payment is pending until manually verified.
    $paymentStatus = 'Pending';

    // ======================================
    // SAVED / MANUAL ADDRESS
    // ======================================

    $savedAddressID = isset($_POST['saved_address'])
        ? filter_var(
            $_POST['saved_address'],
            FILTER_VALIDATE_INT
        )
        : 0;

    if (
        $savedAddressID === false ||
        $savedAddressID < 0
    ) {
        $_SESSION['checkout_error'] =
            "Please select a valid delivery address.";

        orderRedirect('Checkout.php');
    }

    $latitude = null;
    $longitude = null;

    if ($savedAddressID > 0) {

        $addressStmt = mysqli_prepare(
            $conn,
            "SELECT
                RecipientName,
                Phone,
                AddressLine,
                Landmark,
                City,
                Pincode,
                Latitude,
                Longitude
             FROM UserAddresses
             WHERE AddressID = ? AND UserID = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $addressStmt,
            "ii",
            $savedAddressID,
            $userID
        );

        mysqli_stmt_execute($addressStmt);

        $addressResult = mysqli_stmt_get_result($addressStmt);

        $savedAddress = mysqli_fetch_assoc($addressResult);

        mysqli_stmt_close($addressStmt);

        if (!$savedAddress) {
            $_SESSION['checkout_error'] =
                "Saved address could not be verified.";

            orderRedirect('Checkout.php');
        }

        $name = trim($savedAddress['RecipientName']);
        $phone = trim($savedAddress['Phone']);
        $addressText = orderAddressText($savedAddress);

        $latitude = $savedAddress['Latitude'];
        $longitude = $savedAddress['Longitude'];

        if (
            $name === '' ||
            !preg_match('/^[0-9]{10}$/', $phone) ||
            $addressText === ''
        ) {
            $_SESSION['checkout_error'] =
                "Your saved address contains incomplete details.";

            orderRedirect('Checkout.php');
        }
    }

    // ======================================
    // CART ITEM VALIDATION
    // ======================================

    $cartItems = [];

    foreach ($cart as $item) {

        $productID = filter_var(
            $item['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $item['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $productID === false ||
            $productID === null ||
            $productID < 1 ||
            $quantity === false ||
            $quantity === null ||
            $quantity < 1 ||
            $quantity > 999
        ) {
            $_SESSION['checkout_error'] =
                "Your cart contains an invalid product. Please check your cart.";

            orderRedirect('Cart.php');
        }

        $cartItems[] = [
            'ProductID' => $productID,
            'Quantity' => $quantity
        ];
    }

    // ======================================
    // PREPARE ORDER REFERENCE
    // ======================================

    $orderReference = 'QK' .
        date('ymd') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    // ======================================
    // DATABASE TRANSACTION
    // ======================================

    try {

        mysqli_begin_transaction($conn);

        $subtotal = 0;
        $verifiedItems = [];

        // ----------------------------------
        // VERIFY PRODUCT PRICE AND STOCK
        // ----------------------------------

        $productStmt = mysqli_prepare(
            $conn,
            "SELECT Name, Price, Stock
             FROM Products
             WHERE ProductID = ?
             FOR UPDATE"
        );

        foreach ($cartItems as $cartItem) {

            $productID = $cartItem['ProductID'];
            $quantity = $cartItem['Quantity'];

            mysqli_stmt_bind_param(
                $productStmt,
                "i",
                $productID
            );

            mysqli_stmt_execute($productStmt);

            $productResult = mysqli_stmt_get_result($productStmt);

            $product = mysqli_fetch_assoc($productResult);

            if (!$product) {
                throw new Exception(
                    "A product in your cart is no longer available."
                );
            }

            if ((int)$product['Stock'] < $quantity) {
                throw new Exception(
                    "Insufficient stock for " .
                    $product['Name'] .
                    ". Please update your cart."
                );
            }

            $unitPrice = (float)$product['Price'];

            if ($unitPrice < 0) {
                throw new Exception("Invalid product price.");
            }

            $itemSubtotal = $unitPrice * $quantity;

            $subtotal += $itemSubtotal;

            $verifiedItems[] = [
                'ProductID' => $productID,
                'ProductName' => $product['Name'],
                'UnitPrice' => $unitPrice,
                'Quantity' => $quantity,
                'Subtotal' => $itemSubtotal
            ];
        }

        mysqli_stmt_close($productStmt);

        // ----------------------------------
        // CALCULATE FINAL AMOUNT
        // ----------------------------------

        $subtotal = round($subtotal, 2);

        $deliveryFee = 0.00;

        $totalAmount = round(
            $subtotal + $deliveryFee,
            2
        );

        // ----------------------------------
        // INSERT ORDER
        // ----------------------------------

        $orderStmt = mysqli_prepare(
            $conn,
            "INSERT INTO Orders
            (
                OrderReference,
                UserID,
                CustomerName,
                Phone,
                Address,
                Latitude,
                Longitude,
                Subtotal,
                DeliveryFee,
                TotalAmount,
                OrderStatus,
                PaymentMethod,
                PaymentStatus
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Placed', ?, ?)"
        );

        mysqli_stmt_bind_param(
            $orderStmt,
            "sisssdddddss",
            $orderReference,
            $userID,
            $name,
            $phone,
            $addressText,
            $latitude,
            $longitude,
            $subtotal,
            $deliveryFee,
            $totalAmount,
            $paymentMethod,
            $paymentStatus
        );

        mysqli_stmt_execute($orderStmt);

        $orderID = mysqli_insert_id($conn);

        mysqli_stmt_close($orderStmt);

        // ----------------------------------
        // INSERT ORDER ITEMS
        // ----------------------------------

        $itemStmt = mysqli_prepare(
            $conn,
            "INSERT INTO OrderItems
            (
                OrderID,
                ProductID,
                ProductName,
                UnitPrice,
                Quantity,
                Subtotal
            )
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        // ----------------------------------
        // UPDATE PRODUCT STOCK
        // ----------------------------------

        $stockStmt = mysqli_prepare(
            $conn,
            "UPDATE Products
             SET Stock = Stock - ?
             WHERE ProductID = ? AND Stock >= ?"
        );

        foreach ($verifiedItems as $item) {

            $productID = $item['ProductID'];
            $productName = $item['ProductName'];
            $unitPrice = $item['UnitPrice'];
            $quantity = $item['Quantity'];
            $itemSubtotal = $item['Subtotal'];

            mysqli_stmt_bind_param(
                $itemStmt,
                "iisdid",
                $orderID,
                $productID,
                $productName,
                $unitPrice,
                $quantity,
                $itemSubtotal
            );

            mysqli_stmt_execute($itemStmt);

            mysqli_stmt_bind_param(
                $stockStmt,
                "iii",
                $quantity,
                $productID,
                $quantity
            );

            mysqli_stmt_execute($stockStmt);

            if (mysqli_stmt_affected_rows($stockStmt) !== 1) {
                throw new Exception(
                    "Unable to update product stock. Please try again."
                );
            }
        }

        mysqli_stmt_close($itemStmt);
        mysqli_stmt_close($stockStmt);

        // ----------------------------------
        // COMMIT ORDER
        // ----------------------------------

        mysqli_commit($conn);

        // ----------------------------------
        // SAVE SUCCESS DETAILS IN SESSION
        // ----------------------------------

        $_SESSION['last_order'] = [
            'id' => $orderID,
            'reference' => $orderReference,
            'total' => $totalAmount,
            'name' => $name,
            'phone' => $phone,
            'address' => $addressText,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus
        ];

        // Clear cart only after successful commit.
        unset($_SESSION['cart']);
        unset($_SESSION['checkout_csrf']);

        // ----------------------------------
        // REDIRECT TO SUCCESS PAGE
        // ----------------------------------

        orderRedirect('place_order.php?success=1');

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        error_log(
            "QuickKart Order Error: " . $e->getMessage()
        );

        $_SESSION['checkout_error'] =
            "Order could not be placed. Please check your details and try again.";

        orderRedirect('Checkout.php');
    }

} else {

    orderRedirect('Checkout.php');

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Order Successful - QuickKart</title>

    <link rel="stylesheet" href="CSS/style.css">

    <link rel="stylesheet" href="CSS/order-success.css">

    <style>
        .success-page {
            min-height: 80vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 35px 15px;
            background: #f7faf7;
        }

        .success-card {
            width: 100%;
            max-width: 600px;
            padding: 35px;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 5px 25px rgba(0,0,0,0.07);
            text-align: center;
        }

        .success-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 18px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            background: #e8f7e9;
            color: #0c831f;
            font-size: 42px;
            font-weight: bold;
        }

        .success-label {
            margin: 0 0 8px;
            color: #0c831f;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .success-card h1 {
            margin: 0 0 12px;
            color: #222;
            font-size: 27px;
        }

        .success-subtitle {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
        }

        .order-reference,
        .success-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            padding: 15px;
            border-radius: 10px;
            background: #f5faf5;
            text-align: left;
        }

        .order-reference span,
        .success-total span {
            color: #666;
            font-size: 13px;
        }

        .order-reference strong {
            color: #0c831f;
            overflow-wrap: anywhere;
        }

        .success-total strong {
            color: #0c831f;
            font-size: 21px;
        }

        .customer-details {
            margin-top: 20px;
            padding: 18px;
            border: 1px solid #e9eee9;
            border-radius: 12px;
            text-align: left;
        }

        .customer-details h2 {
            margin: 0 0 15px;
            font-size: 17px;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }

        .detail-icon {
            font-size: 20px;
        }

        .detail-content {
            min-width: 0;
        }

        .detail-content span {
            display: block;
            margin-bottom: 4px;
            color: #888;
            font-size: 12px;
        }

        .detail-content strong {
            color: #333;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .delivery-address {
            line-height: 1.6;
        }

        .delivery-message {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            background: #eff9ef;
            text-align: left;
        }

        .delivery-message > span {
            font-size: 24px;
        }

        .delivery-message p {
            margin: 0;
            color: #527055;
            font-size: 12px;
            line-height: 1.6;
        }

        .continue-shopping-btn {
            display: block;
            width: 100%;
            margin-top: 22px;
            padding: 14px;
            border-radius: 9px;
            background: #0c831f;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .continue-shopping-btn:hover {
            background: #096b19;
        }

        .thank-you-note {
            margin: 18px 0 0;
            color: #999;
            font-size: 12px;
        }

        @media(max-width: 500px) {
            .success-card {
                padding: 23px 15px;
            }

            .success-card h1 {
                font-size: 22px;
            }
        }
    </style>

</head>

<body>

<main class="success-page">

    <section class="success-card">

        <div class="success-icon">✓</div>

        <p class="success-label">ORDER CONFIRMED</p>

        <h1>Order Placed Successfully!</h1>

        <p class="success-subtitle">
            Thank you for choosing QuickKart.
            Your grocery order has been saved successfully.
        </p>

        <div class="order-reference">

            <span>Order Reference</span>

            <strong>
                <?= orderEscape($order['reference']) ?>
            </strong>

        </div>

        <div class="success-total">

            <span>Total Order Amount</span>

            <strong>
                ₹<?= number_format((float)$order['total'], 2) ?>
            </strong>

        </div>

        <div class="customer-details">

            <h2>Payment Details</h2>

            <div class="detail-row">

                <div class="detail-icon">💳</div>

                <div class="detail-content">

                    <span>Payment Method</span>

                    <strong>
                        <?= orderEscape(
                            $order['payment_method'] === 'UPI'
                                ? 'UPI QR Payment'
                                : 'Cash on Delivery'
                        ) ?>
                    </strong>

                </div>

            </div>

            <div class="detail-row">

                <div class="detail-icon">🕒</div>

                <div class="detail-content">

                    <span>Payment Status</span>

                    <strong>
                        <?= orderEscape($order['payment_status']) ?>
                    </strong>

                </div>

            </div>

            <?php if ($order['payment_method'] === 'UPI'): ?>

                <p>
                    Your UPI payment is pending verification.
                </p>

            <?php endif; ?>

        </div>

        <div class="customer-details">

            <h2>Delivery Details</h2>

            <div class="detail-row">

                <div class="detail-icon">👤</div>

                <div class="detail-content">

                    <span>Customer Name</span>

                    <strong>
                        <?= orderEscape($order['name']) ?>
                    </strong>

                </div>

            </div>

            <div class="detail-row">

                <div class="detail-icon">📱</div>

                <div class="detail-content">

                    <span>Mobile Number</span>

                    <strong>
                        <?= orderEscape($order['phone']) ?>
                    </strong>

                </div>

            </div>

            <div class="detail-row">

                <div class="detail-icon">📍</div>

                <div class="detail-content">

                    <span>Delivery Address</span>

                    <strong class="delivery-address">
                        <?= nl2br(orderEscape($order['address'])) ?>
                    </strong>

                </div>

            </div>

        </div>

        <div class="delivery-message">

            <span>🛵</span>

            <p>
                <strong>Get ready for fresh groceries!</strong><br>
                Your order details are displayed above.
            </p>

        </div>

        <a href="Products.php" class="continue-shopping-btn">
            Continue Shopping →
        </a>

        <p class="thank-you-note">
            Made with 💚 by QuickKart
        </p>

    </section>

</main>

</body>
</html>
