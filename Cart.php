
<?php
session_start();
require 'Includes/db.php';

// Keep compatibility with the existing cart session.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Support older forms that submit the update button.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if ($productId && isset($_SESSION['cart'][$productId]) && $quantity !== false && $quantity !== null) {
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $stmt = mysqli_prepare($conn, "SELECT Stock, Price, Name FROM Products WHERE ProductID = ?");
            mysqli_stmt_bind_param($stmt, 'i', $productId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($product && (int)$product['Stock'] > 0) {
                $quantity = min($quantity, (int)$product['Stock']);
                $_SESSION['cart'][$productId]['quantity'] = $quantity;
                $_SESSION['cart'][$productId]['price'] = (float)$product['Price'];
                $_SESSION['cart'][$productId]['name'] = $product['Name'];
            } else {
                unset($_SESSION['cart'][$productId]);
            }
        }
    }

    header('Location: cart.php');
    exit;
}

// Remove product using the existing URL pattern.
if (isset($_GET['remove'])) {
    $removeId = filter_var($_GET['remove'], FILTER_VALIDATE_INT);

    if ($removeId && isset($_SESSION['cart'][$removeId])) {
        unset($_SESSION['cart'][$removeId]);
    }

    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'];
$items = [];
$subtotal = 0;
$totalItems = 0;

// Fetch current product details from the database.
foreach ($cart as $key => $item) {
    $productId = (int)($item['id'] ?? $key);
    $quantity = max(0, (int)($item['quantity'] ?? 0));

    if (!$productId || $quantity < 1) {
        unset($_SESSION['cart'][$key]);
        continue;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT ProductID, Name, Category, Price, image, Stock
         FROM Products WHERE ProductID = ?"
    );
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$product || (int)$product['Stock'] < 1) {
        unset($_SESSION['cart'][$key]);
        continue;
    }

    $quantity = min($quantity, (int)$product['Stock']);

    $_SESSION['cart'][$productId] = [
        'id' => $productId,
        'name' => $product['Name'],
        'price' => (float)$product['Price'],
        'quantity' => $quantity
    ];

    if ((int)$key !== $productId) {
        unset($_SESSION['cart'][$key]);
    }

    $product['quantity'] = $quantity;
    $items[] = $product;
    $subtotal += (float)$product['Price'] * $quantity;
    $totalItems += $quantity;
}

$_SESSION['cart'] = array_filter(
    $_SESSION['cart'],
    fn($item) => (int)($item['quantity'] ?? 0) > 0
);

function cartImageUrl($image)
{
    $image = trim((string)$image);
    if ($image === '') {
        return '';
    }

    $image = str_replace('\\', '/', $image);
    $image = preg_replace('#^C:/xampp/htdocs/QuickKart/?#i', '', $image);
    $image = ltrim($image, '/');

    return '/QuickKart/' . $image;
}

$deliveryFee = $subtotal > 0 ? 0 : 0;
$grandTotal = $subtotal + $deliveryFee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | QuickKart</title>
    <link rel="stylesheet" href="CSS/style.css">
    <link rel="stylesheet" href="CSS/cart.css">
</head>
<body>

<?php include 'Includes/header.php'; ?>

<main class="cart-page">

    <div class="cart-header">
        <div>
            <p class="cart-eyebrow">QUICKKART • QUICK DELIVERY</p>
            <h1>My Cart <span class="cart-item-count">(<?php echo $totalItems; ?> items)</span></h1>
            <p class="cart-subtitle">Your everyday essentials, all in one place.</p>
        </div>
        <a href="Products.php" class="continue-shopping top-continue">← Continue shopping</a>
    </div>

    <?php if (empty($items)) { ?>

        <section class="empty-cart">
            <div class="empty-cart-icon">🛒</div>
            <h2>Your cart is waiting</h2>
            <p>Looks like you haven't added anything to your cart yet.</p>
            <a href="Products.php" class="cart-checkout-btn empty-shop-btn">
                Explore products
            </a>
        </section>

    <?php } else { ?>

        <div class="cart-layout">

            <section class="cart-items-section">
                <div class="cart-section-heading">
                    <h2>Items in your cart</h2>
                    <span><?php echo count($items); ?> products</span>
                </div>

                <div class="cart-items">

                    <?php foreach ($items as $item) {
                        $productId = (int)$item['ProductID'];
                        $quantity = (int)$item['quantity'];
                        $price = (float)$item['Price'];
                        $lineTotal = $price * $quantity;
                        $imageUrl = cartImageUrl($item['image'] ?? '');
                    ?>

                        <article class="cart-item"
                                 data-product-id="<?php echo $productId; ?>"
                                 data-stock="<?php echo (int)$item['Stock']; ?>">

                            <a href="Products.php" class="cart-item-image">
                                <?php if ($imageUrl !== '') { ?>
                                    <img
                                        src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($item['Name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                    >
                                    <span class="cart-image-fallback" style="display:none;">🛍️</span>
                                <?php } else { ?>
                                    <span class="cart-image-fallback">🛍️</span>
                                <?php } ?>
                            </a>

                            <div class="cart-item-info">
                                <span class="cart-item-category">
                                    <?php echo htmlspecialchars($item['Category'] ?? 'Grocery', ENT_QUOTES, 'UTF-8'); ?>
                                </span>

                                <h3><?php echo htmlspecialchars($item['Name'], ENT_QUOTES, 'UTF-8'); ?></h3>

                                <p class="cart-item-price">
                                    ₹<?php echo number_format($price, 2); ?>
                                </p>

                                <p class="cart-stock-note">In stock • Ready for delivery</p>
                            </div>

                            <div class="cart-item-actions">

                                <div class="cart-quantity-control">
                                    <button type="button"
                                            class="quantity-btn"
                                            aria-label="Decrease quantity"
                                            onclick="changeCartQuantity(this, -1)">−</button>

                                    <span class="cart-quantity-value"><?php echo $quantity; ?></span>

                                    <button type="button"
                                            class="quantity-btn"
                                            aria-label="Increase quantity"
                                            onclick="changeCartQuantity(this, 1)">+</button>
                                </div>

                                <strong class="cart-item-subtotal">
                                    ₹<?php echo number_format($lineTotal, 2); ?>
                                </strong>

                                <button type="button"
                                        class="remove-item"
                                        onclick="removeCartItem(this)">
                                    Remove
                                </button>
                            </div>

                            <p class="cart-item-error" role="status"></p>
                        </article>

                    <?php } ?>

                </div>

                <a href="Products.php" class="continue-shopping bottom-continue">
                    ← Add more items
                </a>
            </section>

            <aside class="cart-summary">
                <h2>Bill details</h2>

                <div class="summary-row">
                    <span>Items total</span>
                    <strong id="cart-subtotal">₹<?php echo number_format($subtotal, 2); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Delivery charge</span>
                    <strong class="free-delivery">FREE</strong>
                </div>

                <div class="summary-row">
                    <span>Handling charge</span>
                    <strong>₹0.00</strong>
                </div>

                <div class="summary-total">
                    <span>Grand total</span>
                    <strong id="cart-grand-total">₹<?php echo number_format($grandTotal, 2); ?></strong>
                </div>

                <p class="cart-savings-note">
                    🎉 No delivery charge on this order.
                </p>

                <a href="checkout.php" class="cart-checkout-btn">
                    Proceed to checkout <span>→</span>
                </a>

                <div class="cart-safe-note">
                    <span>🔒</span>
                    <p>Safe and secure checkout</p>
                </div>
            </aside>

        </div>

    <?php } ?>

</main>

<?php include 'Includes/footer.php'; ?>

<script>
async function sendCartUpdate(productId, quantity, item) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);

    const response = await fetch('CartAction.php', {
        method: 'POST',
        body: formData
    });

    const data = await response.json();

    if (!response.ok || !data.success) {
        throw new Error(data.message || 'Could not update your cart.');
    }

    if (quantity === 0 && item) {
        item.remove();
    } else if (item) {
        item.querySelector('.cart-quantity-value').textContent = data.quantity;

        const priceText = item.querySelector('.cart-item-price').textContent;
        const price = parseFloat(priceText.replace(/[₹,\s]/g, '')) || 0;

        item.querySelector('.cart-item-subtotal').textContent =
            '₹' + (price * data.quantity).toFixed(2);
    }

    updateCartTotals(data);

    if (data.cart_count === 0) {
        window.location.reload();
    }
}

function updateCartTotals(data) {
    const total = Number(data.cart_total || 0);

    document.getElementById('cart-subtotal').textContent =
        '₹' + total.toFixed(2);

    document.getElementById('cart-grand-total').textContent =
        '₹' + total.toFixed(2);

    document.querySelectorAll('[data-cart-count]').forEach(element => {
        element.textContent = data.cart_count;
    });

    document.querySelectorAll('[data-cart-total]').forEach(element => {
        element.textContent = '₹' + total.toFixed(2);
    });

    const headingCount = document.querySelector('.cart-item-count');
    if (headingCount) {
        headingCount.textContent = '(' + data.cart_count + ' items)';
    }
}

async function changeCartQuantity(button, change) {
    const item = button.closest('.cart-item');
    const error = item.querySelector('.cart-item-error');

    if (item.classList.contains('is-loading')) return;

    const productId = item.dataset.productId;
    const stock = parseInt(item.dataset.stock, 10);
    const current = parseInt(
        item.querySelector('.cart-quantity-value').textContent,
        10
    );

    const next = current + change;

    if (next > stock) {
        error.textContent = 'Only ' + stock + ' item(s) available.';
        return;
    }

    error.textContent = '';
    item.classList.add('is-loading');

    try {
        await sendCartUpdate(productId, Math.max(0, next), item);
    } catch (e) {
        error.textContent = e.message;
    } finally {
        item.classList.remove('is-loading');
    }
}

async function removeCartItem(button) {
    const item = button.closest('.cart-item');
    const error = item.querySelector('.cart-item-error');

    if (item.classList.contains('is-loading')) return;

    item.classList.add('is-loading');
    error.textContent = '';

    try {
        await sendCartUpdate(item.dataset.productId, 0, item);
    } catch (e) {
        error.textContent = e.message;
    } finally {
        item.classList.remove('is-loading');
    }
}
</script>

</body>
</html>
