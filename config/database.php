<?php
// Konfigurasi mendukung dua lingkungan:
// 1) XAMPP lokal: memakai nilai default di bawah.
// 2) Vercel/hosting: isi Environment Variables DB_HOST, DB_PORT,
//    DB_NAME, DB_USER, dan DB_PASS pada dashboard hosting.
//    Opsional untuk MySQL online yang mewajibkan SSL (mis. Aiven / TiDB Cloud):
//    - DB_SSL=true
//    - DB_SSL_CA=/path/ca.pem atau isi teks PEM sertifikat CA (opsional)
//    - DB_SSL_VERIFY=false (opsional, jika memakai self-signed tanpa CA)
if (!function_exists('samsat_env')) {
    function samsat_env(string $key, string $default = '', bool $allowEmpty = false): string {
        $val = getenv($key);
        if ($val !== false && ($allowEmpty || $val !== '')) {
            return $val;
        }
        if (array_key_exists($key, $_ENV) && ($allowEmpty || $_ENV[$key] !== '')) {
            return (string)$_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER) && ($allowEmpty || $_SERVER[$key] !== '')) {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

$host = samsat_env('DB_HOST', 'localhost');
$db   = samsat_env('DB_NAME', 'samsat_db');
$user = samsat_env('DB_USER', 'root');
$pass = samsat_env('DB_PASS', '', true);
$port = samsat_env('DB_PORT', '3306');
$charset = 'utf8mb4';
$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$ssl = strtolower(samsat_env('DB_SSL', 'false'));
if (in_array($ssl, ['1', 'true', 'yes', 'on'], true)) {
    $attrSslCa = defined('Pdo\\Mysql::ATTR_SSL_CA') ? constant('Pdo\\Mysql::ATTR_SSL_CA') : PDO::MYSQL_ATTR_SSL_CA;
    $attrSslVerify = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') ? constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
    $sslCa = trim(samsat_env('DB_SSL_CA', ''));
    if ($sslCa !== '') {
        if (str_contains($sslCa, 'BEGIN CERTIFICATE')) {
            $caFile = sys_get_temp_dir() . '/samsat-db-ca.pem';
            $pem = str_replace('\\n', "\n", $sslCa);
            if (!is_file($caFile) || file_get_contents($caFile) !== $pem) {
                file_put_contents($caFile, $pem);
            }
            $options[$attrSslCa] = $caFile;
        } else {
            $options[$attrSslCa] = $sslCa;
        }
    } elseif (is_file('/etc/ssl/certs/ca-certificates.crt')) {
        $options[$attrSslCa] = '/etc/ssl/certs/ca-certificates.crt';
    }
    $sslVerify = strtolower(samsat_env('DB_SSL_VERIFY', 'true'));
    if (in_array($sslVerify, ['0', 'false', 'no', 'off'], true)) {
        $options[$attrSslVerify] = false;
    }
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Database connection failed: ' . $e->getMessage());
    exit('Koneksi database gagal. Periksa pengaturan DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS.');
}
