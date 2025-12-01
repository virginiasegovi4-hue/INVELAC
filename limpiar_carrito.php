<?php
session_start();

// Limpiar el carrito
unset($_SESSION['carrito']);

// Redirigir al índice con mensaje de confirmación
$_SESSION['notificacion'] = [
    'tipo' => 'exito',
    'mensaje' => '🛒 Carrito limpiado correctamente.'
];

header("Location: index.php");
?>