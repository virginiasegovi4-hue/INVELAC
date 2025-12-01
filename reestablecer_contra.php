<?php
include("conexion.php");

$usuarios = [
    ['admin', 'Administrador Principal', 'admin'],
    ['vendedor1', 'Juan Pérez', 'vendedor'],
    ['vendedor2', 'María García', 'vendedor']
];

foreach ($usuarios as $user) {
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO usuarios (usuario, password, nombre, rol) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            password = VALUES(password),
            nombre = VALUES(nombre),
            rol = VALUES(rol)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $user[0], $password_hash, $user[1], $user[2]);
    
    if ($stmt->execute()) {
        echo "Usuario {$user[0]} actualizado correctamente<br>";
    } else {
        echo "Error con usuario {$user[0]}: " . $conn->error . "<br>";
    }
    
    $stmt->close();
}

echo "¡Contraseñas reseteadas! Ahora usa: admin123";
?>