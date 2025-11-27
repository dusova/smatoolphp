<?php
$dataFile = 'data.json';

if (file_exists($dataFile)) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="data.json"');
    header('Content-Length: ' . filesize($dataFile));
    readfile($dataFile);
} else {
    header('HTTP/1.0 404 Not Found');
    echo 'Dosya bulunamadı';
}
?> Veri okuma
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (file_exists($dataFile)) {
        $data = file_get_contents($dataFile);
        echo $data;
    } else {
        // Dosya yoksa boş array döndür
        echo '[]';
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>