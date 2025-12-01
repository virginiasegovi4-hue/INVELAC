<?php
session_start();
include("conexion.php");

// Verificar sesión manualmente
if (!isset($_SESSION['usuario'])) {
    echo '<div class="empty-state" style="padding: 20px;">';
    echo '<i class="fas fa-exclamation-triangle"></i>';
    echo '<h3>Acceso denegado</h3>';
    echo '<p>Debe iniciar sesión para ver esta información</p>';
    echo '</div>';
    exit();
}

if (isset($_GET['venta_id'])) {
    $venta_id = intval($_GET['venta_id']);
    
    // Obtener información general de la venta
    $sql_venta = "SELECT v.*, u.nombre as vendedor_nombre, u.usuario as vendedor_usuario
                  FROM ventas v 
                  LEFT JOIN usuarios u ON v.usuario_id = u.id 
                  WHERE v.id = ?";
    $stmt_venta = $conn->prepare($sql_venta);
    
    if ($stmt_venta) {
        $stmt_venta->bind_param("i", $venta_id);
        $stmt_venta->execute();
        $result_venta = $stmt_venta->get_result();
        $venta = $result_venta->fetch_assoc();
        
        if ($venta) {
            // Obtener detalles de la venta
            $sql_detalles = "SELECT dv.*, p.nombre as producto_nombre, p.codigo_barras, p.precio as precio_unitario
                             FROM detalle_ventas dv 
                             JOIN productos p ON dv.producto_id = p.id 
                             WHERE dv.venta_id = ?";
            $stmt_detalles = $conn->prepare($sql_detalles);
            
            if ($stmt_detalles) {
                $stmt_detalles->bind_param("i", $venta_id);
                $stmt_detalles->execute();
                $result_detalles = $stmt_detalles->get_result();
                
                echo '<div class="venta-info">';
                echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">';
                echo '<div><strong>ID Venta:</strong> #' . $venta['id'] . '</div>';
                echo '<div><strong>Fecha:</strong> ' . date('d/m/Y', strtotime($venta['fecha'])) . '</div>';
                echo '<div><strong>Hora:</strong> ' . date('H:i', strtotime($venta['fecha'])) . '</div>';
                echo '<div><strong>Vendedor:</strong> ' . ($venta['vendedor_nombre'] ?: 'N/A') . ' (@' . ($venta['vendedor_usuario'] ?: 'N/A') . ')</div>';
                echo '</div>';
                
                echo '<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">';
                echo '<h3 style="margin-bottom: 10px; color: #2c3e50;">Resumen de Venta</h3>';
                echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">';
                echo '<div><strong>Total Venta:</strong> $' . number_format($venta['total'], 2) . '</div>';
                echo '</div>';
                echo '</div>';
                
                if ($result_detalles->num_rows > 0) {
                    echo '<h3 style="margin-bottom: 15px; color: #2c3e50;">Productos Vendidos</h3>';
                    echo '<div style="overflow-x: auto;">';
                    echo '<table style="width: 100%; border-collapse: collapse;">';
                    echo '<thead>';
                    echo '<tr style="background-color: #2c3e50; color: white;">';
                    echo '<th style="padding: 10px; text-align: left;">Producto</th>';
                    echo '<th style="padding: 10px; text-align: left;">Código</th>';
                    echo '<th style="padding: 10px; text-align: center;">Cantidad</th>';
                    echo '<th style="padding: 10px; text-align: right;">Precio Unit.</th>';
                    echo '<th style="padding: 10px; text-align: right;">Subtotal</th>';
                    echo '</tr>';
                    echo '</thead>';
                    echo '<tbody>';
                    
                    $total_productos = 0;
                    while ($detalle = $result_detalles->fetch_assoc()) {
                        $total_productos += $detalle['cantidad'];
                        echo '<tr style="border-bottom: 1px solid #ecf0f1;">';
                        echo '<td style="padding: 10px;">' . $detalle['producto_nombre'] . '</td>';
                        echo '<td style="padding: 10px;"><code>' . $detalle['codigo_barras'] . '</code></td>';
                        echo '<td style="padding: 10px; text-align: center;">' . $detalle['cantidad'] . '</td>';
                        echo '<td style="padding: 10px; text-align: right;">$' . number_format($detalle['precio_unitario'], 2) . '</td>';
                        echo '<td style="padding: 10px; text-align: right;">$' . number_format($detalle['subtotal'], 2) . '</td>';
                        echo '</tr>';
                    }
                    
                    echo '</tbody>';
                    echo '</table>';
                    echo '</div>';
                    
                    echo '<div style="margin-top: 20px; padding: 15px; background: #2c3e50; color: white; border-radius: 8px; text-align: center;">';
                    echo '<strong>Total de Productos Vendidos: ' . $total_productos . ' unidades</strong>';
                    echo '</div>';
                } else {
                    echo '<div style="text-align: center; padding: 40px 20px; color: #95a5a6;">';
                    echo '<i class="fas fa-exclamation-circle" style="font-size: 3rem; margin-bottom: 15px;"></i>';
                    echo '<p>No se encontraron detalles para esta venta</p>';
                    echo '</div>';
                }
                
                echo '</div>';
                
                $stmt_detalles->close();
            } else {
                echo '<div style="text-align: center; padding: 40px 20px; color: #95a5a6;">';
                echo '<i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 15px;"></i>';
                echo '<p>Error en la consulta de detalles</p>';
                echo '</div>';
            }
        } else {
            echo '<div style="text-align: center; padding: 40px 20px; color: #95a5a6;">';
            echo '<i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 15px;"></i>';
            echo '<h3>Venta no encontrada</h3>';
            echo '<p>La venta solicitada no existe en el sistema</p>';
            echo '</div>';
        }
        
        $stmt_venta->close();
    } else {
        echo '<div style="text-align: center; padding: 40px 20px; color: #95a5a6;">';
        echo '<i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 15px;"></i>';
        echo '<p>Error en la consulta de venta</p>';
        echo '</div>';
    }
} else {
    echo '<div style="text-align: center; padding: 40px 20px; color: #95a5a6;">';
    echo '<i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 15px;"></i>';
    echo '<h3>Parámetro inválido</h3>';
    echo '<p>No se especificó el ID de la venta</p>';
    echo '</div>';
}
?>