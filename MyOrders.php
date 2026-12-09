
<?php
session_start();

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

require_once 'Includes/db.php';

$userID = (int) $_SESSION['UserID'];

$query = "SELECT
            o.OrderID,
            o.OrderReference,
            o.CreatedAt,
            o.OrderStatus,
            o.Subtotal,
            o.DeliveryFee,
            o.TotalAmount,
            oi.ProductName,
            oi.UnitPrice,
            oi.Quantity,
            oi.Subtotal AS ItemSubtotal
          FROM Orders o
          LEFT JOIN OrderItems oi ON o.OrderID = oi.OrderID
          WHERE o.UserID = ?
          ORDER BY o.CreatedAt DESC, o.OrderID DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Unable to load orders. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$orders = [];

while ($row = mysqli_fetch_assoc($result)) {
    $orderID = (int) $row['OrderID'];

    if (!isset($orders[$orderID])) {
        $orders[$orderID] = [
            'OrderID' => $orderID,
            'OrderReference' => $row['OrderReference'],
            'CreatedAt' => $row['CreatedAt'],
            'OrderStatus' => $row['OrderStatus'],
            'Subtotal' => $row['Subtotal'],
            'DeliveryFee' => $row['DeliveryFee'],
            'TotalAmount' => $row['TotalAmount'],
            'Items' => []
        ];
    }

    if ($row['ProductName'] !== null) {
        $orders[$orderID]['Items'][] = [
            'ProductName' => $row['ProductName'],
            'UnitPrice' => $row['UnitPrice'],
            'Quantity' => $row['Quantity'],
            'ItemSubtotal' => $row['ItemSubtotal']
        ];
    }
}

mysqli_stmt_close($stmt);

include 'Includes/header.php';

function orderEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<link rel="stylesheet" href="CSS/account.css">
<link rel="stylesheet" href="CSS/orders.css">

<main class="my-orders-page">

    <div class="orders-heading">
        <p class="orders-eyebrow">YOUR QUICKKART ACCOUNT</p>
        <h1>My Orders</h1>
        <p>Track your grocery orders and view your purchase history.</p>

        <a href="MyAccount.php" class="orders-back-link">
            ← Back to My Account
        </a>
    </div>

    <?php if (empty($orders)): ?>

        <section class="orders-empty">
            <div class="orders-empty-icon">📦</div>
            <h2>No orders yet</h2>
            <p>Your placed orders will appear here.</p>

            <a href="Products.php" class="account-button">
                Start Shopping
            </a>
        </section>

    <?php else: ?>

        <div class="orders-list">

            <?php foreach ($orders as $order): ?>

                <section class="order-card">

                    <div class="order-card-header">
                        <div>
                            <span class="order-label">ORDER REFERENCE</span>
                            <h2>
                                <?= orderEscape($order['OrderReference']) ?>
                            </h2>
                            <p class="order-date">
                                <?= orderEscape(date(
                                    'd M Y, h:i A',
                                    strtotime($order['CreatedAt'])
                                )) ?>
                            </p>
                        </div>

                        <span class="order-status">
                            <?= orderEscape($order['OrderStatus']) ?>
                        </span>
                    </div>

                    <div class="order-items">

                        <?php foreach ($order['Items'] as $item): ?>

                            <div class="order-item">
                                <div>
                                    <strong>
                                        <?= orderEscape($item['ProductName']) ?>
                                    </strong>

                                    <p>
                                        ₹<?= number_format((float) $item['UnitPrice'], 2) ?>
                                        ×
                                        <?= (int) $item['Quantity'] ?>
                                    </p>
                                </div>

                                <strong>
                                    ₹<?= number_format((float) $item['ItemSubtotal'], 2) ?>
                                </strong>
                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="order-totals">

                        <p>
                            <span>Subtotal</span>
                            <span>₹<?= number_format((float) $order['Subtotal'], 2) ?></span>
                        </p>

                        <p>
                            <span>Delivery Fee</span>
                            <span>₹<?= number_format((float) $order['DeliveryFee'], 2) ?></span>
                        </p>

                        <p class="order-grand-total">
                            <span>Total Amount</span>
                            <strong>₹<?= number_format((float) $order['TotalAmount'], 2) ?></strong>
                        </p>
                    </div>
                    
                    <div class="order-track-action">
                        <a href="TrackOrder.php?id=<?= (int) $order['OrderID'] ?>"
                        class="account-button">
                            Track Order
                        </a>
                    </div>
                </section>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<?php include 'Includes/footer.php'; ?>
