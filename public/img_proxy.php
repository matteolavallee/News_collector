<?php
if (!isset($_GET['url']) || empty($_GET['url'])) {
    http_response_code(400);
    exit('URL manquante');
}

$url = $_GET['url'];

// Init cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Timeout 10s
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$data = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE); // Détermine le type MIME (type de fichier à envoyer : une vérification est faite pour connaitre l'extension de l'image)
curl_close($ch);

if ($data === false || $httpCode >= 400) {
    http_response_code(404);
    exit('Impossible de récupérer l\'image');
}

header('Content-Type: ' . ($type ?: 'image/jpeg'));
echo $data;