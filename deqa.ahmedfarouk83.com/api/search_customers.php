<?php
// /api/search_customers.php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/connect.php';

$term = $_GET['term'] ?? '';
$searchTerm = "%{$term}%";

try {
    // إذا كان البحث فارغًا، اعرض كل العملاء، وإلا فقم بالتصفية
    if (empty($term)) {
        $stmt = $pdo->prepare(
            "SELECT id, name, phone, car_plate FROM customers ORDER BY name ASC LIMIT 20" // نضع حدًا للنتائج لتجنب البطء
        );
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, name, phone, car_plate FROM customers 
             WHERE name LIKE ? OR phone LIKE ? OR car_plate LIKE ? 
             ORDER BY name ASC LIMIT 10"
        );
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($customers);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database query failed']);
}