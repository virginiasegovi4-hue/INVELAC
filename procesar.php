<?php
session_start();
include("conexion.php");

$codigo = trim($_POST['codigo_barras']);

// Validar que el código no esté vacío
if (empty($codigo)) {
    $_SESSION['notificacion'] = [
        'tipo' => 'error',
        'mensaje' => '❌ El código de barras no puede estar vacío.'
    ];
    header("Location: index.php");
    exit();
}

// Buscar producto en la BD usando consulta preparada
$sql = "SELECT * FROM productos WHERE codigo_barras = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $codigo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $producto = $result->fetch_assoc();
    
    // Verificar stock disponible
    if ($producto['stock'] <= 0) {
        $_SESSION['notificacion'] = [
            'tipo' => 'error',
            'mensaje' => '❌ Producto sin stock disponible.'
        ];
        $stmt->close();
        header("Location: index.php");
        exit();
    }

    $encontrado = false;
    foreach ($_SESSION['carrito'] as &$item) {
        if ($item['codigo'] == $codigo) {
            // Verificar si al aumentar la cantidad no supera el stock
            if (($item['cantidad'] + 1) > $producto['stock']) {
                $_SESSION['notificacion'] = [
                    'tipo' => 'error',
                    'mensaje' => '❌ No hay suficiente stock disponible.'
                ];
                $stmt->close();
                header("Location: index.php");
                exit();
            }
            
            $item['cantidad']++;
            $item['subtotal'] = $item['cantidad'] * $item['precio'];
            $encontrado = true;
            break;
        }
    }

    if (!$encontrado) {
        $_SESSION['carrito'][] = [
            'codigo' => $producto['codigo_barras'],
            'nombre' => $producto['nombre'],
            'precio' => $producto['precio'],
            'cantidad' => 1,
            'subtotal' => $producto['precio']
        ];
    }
    
    $_SESSION['notificacion'] = [
        'tipo' => 'exito',
        'mensaje' => '✅ Producto agregado correctamente.'
    ];
} else {
    $_SESSION['notificacion'] = [
        'tipo' => 'error',
        'mensaje' => '❌ Producto no encontrado en la base de datos.'
    ];
}

$stmt->close();
header("Location: index.php");
?>