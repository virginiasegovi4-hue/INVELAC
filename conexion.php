<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "sistema_ventas";

// Crear conexión
$conn = new mysqli($host, $user, $pass, $db);

// Verificar conexión
if ($conn->connect_error) {
    error_log("Error de conexión a la base de datos: " . $conn->connect_error);
    die("Error de conexión a la base de datos. Por favor, contacte al administrador.");
}

// Configurar charset
$conn->set_charset("utf8mb4");

// Función para sanitizar datos
function limpiarDatos($conn, $data) {
    return $conn->real_escape_string(trim($data));
}
?>