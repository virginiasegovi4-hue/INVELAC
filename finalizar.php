<?php
session_start();
include("conexion.php");
include("verificar_sesion.php");

if (!empty($_SESSION['carrito'])) {
    // Iniciar transacción para asegurar la integridad de los datos
    $conn->begin_transaction();
    
    try {
        $total = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $total += $item['subtotal'];
        }

        // Insertar venta con usuario_id
        $usuario_id = $_SESSION['usuario']['id'];
        $stmt = $conn->prepare("INSERT INTO ventas (total, usuario_id, fecha) VALUES (?, ?, NOW())");
        $stmt->bind_param("di", $total, $usuario_id);
        $stmt->execute();
        $venta_id = $conn->insert_id;
        $stmt->close();

        // Insertar detalles de venta y actualizar stock
        foreach ($_SESSION['carrito'] as $item) {
            // Obtener ID del producto
            $stmt = $conn->prepare("SELECT id, stock FROM productos WHERE codigo_barras = ?");
            $stmt->bind_param("s", $item['codigo']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $producto = $result->fetch_assoc();
                $producto_id = $producto['id'];
                $stock_actual = $producto['stock'];
                $cantidad = $item['cantidad'];
                $subtotal = $item['subtotal'];
                
                // Verificar stock suficiente
                if ($stock_actual < $cantidad) {
                    throw new Exception("Stock insuficiente para: " . $item['nombre']);
                }
                
                // Insertar detalle de venta
                $stmt2 = $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, subtotal) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("iiid", $venta_id, $producto_id, $cantidad, $subtotal);
                $stmt2->execute();
                $stmt2->close();
                
                // Actualizar stock
                $stmt3 = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $stmt3->bind_param("ii", $cantidad, $producto_id);
                $stmt3->execute();
                $stmt3->close();
            }
            $stmt->close();
        }

        // Confirmar transacción
        $conn->commit();
        
        // Guardar el ID de venta para mostrar en la notificación
        $_SESSION['notificacion'] = [
            'tipo' => 'exito',
            'mensaje' => "✅ Venta #$venta_id guardada correctamente. Total: $" . number_format($total, 2)
        ];
        
        // Limpiar carrito
        unset($_SESSION['carrito']);
        
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conn->rollback();
        $_SESSION['notificacion'] = [
            'tipo' => 'error',
            'mensaje' => '❌ Error al procesar la venta: ' . $e->getMessage()
        ];
    }
} else {
    $_SESSION['notificacion'] = [
        'tipo' => 'error',
        'mensaje' => '⚠️ No hay productos en el carrito.'
    ];
}

header("Location: index.php");
?>