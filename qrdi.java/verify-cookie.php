<?php
// Verificación cruzada: descifra la cookie de sesión generada por Java
// exactamente como lo haría Illuminate\Encryption\Encrypter de Laravel.
// Uso: php verify-cookie.php <APP_KEY> <cookie_value>

[$script, $appKey, $cookie] = $argv;

$key = str_starts_with($appKey, 'base64:') ? base64_decode(substr($appKey, 7)) : $appKey;

$payload = json_decode(base64_decode(urldecode($cookie)), true);
if (!$payload || !isset($payload['iv'], $payload['value'], $payload['mac'])) {
    fwrite(STDERR, "FALLO: payload JSON inválido\n");
    exit(1);
}

$mac = hash_hmac('sha256', $payload['iv'] . $payload['value'], $key);
if (!hash_equals($mac, $payload['mac'])) {
    fwrite(STDERR, "FALLO: MAC no coincide\n");
    exit(1);
}

$decrypted = openssl_decrypt($payload['value'], 'aes-256-cbc', $key, 0, base64_decode($payload['iv']));
if ($decrypted === false) {
    fwrite(STDERR, "FALLO: openssl_decrypt\n");
    exit(1);
}

$sessionId = unserialize($decrypted);
echo "OK - session_id descifrado por PHP: {$sessionId}\n";
