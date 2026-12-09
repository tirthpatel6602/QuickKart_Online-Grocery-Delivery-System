
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

$userID = (int) $_SESSION['UserID'];
$orderID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$order = null;
$items = [];

if ($orderID && $orderID > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT OrderID, OrderReference, CreatedAt, OrderStatus,
                CustomerName, Phone, Address, Subtotal,
                DeliveryFee, TotalAmount
         FROM Orders
         WHERE OrderID = ? AND UserID = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "ii", $orderID, $userID);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($order) {
        $itemStmt = mysqli_prepare(
            $conn,
            "SELECT ProductName, UnitPrice, Quantity, Subtotal
             FROM OrderItems
             WHERE OrderID = ?
             ORDER BY OrderItemID ASC"
        );

        mysqli_stmt_bind_param($itemStmt, "i", $orderID);
        mysqli_stmt_execute($itemStmt);

        $itemResult = mysqli_stmt_get_result($itemStmt);

        while ($item = mysqli_fetch_assoc($itemResult)) {
            $items[] = $item;
        }

        mysqli_stmt_close($itemStmt);
    }
}

function trackEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$steps = [
    'Placed',
    'Confirmed',
    'Packed',
    'Out for Delivery',
    'Delivered'
];

$status = $order['OrderStatus'] ?? '';
$isCancelled = ($status === 'Cancelled');
$currentStep = array_search($status, $steps, true);

if ($currentStep === false) {
    $currentStep = -1;
}

include 'Includes/header.php';
?>

<link rel="stylesheet" href="CSS/account.css">
<link rel="stylesheet" href="CSS/orders.css">
<link rel="stylesheet" href="CSS/tracking.css">

<main class="tracking-page">

    <div class="tracking-heading">
        <p class="tracking-eyebrow">QUICKKART DELIVERY</p>
        <h1>Track Your Order</h1>
        <p>Check your order details and current delivery status.</p>

        <a href="MyOrders.php" class="orders-back-link">
            ← Back to My Orders
        </a>
    </div>

    <?php if (!$order): ?>

        <section class="tracking-card tracking-not-found">
            <div class="tracking-icon">📦</div>
            <h2>Order not found</h2>
            <p>
                This order does not exist or does not belong to your account.
            </p>
            <a href="MyOrders.php" class="account-button">
                View My Orders
            </a>
        </section>

    <?php else: ?>

        <section class="tracking-card">

            <div class="tracking-order-header">
                <div>
                    <span class="tracking-label">ORDER REFERENCE</span>
                    <h2><?= trackEscape($order['OrderReference']) ?></h2>
                    <p>
                        Placed on
                        <?= trackEscape(date(
                            'd M Y, h:i A',
                            strtotime($order['CreatedAt'])
                        )) ?>
                    </p>
                </div>

                <span class="order-status <?= $isCancelled ? 'status-cancelled' : '' ?>">
                    <?= trackEscape($status) ?>
                </span>
            </div>

            <?php if ($isCancelled): ?>

                <div class="tracking-cancelled">
                    <h3>Order Cancelled</h3>
                    <p>This order has been cancelled.</p>
                </div>

            <?php else: ?>

                <div class="tracking-timeline">

                    <?php foreach ($steps as $index => $step): ?>

                        <div class="tracking-step <?= $index <= $currentStep ? 'completed' : '' ?>">

                            <div class="tracking-step-marker">
                                <?php if ($index < $currentStep): ?>
                                    ✓
                                <?php elseif ($index === $currentStep): ?>
                                    ●
                                <?php else: ?>
                                    <?= $index + 1 ?>
                                <?php endif; ?>
                            </div>

                            <div class="tracking-step-content">
                                <strong><?= trackEscape($step) ?></strong>

                                <?php if ($index === $currentStep): ?>
                                    <p>Current order status</p>
                                <?php elseif ($index < $currentStep): ?>
                                    <p>Completed</p>
                                <?php else: ?>
                                    <p>Pending</p>
                                <?php endif; ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if ($currentStep === -1): ?>
                    <p class="tracking-note">
                        The order status is not recognized. Please contact support.
                    </p>
                <?php endif; ?>

            <?php endif; ?>

        </section>

        <section class="tracking-card">
            <h2 class="tracking-section-title">Order Items</h2>

            <?php if (empty($items)): ?>

                <p>No item details are available for this order.</p>

            <?php else: ?>

                <?php foreach ($items as $item): ?>

                    <div class="order-item">
                        <div>
                            <strong><?= trackEscape($item['ProductName']) ?></strong>
                            <p>
                                ₹<?= number_format((float) $item['UnitPrice'], 2) ?>
                                × <?= (int) $item['Quantity'] ?>
                            </p>
                        </div>

                        <strong>
                            ₹<?= number_format((float) $item['Subtotal'], 2) ?>
                        </strong>
                    </div>

                <?php endforeach; ?>

            <?php endif; ?>
        </section>

        <section class="tracking-card">
            <h2 class="tracking-section-title">Delivery Details</h2>

            <div class="tracking-detail">
                <span>Customer</span>
                <strong><?= trackEscape($order['CustomerName']) ?></strong>
            </div>

            <div class="tracking-detail">
                <span>Phone</span>
                <strong><?= trackEscape($order['Phone']) ?></strong>
            </div>

            <div class="tracking-detail">
                <span>Delivery Address</span>
                <strong><?= trackEscape($order['Address']) ?></strong>
            </div>

            <div class="tracking-total">
                <span>Total Amount</span>
                <strong>
                    ₹<?= number_format((float) $order['TotalAmount'], 2) ?>
                </strong>
            </div>
        </section>

    <?php endif; ?>

</main>

<?php include 'Includes/footer.php'; ?>
