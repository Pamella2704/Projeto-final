<?php
$host   = "localhost";
$user   = "root";
$pass   = "";                  
$dbname = "catalogo_jogos";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    error_log("Falha na conexão com o banco: " . $conn->connect_error);
    die("Erro ao conectar com o banco de dados. Verifique as configurações em db.php.");
}

$conn->set_charset("utf8mb4");