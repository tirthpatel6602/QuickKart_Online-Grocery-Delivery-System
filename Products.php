
<?php
session_start();

include 'Includes/db.php';

// Get current cart.
$cart = $_SESSION['cart'] ?? [];

// Get and preserve search keyword.
$search = trim($_GET['search'] ?? '');
$normalizedSearch = preg_replace('/[\s_-]+/u', ' ', $search);
$normalizedSearch = trim($normalizedSearch);

$hasSearch = ($search !== '' && $normalizedSearch !== '');

$result = false;
$stmt = null;

// Dynamic Product Search.
if ($hasSearch) {

    $searchTerm = '%' . $normalizedSearch . '%';

    // Category matching: cold drinks, cold_drinks, cold drink.
    $categorySearch = $normalizedSearch;

    if (preg_match('/s$/i', $categorySearch)) {
        $categoryAlternative = substr($categorySearch, 0, -1);
    } else {
        $categoryAlternative = $categorySearch . 's';
    }

    $categorySearchTerm = '%' . $categorySearch . '%';
    $categoryAlternativeTerm = '%' . $categoryAlternative . '%';

    $sql = "
        SELECT *
        FROM Products
        WHERE Name LIKE ?
           OR REPLACE(
                REPLACE(Category, '_', ' '),
                '-',
                ' '
           ) LIKE ?
           OR REPLACE(
                REPLACE(Category, '_', ' '),
                '-',
                ' '
           ) LIKE ?
           OR Description LIKE ?
        ORDER BY ProductID DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "ssss",
            $searchTerm,
            $categorySearchTerm,
            $categoryAlternativeTerm,
            $searchTerm
        );

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
        }
    }

} else {

    // Show all products when no search is applied.
    $query = "SELECT * FROM Products ORDER BY ProductID DESC";
    $result = mysqli_query($conn, $query);
}


// Convert database image path into browser URL.
function getProductImageUrl($image)
{
    $image = trim((string) $image);

    if ($image === '') {
        return '';
    }

    $image = str_replace('\\', '/', $image);

    $image = preg_replace(
        '#^C:/xampp/htdocs/QuickKart/?#i',
        '',
        $image
    );

    if (preg_match('#^/?QuickKart/#i', $image)) {
        $image = preg_replace('#^/?QuickKart/#i', '', $image);
    }

    $image = ltrim($image, '/');

    if (preg_match('#^[a-z]:/#i', $image)) {
        return '';
    }

    $parts = explode('/', $image);
    $parts = array_map('rawurlencode', $parts);

    return '/QuickKart/' . implode('/', $parts);
}


// Cart summary.
$cartCount = 0;
$cartTotal = 0;

foreach ($cart as $item) {

    $qty = (int) ($item['quantity'] ?? 0);
    $price = (float) ($item['price'] ?? 0);

    $cartCount += $qty;
    $cartTotal += $qty * $price;
}
?>

<?php include 'Includes/header.php'; ?>

<link rel="stylesheet" href="/QuickKart/CSS/Products.css?v=3">

<section class="products-page">

    <div class="products-header">

        <h1>
            <?php if ($hasSearch) { ?>

                Search Results for
                "<?php echo htmlspecialchars(
                    $search,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"

            <?php } else { ?>

                All Products

            <?php } ?>
        </h1>

        <p>
            Fresh groceries delivered to your doorstep in 10 minutes.
        </p>

    </div>


    <div class="products-container">

        <?php if ($result && mysqli_num_rows($result) > 0) { ?>

            <?php while ($product = mysqli_fetch_assoc($result)) { ?>

                <?php

                $imageUrl = getProductImageUrl(
                    $product['Image'] ?? ''
                );

                $productName = htmlspecialchars(
                    (string) ($product['Name'] ?? 'Product'),
                    ENT_QUOTES,
                    'UTF-8'
                );

                $productId = (int) ($product['ProductID'] ?? 0);

                $stock = max(
                    0,
                    (int) ($product['Stock'] ?? 0)
                );

                $quantity = (int) (
                    $cart[$productId]['quantity'] ?? 0
                );

                $quantity = min($quantity, $stock);

                $detailsUrl = '/QuickKart/ProductDetails.php?id=' . $productId;

                ?>

                <div class="product-card">

                    <!-- Product Image: Click to open details -->
                    <div class="product-image">

                        <a
                            href="<?php echo htmlspecialchars($detailsUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            style="display:block; width:100%; height:100%;"
                            aria-label="View details of <?php echo $productName; ?>"
                        >

                            <?php if ($imageUrl !== '') { ?>

                                <img
                                    src="<?php echo htmlspecialchars(
                                        $imageUrl,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    alt="<?php echo $productName; ?>"
                                    loading="lazy"
                                    onerror="this.hidden=true; this.closest('.product-image').querySelector('.no-image').style.display='flex';"
                                >

                                <div
                                    class="no-image"
                                    style="display:none;"
                                >
                                    Image Not Available
                                </div>

                            <?php } else { ?>

                                <div class="no-image">
                                    No Image Available
                                </div>

                            <?php } ?>

                        </a>

                    </div>


                    <div class="product-info">

                        <span class="product-category">

                            <?php
                            echo htmlspecialchars(
                                (string) ($product['Category'] ?? ''),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                        </span>


                        <!-- Product Name: Click to open details -->
                        <h2>
                            <a
                                href="<?php echo htmlspecialchars($detailsUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                style="color:inherit; text-decoration:none;"
                            >
                                <?php echo $productName; ?>
                            </a>
                        </h2>


                        <p class="product-price">
                            ₹<?php
                            echo number_format(
                                (float) ($product['Price'] ?? 0),
                                2
                            );
                            ?>
                        </p>


                        <?php if ($stock > 0) { ?>

                            <p class="stock">
                                In Stock
                            </p>


                            <div
                                class="product-cart-control"
                                data-product-id="<?php echo $productId; ?>"
                                data-stock="<?php echo $stock; ?>"
                            >

                                <button
                                    type="button"
                                    class="add-button"
                                    <?php echo $quantity > 0 ? 'hidden' : ''; ?>
                                    onclick="updateCart(this, 1)"
                                >
                                    ADD
                                </button>


                                <div
                                    class="quantity-control"
                                    <?php echo $quantity < 1 ? 'hidden' : ''; ?>
                                >

                                    <button
                                        type="button"
                                        aria-label="Decrease quantity"
                                        onclick="updateCart(this, -1)"
                                    >
                                        −
                                    </button>


                                    <span class="quantity-value">
                                        <?php echo $quantity; ?>
                                    </span>


                                    <button
                                        type="button"
                                        aria-label="Increase quantity"
                                        onclick="updateCart(this, 1)"
                                    >
                                        +
                                    </button>

                                </div>


                                <p
                                    class="cart-error"
                                    role="status"
                                ></p>

                            </div>

                        <?php } else { ?>

                            <p class="out-of-stock">
                                Out of Stock
                            </p>

                        <?php } ?>

                    </div>

                </div>

            <?php } ?>


        <?php } else { ?>

            <div class="no-search-results">

                <div class="no-results-icon">
                    🔍
                </div>


                <?php if ($hasSearch) { ?>

                    <h2>
                        No Products Found!
                    </h2>

                    <p>
                        Sorry, we couldn't find any products matching

                        <strong>
                            "<?php echo htmlspecialchars(
                                $search,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        </strong>
                    </p>

                    <span>
                        Try searching with a different product name or category.
                    </span>

                <?php } else { ?>

                    <h2>
                        No Products Available!
                    </h2>

                    <p>
                        There are currently no products available.
                    </p>

                    <span>
                        Please check again later.
                    </span>

                <?php } ?>


                <a
                    href="/QuickKart/Products.php"
                    class="clear-search-btn"
                >
                    View All Products
                </a>

            </div>

        <?php } ?>

    </div>

</section>


<!-- Fixed ORDER NOW Bar -->
<div class="fixed-order-bar">

    <div class="fixed-order-summary">

        <span class="fixed-cart-count" data-cart-count>
            <?php echo $cartCount; ?>
            <?php echo $cartCount === 1 ? 'item' : 'items'; ?>
        </span>


        <strong class="fixed-cart-total" data-cart-total>
            ₹<?php echo number_format($cartTotal, 2); ?>
        </strong>

    </div>


    <button
        type="button"
        class="fixed-order-btn"
        id="fixedOrderButton"
        onclick="orderNow()"
        <?php echo $cartCount < 1 ? 'disabled' : ''; ?>
    >
        ORDER NOW <span aria-hidden="true">→</span>
    </button>

</div>


<script>

// Update the cart for an individual product.
async function updateCart(button, change) {

    const control = button.closest('.product-cart-control');

    if (!control || control.classList.contains('is-loading')) {
        return;
    }

    const productId = control.dataset.productId;
    const stock = parseInt(control.dataset.stock, 10);

    const quantityElement = control.querySelector('.quantity-value');
    const addButton = control.querySelector('.add-button');
    const quantityControl = control.querySelector('.quantity-control');
    const errorElement = control.querySelector('.cart-error');

    const currentQuantity =
        parseInt(quantityElement.textContent, 10) || 0;

    const newQuantity = currentQuantity === 0
        ? 1
        : currentQuantity + change;


    if (newQuantity > stock) {
        errorElement.textContent = 'Available stock: ' + stock;
        return;
    }

    if (newQuantity < 0) {
        return;
    }

    errorElement.textContent = '';
    control.classList.add('is-loading');


    try {

        const formData = new FormData();

        formData.append('product_id', productId);
        formData.append('quantity', newQuantity);


        const response = await fetch('CartAction.php', {
            method: 'POST',
            body: formData
        });


        const data = await response.json();


        if (!response.ok || !data.success) {

            errorElement.textContent =
                data.message || 'Unable to update cart.';

            if (typeof data.quantity === 'number') {

                quantityElement.textContent = data.quantity;

                addButton.hidden = data.quantity > 0;

                quantityControl.hidden = data.quantity === 0;

            }

            return;
        }


        // Update product quantity controls.
        quantityElement.textContent = data.quantity;

        addButton.hidden = data.quantity > 0;

        quantityControl.hidden = data.quantity === 0;


        // Update cart count.
        document.querySelectorAll('[data-cart-count]')
            .forEach(element => {

                if (element.classList.contains('fixed-cart-count')) {

                    element.textContent =
                        data.cart_count +
                        (data.cart_count === 1 ? ' item' : ' items');

                } else {

                    element.textContent = data.cart_count;

                }

            });


        // Update cart total.
        document.querySelectorAll('[data-cart-total]')
            .forEach(element => {

                element.textContent =
                    '₹' + Number(data.cart_total).toFixed(2);

            });


        // Enable or disable ORDER NOW button.
        const orderButton =
            document.getElementById('fixedOrderButton');

        if (orderButton) {

            orderButton.disabled =
                Number(data.cart_count) < 1;

        }


    } catch (error) {

        errorElement.textContent =
            'Connection error. Please try again.';

    } finally {

        control.classList.remove('is-loading');

    }

}


// Fixed ORDER NOW button.
function orderNow() {

    const button =
        document.getElementById('fixedOrderButton');

    if (!button || button.disabled) {
        return;
    }

    window.location.href = 'checkout.php';

}

</script>


<?php include 'Includes/footer.php'; ?>
