
<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require 'Includes/db.php';

function sendResponse($success, $message, $extra = [])
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    sendResponse(false, 'Invalid request.');
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$productId || $quantity === false || $quantity === null || $quantity < 0) {
    http_response_code(400);
    sendResponse(false, 'Invalid product or quantity.');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT ProductID, Name, Price, Stock
     FROM Products
     WHERE ProductID = ?"
);

mysqli_stmt_bind_param($stmt, 'i', $productId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    http_response_code(404);
    sendResponse(false, 'Product not found.');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$stock = (int) $product['Stock'];

if ($quantity === 0) {
    unset($_SESSION['cart'][$productId]);
} else {
    if ($stock < 1) {
        sendResponse(false, 'This product is out of stock.');
    }

    if ($quantity > $stock) {
        sendResponse(false, 'Only ' . $stock . ' item(s) available.', [
            'quantity' => min(
                (int) ($_SESSION['cart'][$productId]['quantity'] ?? 0),
                $stock
            )
        ]);
    }

    $_SESSION['cart'][$productId] = [
        'id' => $productId,
        'name' => $product['Name'],
        'price' => (float) $product['Price'],
        'quantity' => $quantity
    ];
}

$cartCount = 0;
$cartTotal = 0;

foreach ($_SESSION['cart'] as $item) {
    $cartCount += (int) $item['quantity'];
    $cartTotal += (float) $item['price'] * (int) $item['quantity'];
}

sendResponse(true, 'Cart updated.', [
    'product_id' => $productId,
    'quantity' => (int) ($_SESSION['cart'][$productId]['quantity'] ?? 0),
    'cart_count' => $cartCount,
    'cart_total' => round($cartTotal, 2)
]);
