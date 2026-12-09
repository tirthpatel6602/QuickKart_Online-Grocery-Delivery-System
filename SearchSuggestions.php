
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/Includes/db.php';

// Get search keyword
$search = trim($_GET['q'] ?? '');

// Normalize spaces, underscores and hyphens
$normalizedSearch = preg_replace('/[\s_-]+/u', ' ', $search);
$normalizedSearch = trim($normalizedSearch);

// Minimum 2 characters
if (mb_strlen($normalizedSearch, 'UTF-8') < 2) {
    echo json_encode([
        'success' => true,
        'suggestions' => []
    ]);
    exit;
}

// Limit search length
$normalizedSearch = mb_substr($normalizedSearch, 0, 100, 'UTF-8');

// Prepare search terms
$searchTerm = '%' . $normalizedSearch . '%';

if (preg_match('/s$/i', $normalizedSearch)) {
    $categoryAlternative = substr($normalizedSearch, 0, -1);
} else {
    $categoryAlternative = $normalizedSearch . 's';
}

$categorySearchTerm = '%' . $normalizedSearch . '%';
$categoryAlternativeTerm = '%' . $categoryAlternative . '%';

// Search products from database
$sql = "
    SELECT ProductID, Name, Category
    FROM Products
    WHERE
        Name LIKE ?
        OR REPLACE(REPLACE(Category, '_', ' '), '-', ' ') LIKE ?
        OR REPLACE(REPLACE(Category, '_', ' '), '-', ' ') LIKE ?
        OR Description LIKE ?
    ORDER BY
        CASE
            WHEN Name LIKE ? THEN 0
            ELSE 1
        END,
        ProductID DESC
    LIMIT 6
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'suggestions' => []
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "sssss",
    $searchTerm,
    $categorySearchTerm,
    $categoryAlternativeTerm,
    $searchTerm,
    $searchTerm
);

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => false,
        'suggestions' => []
    ]);
    mysqli_stmt_close($stmt);
    exit;
}

$result = mysqli_stmt_get_result($stmt);

$suggestions = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $suggestions[] = [
            'id' => (int) $row['ProductID'],
            'name' => $row['Name'],
            'category' => $row['Category']
        ];
    }
}

// Close database statement
mysqli_stmt_close($stmt);

// Return JSON response
echo json_encode([
    'success' => true,
    'suggestions' => $suggestions
], JSON_UNESCAPED_UNICODE);
?>
