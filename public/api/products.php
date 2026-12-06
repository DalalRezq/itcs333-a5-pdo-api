<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

// GET - List all products
if ($method === 'GET' && !isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id ASC");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode($products);
    exit;
}

// GET - Single product
if ($method === 'GET' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        http_response_code(200);
        echo json_encode($product);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }

    exit;
}

// POST - Create a new product
if ($method === 'POST') {

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        $input = [];
    }

    $name = $input['name'] ?? '';
    $price = $input['price'] ?? null;
    $stock = array_key_exists('stock', $input) ? $input['stock'] : 0;

    $errors = [];

    // Validate name
    if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be between 1 and 100 characters';
    }

    // Validate price
    if ((!is_int($price) && !is_float($price)) || !is_finite($price) || $price < 0) {
        $errors['price'] = 'Price must be a non-negative number';
    }

    // Validate stock
    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }

    // Return validation errors
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);
        exit;
    }

    // Insert the new product
    $stmt = $pdo->prepare(
        "INSERT INTO products (name, price, stock) VALUES (?, ?, ?)"
    );

    $stmt->execute([trim($name), $price, $stock]);

    $newId = $pdo->lastInsertId();

    // Retrieve the new product
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$newId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(201);
    echo json_encode($product);
    exit;
}

// PUT - Update a product
if ($method === 'PUT') {

    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        $input = [];
    }

    $name = $input['name'] ?? '';
    $price = $input['price'] ?? null;
    $stock = array_key_exists('stock', $input) ? $input['stock'] : 0;

    $errors = [];

    if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be between 1 and 100 characters';
    }

    if ((!is_int($price) && !is_float($price)) || !is_finite($price) || $price < 0) {
        $errors['price'] = 'Price must be a non-negative number';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?"
    );

    $stmt->execute([trim($name), $price, $stock, $id]);

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode($product);
    exit;
}

// DELETE - Delete a product
if ($method === 'DELETE') {

    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    http_response_code(200);
    echo json_encode(['deleted' => true]);
    exit;
}

http_response_code(501);
echo json_encode(['error' => 'not implemented']);
