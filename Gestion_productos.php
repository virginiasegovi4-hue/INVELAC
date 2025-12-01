<?php
session_start();
include("conexion.php");

// Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Variables
$error = '';
$exito = '';
$producto_editar = null;

// Procesar descarga de productos en CSV
if (isset($_GET['descargar']) && $_GET['descargar'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=productos_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // Encabezados del CSV
    fputcsv($output, array('ID', 'Código de Barras', 'Nombre', 'Precio Compra', 'Precio Venta', 'Stock', 'Proveedor', 'Fecha Registro'));

    // Obtener productos para CSV
    $productos_csv_sql = "SELECT * FROM productos ORDER BY nombre";
    $productos_csv_result = $conn->query($productos_csv_sql);

    while ($producto = $productos_csv_result->fetch_assoc()) {
        fputcsv($output, array(
            $producto['id'],
            $producto['codigo_barras'],
            $producto['nombre'],
            $producto['precio_compra'],
            $producto['precio'],
            $producto['stock'],
            $producto['proveedor'],
            $producto['fecha_registro'] ?? date('Y-m-d H:i:s')
        ));
    }
    fclose($output);
    exit();
}

// Procesar formulario de agregar producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_producto'])) {
    $codigo_barras = trim($_POST['codigo_barras']);
    $nombre = trim($_POST['nombre']);
    $precio_compra = floatval($_POST['precio_compra']);
    $precio_venta = floatval($_POST['precio_venta']);
    $stock = intval($_POST['stock']);
    $proveedor = trim($_POST['proveedor']);

    // Validaciones
    if (empty($codigo_barras) || empty($nombre)) {
        $error = "El código de barras y el nombre son obligatorios";
    } elseif ($precio_venta <= $precio_compra) {
        $error = "El precio de venta debe ser mayor al precio de compra";
    } else {
        // Verificar que el código de barras no exista
        $check_sql = "SELECT id FROM productos WHERE codigo_barras = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $codigo_barras);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = '❌ El código de barras ya existe en la base de datos.';
        } else {
            // Insertar nuevo producto
            $sql = "INSERT INTO productos (codigo_barras, nombre, precio_compra, precio, stock, proveedor) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssddss", $codigo_barras, $nombre, $precio_compra, $precio_venta, $stock, $proveedor);

            if ($stmt->execute()) {
                $exito = '✅ Producto agregado correctamente.';
                // Limpiar formulario
                $_POST = array();
            } else {
                $error = '❌ Error al agregar el producto: ' . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Procesar edición de producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar_producto'])) {
    $id = intval($_POST['id']);
    $codigo_barras = trim($_POST['codigo_barras']);
    $nombre = trim($_POST['nombre']);
    $precio_compra = floatval($_POST['precio_compra']);
    $precio_venta = floatval($_POST['precio_venta']);
    $stock = intval($_POST['stock']);
    $proveedor = trim($_POST['proveedor']);

    // Validaciones
    if (empty($codigo_barras) || empty($nombre)) {
        $error = "El código de barras y el nombre son obligatorios";
    } elseif ($precio_venta <= $precio_compra) {
        $error = "El precio de venta debe ser mayor al precio de compra";
    } else {
        // Verificar que el código de barras no exista en otro producto
        $check_sql = "SELECT id FROM productos WHERE codigo_barras = ? AND id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("si", $codigo_barras, $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = '❌ El código de barras ya existe en otro producto.';
        } else {
            // Actualizar producto
            $sql = "UPDATE productos SET codigo_barras = ?, nombre = ?, precio_compra = ?, precio = ?, stock = ?, proveedor = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssddssi", $codigo_barras, $nombre, $precio_compra, $precio_venta, $stock, $proveedor, $id);

            if ($stmt->execute()) {
                $exito = '✅ Producto actualizado correctamente.';
                // Redirigir para limpiar el formulario de edición
                header("Location: gestion_productos.php?exito=editado");
                exit();
            } else {
                $error = '❌ Error al actualizar el producto: ' . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Procesar eliminación de producto
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    
    // Verificar si el producto tiene ventas asociadas
    $check_ventas = "SELECT COUNT(*) as total FROM detalle_ventas WHERE producto_id = ?";
    $stmt_check = $conn->prepare($check_ventas);
    $stmt_check->bind_param("i", $id_eliminar);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $ventas_asociadas = $result_check->fetch_assoc()['total'];
    
    if ($ventas_asociadas > 0) {
        $error = '❌ No se puede eliminar el producto porque tiene ventas asociadas.';
    } else {
        // Eliminar producto
        $sql_eliminar = "DELETE FROM productos WHERE id = ?";
        $stmt_eliminar = $conn->prepare($sql_eliminar);
        $stmt_eliminar->bind_param("i", $id_eliminar);
        
        if ($stmt_eliminar->execute()) {
            $exito = '✅ Producto eliminado correctamente.';
        } else {
            $error = '❌ Error al eliminar el producto.';
        }
        $stmt_eliminar->close();
    }
    $stmt_check->close();
}

// Obtener producto para editar
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    $sql_editar = "SELECT * FROM productos WHERE id = ?";
    $stmt_editar = $conn->prepare($sql_editar);
    $stmt_editar->bind_param("i", $id_editar);
    $stmt_editar->execute();
    $result_editar = $stmt_editar->get_result();
    $producto_editar = $result_editar->fetch_assoc();
    $stmt_editar->close();
}

// Mostrar mensaje de éxito después de redirección
if (isset($_GET['exito']) && $_GET['exito'] == 'editado') {
    $exito = '✅ Producto actualizado correctamente.';
}

// Obtener lista de productos
$productos_sql = "SELECT * FROM productos ORDER BY nombre";
$productos_result = $conn->query($productos_sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - Sistema de Ventas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gray: #95a5a6;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8f9fa;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: var(--white);
            padding: 20px 0;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo i {
            font-size: 2.5rem;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 600;
        }

        .nav-links {
            display: flex;
            gap: 15px;
        }

        .nav-link {
            color: var(--white);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 20px;
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: var(--primary);
            border-bottom: 2px solid var(--light);
            padding-bottom: 10px;
        }

        .card-title i {
            font-size: 1.5rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--light);
            padding-bottom: 10px;
        }

        .card-header h2 {
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary);
        }

        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        input[type="text"]:focus, input[type="number"]:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-primary {
            background-color: var(--secondary);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-success {
            background-color: var(--success);
            color: var(--white);
        }

        .btn-success:hover {
            background-color: #219653;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-warning {
            background-color: var(--warning);
            color: var(--white);
        }

        .btn-warning:hover {
            background-color: #e67e22;
            transform: translateY(-2px);
        }

        .btn-danger {
            background-color: var(--accent);
            color: var(--white);
        }

        .btn-danger:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }

        .btn-info {
            background-color: #17a2b8;
            color: var(--white);
        }

        .btn-info:hover {
            background-color: #138496;
            transform: translateY(-2px);
        }

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light);
        }

        th {
            background-color: var(--primary);
            color: var(--white);
            font-weight: 600;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tr:hover {
            background-color: #e9ecef;
        }

        .stock-bajo {
            background-color: #fff3cd !important;
            color: #856404;
        }

        .acciones {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 8px 12px;
            font-size: 0.9rem;
        }

        .notification {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .notification.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .notification.exito {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }

        footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: var(--gray);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-boxes"></i>
                    <h1>Gestión de Inventario</h1>
                </div>
                <div class="nav-links">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-arrow-left"></i>
                        Volver a Ventas
                    </a>
                    <a href="cortes_ventas.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i>
                        Cortes de Ventas
                    </a>
                </div>
            </div>
        </header>

        <!-- Notificaciones -->
        <?php if ($error): ?>
            <div class="notification error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="notification exito">
                <i class="fas fa-check-circle"></i>
                <?php echo $exito; ?>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <!-- Formulario de Agregar/Editar -->
            <div class="left-column">
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas <?php echo $producto_editar ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                        <?php echo $producto_editar ? 'Editar Producto' : 'Agregar Nuevo Producto'; ?>
                    </h2>
                    <form method="POST" action="">
                        <?php if ($producto_editar): ?>
                            <input type="hidden" name="id" value="<?php echo $producto_editar['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="codigo_barras">Código de Barras *</label>
                            <input type="text" name="codigo_barras" id="codigo_barras" required 
                                   placeholder="Ej: 7501001234567"
                                   value="<?php echo $producto_editar ? $producto_editar['codigo_barras'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="nombre">Nombre del Producto *</label>
                            <input type="text" name="nombre" id="nombre" required 
                                   placeholder="Ej: Coca Cola 600ml"
                                   value="<?php echo $producto_editar ? $producto_editar['nombre'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="precio_compra">Precio de Compra *</label>
                            <input type="number" step="0.01" name="precio_compra" id="precio_compra" required 
                                   placeholder="0.00" min="0"
                                   value="<?php echo $producto_editar ? $producto_editar['precio_compra'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="precio_venta">Precio de Venta *</label>
                            <input type="number" step="0.01" name="precio_venta" id="precio_venta" required 
                                   placeholder="0.00" min="0"
                                   value="<?php echo $producto_editar ? $producto_editar['precio'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="stock">Stock Inicial *</label>
                            <input type="number" name="stock" id="stock" required 
                                   placeholder="0" min="0"
                                   value="<?php echo $producto_editar ? $producto_editar['stock'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="proveedor">Proveedor</label>
                            <input type="text" name="proveedor" id="proveedor" 
                                   placeholder="Nombre del proveedor"
                                   value="<?php echo $producto_editar ? $producto_editar['proveedor'] : ''; ?>">
                        </div>

                        <?php if ($producto_editar): ?>
                            <button type="submit" name="editar_producto" class="btn btn-success btn-block">
                                <i class="fas fa-save"></i>
                                Guardar Cambios
                            </button>
                            <a href="gestion_productos.php" class="btn btn-primary btn-block" style="margin-top: 10px;">
                                <i class="fas fa-times"></i>
                                Cancelar Edición
                            </a>
                        <?php else: ?>
                            <button type="submit" name="agregar_producto" class="btn btn-primary btn-block">
                                <i class="fas fa-save"></i>
                                Guardar Producto
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Lista de Productos -->
            <div class="right-column">
                <div class="card">
                    <div class="card-header">
                        <h2>
                            <i class="fas fa-list"></i>
                            Lista de Productos (<?php echo $productos_result->num_rows; ?>)
                        </h2>
                        <a href="?descargar=csv" class="btn btn-success">
                            <i class="fas fa-download"></i>
                            Descargar CSV
                        </a>
                    </div>
                    
                    <?php if ($productos_result->num_rows > 0): ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Nombre</th>
                                        <th>P. Compra</th>
                                        <th>P. Venta</th>
                                        <th>Stock</th>
                                        <th>Proveedor</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($producto = $productos_result->fetch_assoc()): ?>
                                        <tr class="<?php echo $producto['stock'] < 10 ? 'stock-bajo' : ''; ?>">
                                            <td><?php echo $producto['codigo_barras']; ?></td>
                                            <td><?php echo $producto['nombre']; ?></td>
                                            <td>$<?php echo number_format($producto['precio_compra'], 2); ?></td>
                                            <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                            <td>
                                                <?php echo $producto['stock']; ?>
                                                <?php if ($producto['stock'] < 10): ?>
                                                    <i class="fas fa-exclamation-triangle" style="color: #dc3545; margin-left: 5px;"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $producto['proveedor'] ?: 'N/A'; ?></td>
                                            <td>
                                                <div class="acciones">
                                                    <a href="?editar=<?php echo $producto['id']; ?>" class="btn btn-warning btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?eliminar=<?php echo $producto['id']; ?>" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('¿Estás seguro de eliminar el producto: <?php echo $producto['nombre']; ?>?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <h3>No hay productos registrados</h3>
                            <p>Agregue el primer producto usando el formulario</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <footer>
            <p>Sistema de Ventas &copy; <?php echo date('Y'); ?> - Todos los derechos reservados (CURC-ULS)</p>
        </footer>
    </div>

    <script>
        // Auto-calcular precio de venta sugerido
        document.getElementById('precio_compra').addEventListener('input', function() {
            const precioCompra = parseFloat(this.value) || 0;
            const precioVentaInput = document.getElementById('precio_venta');
            
            if (precioCompra > 0 && (!precioVentaInput.value || precioVentaInput.value == 0)) {
                // Sugerir un 30% de ganancia
                const precioSugerido = precioCompra * 1.3;
                precioVentaInput.value = precioSugerido.toFixed(2);
            }
        });

        // Validar que el precio de venta sea mayor al de compra
        document.getElementById('precio_venta').addEventListener('input', function() {
            const precioCompra = parseFloat(document.getElementById('precio_compra').value) || 0;
            const precioVenta = parseFloat(this.value) || 0;
            
            if (precioVenta > 0 && precioVenta <= precioCompra) {
                this.style.borderColor = '#e74c3c';
            } else {
                this.style.borderColor = '#ecf0f1';
            }
        });

        // Enfocar automáticamente el primer campo
        window.addEventListener('load', function() {
            document.getElementById('codigo_barras').focus();
        });

        // Mostrar notificación de stock bajo
        const stockBajo = document.querySelectorAll('.stock-bajo');
        if (stockBajo.length > 0) {
            console.log(⚠️ Hay ${stockBajo.length} productos con stock bajo);
        }
    </script>
</body>
</html>