<?php
/**
 * Script de prueba: Buscar contacto por email en HubSpot
 * Ejecuta en CLI: php test_contact.php
 * O en navegador: http://localhost/test_contact.php
 */

// =========================
// CONFIG
// =========================
const BARRIER_TOKEN = "YOUR_BARIER_TOKEN"; // <-- tu token

// =========================
// Helper HTTP
// =========================
function hs_request($method, $endpoint, $body = null)
{
    $url = "https://api.hubapi.com" . $endpoint;
    $ch = curl_init($url);

    $headers = [
        "Authorization: " . BARRIER_TOKEN,
        "Content-Type: application/json"
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers
    ]);

    if (!is_null($body)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($resp === false) {
        throw new Exception("cURL error: " . curl_error($ch));
    }

    curl_close($ch);

    return [$http, json_decode($resp, true), $resp];
}

// =========================
// TEST
// =========================
$email = "TEST_EMAIL"; //Your test email from search
$contactId = null;

if (!empty($email)) {
    // Construir query de búsqueda
    $search = [
        "filterGroups" => [
            [
                "filters" => [
                    [
                        "propertyName" => "email",
                        "operator" => "EQ",
                        "value" => $email
                    ]
                ]
            ]
        ],
        "properties" => ["firstname", "lastname", "phone", "email"],
        "limit" => 1
    ];

    echo "<h2>🔍 Query enviada a HubSpot:</h2><pre>";
    echo json_encode($search, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    echo "</pre>";

    // Ejecutar request
    list($http, $resp, $raw) = hs_request("POST", "/crm/v3/objects/contacts/search", $search);

    echo "<h2>📡 HTTP Code:</h2><pre>$http</pre>";

    echo "<h2>📩 Respuesta RAW (JSON):</h2><pre>";
    echo htmlspecialchars($raw);
    echo "</pre>";

    echo "<h2>📦 Respuesta Parseada:</h2><pre>";
    print_r($resp);
    echo "</pre>";

    // Si encontró contacto, mostrar ID
    if ($http === 200 && !empty($resp['results'])) {
        $contactId = $resp['results'][0]['id'];
        echo "<h2>✅ Contacto encontrado:</h2><pre>ID: $contactId</pre>";
    } else {
        echo "<h2>⚠️ No se encontró contacto con el email $email</h2>";
    }
}
