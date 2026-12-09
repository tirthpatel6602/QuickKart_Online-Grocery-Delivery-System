
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Includes/db.php';

// Validate Product ID
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    http_response_code(404);
    exit('Invalid Product ID.');
}

// Fetch Selected Product
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM Products WHERE ProductID = ? LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit('Unable to load product.');
}

mysqli_stmt_bind_param($stmt, 'i', $productId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}


// Product Image URL Helper
function getDetailsImageUrl($image)
{
    $image = trim((string) $image);

    if ($image === '') {
        return '/QuickKart/Images/no-image.png';
    }

    $image = str_replace('\\', '/', $image);

    $projectPath = 'C:/xampp/htdocs/QuickKart';

    if (stripos($image, $projectPath) === 0) {
        $image = substr($image, strlen($projectPath));
    }

    $image = preg_replace(
        '#^.*?/QuickKart/#i',
        '',
        $image
    );

    $image = ltrim($image, '/');

    if (
        preg_match('/^[A-Za-z]:/', $image) ||
        strpos($image, '..') !== false
    ) {
        return '/QuickKart/Images/no-image.png';
    }

    $parts = explode('/', $image);
    $parts = array_map('rawurlencode', $parts);

    return '/QuickKart/' . implode('/', $parts);
}


// Product Data
$productName = $product['Name'];
$productCategory = $product['Category'];
$productPrice = (float) $product['Price'];
$productDescription = trim($product['Description'] ?? '');
$productStock = max(0, (int) $product['Stock']);
$productImage = getDetailsImageUrl($product['Image'] ?? '');


// Current Cart Quantity
$cart = $_SESSION['cart'] ?? [];

$currentQuantity = (int) (
    $cart[$productId]['quantity'] ?? 0
);

$currentQuantity = min(
    $currentQuantity,
    $productStock
);


// Related Products
$relatedProducts = [];

$relatedStmt = mysqli_prepare(
    $conn,
    "SELECT ProductID, Name, Category, Price, Image, Stock
     FROM Products
     WHERE Category = ?
       AND ProductID <> ?
     ORDER BY ProductID DESC
     LIMIT 4"
);

if ($relatedStmt) {

    mysqli_stmt_bind_param(
        $relatedStmt,
        'si',
        $productCategory,
        $productId
    );

    mysqli_stmt_execute($relatedStmt);

    $relatedResult = mysqli_stmt_get_result($relatedStmt);

    while ($row = mysqli_fetch_assoc($relatedResult)) {
        $relatedProducts[] = $row;
    }

    mysqli_stmt_close($relatedStmt);
}


// Cart Summary
$cartCount = 0;
$cartTotal = 0;

foreach ($cart as $item) {

    $cartCount += (int) ($item['quantity'] ?? 0);

    $cartTotal +=
        (float) ($item['price'] ?? 0) *
        (int) ($item['quantity'] ?? 0);
}

$cartTotal = round($cartTotal, 2);

include __DIR__ . '/Includes/header.php';
?>

<link rel="stylesheet"
      href="/QuickKart/CSS/product-details.css?v=2">


<main class="pd-page">

    <!-- Breadcrumb -->
    <div class="pd-breadcrumb">

        <a href="/QuickKart/index.php">Home</a>

        <span>›</span>

        <a href="/QuickKart/Products.php">Products</a>

        <span>›</span>

        <span>
            <?= htmlspecialchars(
                $productName,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </span>

    </div>


    <!-- Product Details -->
    <section class="pd-main">


        <!-- Product Image -->
        <div class="pd-image-section">

            <div class="pd-image-box">

                <img
                    src="<?= htmlspecialchars(
                        $productImage,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    alt="<?= htmlspecialchars(
                        $productName,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    class="pd-product-image"
                    onerror="this.onerror=null;this.src='/QuickKart/Images/no-image.png';"
                >

            </div>

        </div>


        <!-- Product Information -->
        <div class="pd-info-section">

            <span class="pd-category">

                <?= htmlspecialchars(
                    $productCategory,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </span>


            <h1 class="pd-product-name">

                <?= htmlspecialchars(
                    $productName,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </h1>


            <p class="pd-product-id">
                Product ID: <?= (int) $productId ?>
            </p>


            <!-- Price -->
            <div class="pd-price-section">

                <span class="pd-price">
                    ₹<?= number_format($productPrice, 2) ?>
                </span>

            </div>


            <!-- Stock Status -->
            <div class="pd-stock-section">

                <?php if ($productStock > 0): ?>

                    <span class="pd-stock available">
                        <span>●</span> In Stock
                    </span>

                    <span class="pd-stock-quantity">
                        <?= $productStock ?> items available
                    </span>

                <?php else: ?>

                    <span class="pd-stock unavailable">
                        ● Out of Stock
                    </span>

                <?php endif; ?>

            </div>


            <!-- Description -->
            <div class="pd-description-section">

                <h3>Product Description</h3>

                <p>

                    <?= $productDescription !== ''
                        ? nl2br(htmlspecialchars(
                            $productDescription,
                            ENT_QUOTES,
                            'UTF-8'
                        ))
                        : 'No product description available.' ?>

                </p>

            </div>


            <!-- Quantity and Cart -->
            <div class="pd-cart-section">

                <h3>Quantity</h3>

                <?php if ($productStock > 0): ?>

                    <div class="pd-cart-controls">

                        <!-- Quantity Selector -->
                        <div
                            class="pd-quantity-control"
                            id="pdQuantityControl"
                            <?= $currentQuantity < 1 ? 'hidden' : '' ?>
                        >

                            <button
                                type="button"
                                id="pdDecrease"
                                aria-label="Decrease quantity"
                            >
                                −
                            </button>


                            <span id="pdQuantity">
                                <?= $currentQuantity ?>
                            </span>


                            <button
                                type="button"
                                id="pdIncrease"
                                aria-label="Increase quantity"
                            >
                                +
                            </button>

                        </div>


                        <!-- Add To Cart -->
                        <button
                            type="button"
                            class="pd-add-button"
                            id="pdAddButton"
                            <?= $currentQuantity > 0 ? 'hidden' : '' ?>
                        >
                            ADD TO CART
                        </button>


                        <!-- Buy Now -->
                        <button
                            type="button"
                            class="pd-buy-button"
                            id="pdBuyNow"
                        >
                            BUY NOW →
                        </button>

                    </div>

                <?php else: ?>

                    <div class="pd-cart-controls">

                        <button
                            type="button"
                            class="pd-add-button"
                            disabled
                        >
                            OUT OF STOCK
                        </button>

                        <button
                            type="button"
                            class="pd-buy-button"
                            disabled
                        >
                            BUY NOW
                        </button>

                    </div>

                <?php endif; ?>


                <p
                    id="pdCartMessage"
                    class="pd-cart-message"
                    role="status"
                    aria-live="polite"
                ></p>

            </div>


            <!-- Delivery Information -->
            <div class="pd-delivery-info">

                <div class="pd-delivery-icon">
                    🚚
                </div>

                <div>

                    <strong>QuickKart Delivery</strong>

                    <p>
                        Fast and convenient grocery shopping.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>

        <section class="pd-related-section">

            <div class="pd-related-heading">

                <div>

                    <h2>Related Products</h2>

                    <p>
                        More products from the same category
                    </p>

                </div>

                <a href="/QuickKart/Products.php?search=<?= urlencode($productCategory) ?>">
                    View All →
                </a>

            </div>


            <div class="pd-related-grid">

                <?php foreach ($relatedProducts as $related): ?>

                    <?php

                    $relatedImage = getDetailsImageUrl(
                        $related['Image'] ?? ''
                    );

                    $relatedStock = (int) $related['Stock'];

                    ?>

                    <article class="pd-related-card">

                        <a
                            href="/QuickKart/ProductDetails.php?id=<?= (int) $related['ProductID'] ?>"
                            class="pd-related-link"
                        >

                            <div class="pd-related-image-box">

                                <img
                                    src="<?= htmlspecialchars(
                                        $relatedImage,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    alt="<?= htmlspecialchars(
                                        $related['Name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    class="pd-related-image"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='/QuickKart/Images/no-image.png';"
                                >

                            </div>


                            <div class="pd-related-content">

                                <span class="pd-related-category">

                                    <?= htmlspecialchars(
                                        $related['Category'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>


                                <h3>

                                    <?= htmlspecialchars(
                                        $related['Name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </h3>


                                <div class="pd-related-bottom">

                                    <strong>
                                        ₹<?= number_format(
                                            (float) $related['Price'],
                                            2
                                        ) ?>
                                    </strong>


                                    <span class="<?= $relatedStock > 0 ? 'available' : 'unavailable' ?>">

                                        <?= $relatedStock > 0
                                            ? 'In Stock'
                                            : 'Out of Stock' ?>

                                    </span>

                                </div>

                            </div>

                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

</main>


<!-- Product Details Cart Functionality -->
<script>

(function () {

    const productId = <?= (int) $productId ?>;
    const stock = <?= $productStock ?>;

    let quantity = <?= $currentQuantity ?>;

    const addButton = document.getElementById('pdAddButton');

    const buyButton = document.getElementById('pdBuyNow');

    const quantityControl =
        document.getElementById('pdQuantityControl');

    const quantityDisplay =
        document.getElementById('pdQuantity');

    const decreaseButton =
        document.getElementById('pdDecrease');

    const increaseButton =
        document.getElementById('pdIncrease');

    const message =
        document.getElementById('pdCartMessage');


    if (!addButton || !quantityControl) {
        return;
    }


    let isUpdating = false;


    // Update Quantity Display
    function updateQuantityDisplay() {

        quantityDisplay.textContent = quantity;

        quantityControl.hidden = quantity < 1;

        addButton.hidden = quantity > 0;

        decreaseButton.disabled = isUpdating;

        increaseButton.disabled =
            isUpdating || quantity >= stock;

        addButton.disabled = isUpdating;

        buyButton.disabled = isUpdating;

    }


    // Update Cart
    async function updateCart(newQuantity, redirectToCheckout = false) {

        if (isUpdating) {
            return;
        }

        if (newQuantity < 0 || newQuantity > stock) {
            return;
        }

        isUpdating = true;

        message.textContent = 'Updating cart...';

        updateQuantityDisplay();


        try {

            const formData = new FormData();

            formData.append('product_id', productId);

            formData.append('quantity', newQuantity);


            const response = await fetch(
                '/QuickKart/CartAction.php',
                {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );


            const data = await response.json();


            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || 'Unable to update cart.'
                );

            }


            // Update Local Quantity
            quantity = Number(data.quantity);


            // Update Cart Count
            document.querySelectorAll('[data-cart-count]')
                .forEach(function (element) {

                    element.textContent = data.cart_count;

                });


            // Update Cart Total
            document.querySelectorAll('[data-cart-total]')
                .forEach(function (element) {

                    element.textContent =
                        '₹' + Number(data.cart_total).toFixed(2);

                });


            // Update Message
            message.textContent = redirectToCheckout
                ? 'Proceeding to checkout...'
                : 'Cart updated successfully!';


            // BUY NOW: Go to Checkout after successful cart update
            if (redirectToCheckout) {

                window.location.href = '/QuickKart/checkout.php';

                return;

            }


        } catch (error) {

            message.textContent = error.message;

        } finally {

            isUpdating = false;

            updateQuantityDisplay();

        }

    }


    // Add To Cart
    addButton.addEventListener('click', function () {

        updateCart(1);

    });


    // Decrease Quantity
    decreaseButton.addEventListener('click', function () {

        updateCart(quantity - 1);

    });


    // Increase Quantity
    increaseButton.addEventListener('click', function () {

        if (quantity < stock) {

            updateCart(quantity + 1);

        }

    });


    // BUY NOW
    buyButton.addEventListener('click', function () {

        const buyQuantity = quantity > 0 ? quantity : 1;

        updateCart(buyQuantity, true);

    });


    // Initial Display
    updateQuantityDisplay();

})();

</script>


<?php include __DIR__ . '/Includes/footer.php'; ?>
