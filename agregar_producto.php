<?php
include("conexion.php");
session_start();

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $codigo_barras = trim($_POST['codigo_barras']);
    $nombre = trim($_POST['nombre']);
    $precio_compra = trim($_POST['precio_compra']);
    $precio_venta = trim($_POST['precio_venta']);
    $stock = trim($_POST['stock']);
    $proveedor = trim($_POST['proveedor']);

    // Validar que los campos no estén vacíos
    if (empty($codigo_barras) || empty($nombre) || empty($precio_compra) || empty($precio_venta) || empty($stock)) {
        $mensaje = "❌ Todos los campos obligatorios deben ser llenados.";
    } else {
        // Insertar el producto en la base de datos
        $sql = "INSERT INTO productos (codigo_barras, nombre, precio_compra, precio, stock, proveedor) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddss", $codigo_barras, $nombre, $precio_compra, $precio_venta, $stock, $proveedor);

        if ($stmt->execute()) {
            $mensaje = "✅ Producto agregado correctamente.";
        } else {
            $mensaje = "❌ Error al agregar el producto: " . $conn->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Producto - Sistema de Ventas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Usamos los mismos estilos que index.php */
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
            max-width: 800px;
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

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary);
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        input[type="text"]:focus,
        input[type="number"]:focus {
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

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        .mensaje {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
        }

        .mensaje.error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .mensaje.success {
            background-color: #d4edda;
            color: #155724;
        }

        .volver {
            display: inline-block;
            margin-top: 20px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
        }

        .volver:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-cash-register"></i>
                    <h1>Agregar Producto</h1>
                </div>
            </div>
        </header>

        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-plus-circle"></i>
                Información del Producto
            </h2>

            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo strpos($mensaje, '❌') !== false ? 'error' : 'success'; ?>">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="codigo_barras">Código de Barras *</label>
                    <input type="text" name="codigo_barras" id="codigo_barras" required>
                </div>

                <div class="form-group">
                    <label for="nombre">Nombre del Producto *</label>
                    <input type="text" name="nombre" id="nombre" required>
                </div>

                <div class="form-group">
                    <label for="precio_compra">Precio de Compra *</label>
                    <input type="number" step="0.01" name="precio_compra" id="precio_compra" required>
                </div>

                <div class="form-group">
                    <label for="precio_venta">Precio de Venta *</label>
                    <input type="number" step="0.01" name="precio_venta" id="precio_venta" required>
                </div>

                <div class="form-group">
                    <label for="stock">Stock *</label>
                    <input type="number" name="stock" id="stock" required>
                </div>

                <div class="form-group">
                    <label for="proveedor">Proveedor</label>
                    <input type="text" name="proveedor" id="proveedor">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-save"></i>
                    Guardar Producto
                </button>
            </form>

            <a href="index.php" class="volver">
                <i class="fas fa-arrow-left"></i>
                Volver al Sistema de Ventas
            </a>
        </div>
    </div>
</body>
</html>