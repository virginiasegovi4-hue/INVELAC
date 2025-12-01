<?php 
include("conexion.php");
session_start();

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Ventas</title>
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

        .stats {
            display: flex;
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 15px;
            border-radius: 8px;
            backdrop-filter: blur(5px);
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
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
            background-color: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-danger {
            background-color: var(--accent);
            color: var(--white);
        }

        .btn-danger:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-info {
            background-color: var(--primary);
            color: var(--white);
        }

        .btn-info:hover {
            background-color: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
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

        .total-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .total-label {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .total-amount {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }

        .empty-cart i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--light);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            background-color: var(--success);
            color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(150%);
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.error {
            background-color: var(--accent);
        }

        .notification.warning {
            background-color: var(--warning);
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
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
                    <img src="fotos/huevera.png" alt="Logo" width="40">
                    <h1>Sistema de Ventas</h1>
                </div>
                <div class="nav-links">
                    <a href="gestion_productos.php" class="nav-link">
                        <i class="fas fa-boxes"></i>
                        Gestión de inventario
                    </a>
                    <a href="cortes_ventas.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    Cortes de Ventas
                    </a>
                </div>
            </div>
        </header>

        <div class="main-content">
            <div class="left-column">
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-barcode"></i>
                        Escanear Producto
                    </h2>
                    <form method="POST" action="procesar.php" id="product-form">
                        <div class="form-group">
                            <label for="codigo_barras">Código de Barras</label>
                            <input type="text" name="codigo_barras" id="codigo_barras" autofocus required placeholder="Escanee o ingrese el código">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-plus-circle"></i>
                            Agregar Producto
                        </button>
                    </form>
                </div>

                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Información de Venta
                    </h2>
                    <div class="form-group">
                        <label for="cliente">Cliente</label>
                        <input type="text" id="cliente" placeholder="Nombre del cliente (opcional)">
                    </div>
                    <div class="form-group">
                        <label for="vendedor">Vendedor</label>
                        <input type="text" id="vendedor" value="Usuario Actual" readonly>
                    </div>
                </div>
            </div>

            <div class="right-column">
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-shopping-cart"></i>
                        Productos en Venta Actual
                    </h2>
                    
                    <?php
                    if (empty($_SESSION['carrito'])) {
                        echo '<div class="empty-cart">
                                <i class="fas fa-shopping-cart"></i>
                                <h3>Carrito Vacío</h3>
                                <p>Agregue productos escaneando sus códigos de barras</p>
                              </div>';
                    } else {
                        echo '<div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Nombre</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                        
                        $total = 0;
                        foreach ($_SESSION['carrito'] as $item) {
                            echo "<tr>
                                    <td>{$item['codigo']}</td>
                                    <td>{$item['nombre']}</td>
                                    <td>\${$item['precio']}</td>
                                    <td>{$item['cantidad']}</td>
                                    <td>\${$item['subtotal']}</td>
                                  </tr>";
                            $total += $item['subtotal'];
                        }
                        
                        echo '</tbody>
                            </table>
                          </div>';
                    }
                    ?>
                </div>

                <?php if (!empty($_SESSION['carrito'])): ?>
                <div class="total-section">
                    <div class="total-label">Total de la Venta:</div>
                    <div class="total-amount">$<?php echo number_format($total, 2); ?></div>
                </div>

                <div class="actions">
                    <form method="POST" action="finalizar.php" style="flex: 1;">
                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fas fa-save"></i>
                            Finalizar y Guardar Venta
                        </button>
                    </form>
                    <form method="POST" action="limpiar_carrito.php" style="flex: 1;">
                        <button type="submit" class="btn btn-danger btn-block">
                            <i class="fas fa-trash"></i>
                            Limpiar Carrito
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <footer>
            <p>Sistema de Ventas &copy; <?php echo date('Y'); ?> - Todos los derechos reservados (CURC-ULS)</p>
        </footer>
    </div>

    <!-- Notificación -->
    <div class="notification" id="notification">
        <i class="fas fa-check-circle" id="notification-icon"></i>
        <span id="notification-text">Producto agregado correctamente</span>
    </div>

    <script>
        // Mostrar notificación si existe en la sesión
        <?php
        if (isset($_SESSION['notificacion'])) {
            $notificacion = $_SESSION['notificacion'];
            unset($_SESSION['notificacion']);
            echo "mostrarNotificacion('{$notificacion['mensaje']}', '{$notificacion['tipo']}');";
        }
        ?>

        function mostrarNotificacion(mensaje, tipo = 'exito') {
            const notification = document.getElementById('notification');
            const notificationText = document.getElementById('notification-text');
            const notificationIcon = document.getElementById('notification-icon');
            
            notificationText.textContent = mensaje;
            
            // Cambiar icono y color según el tipo
            if (tipo === 'error') {
                notification.classList.add('error');
                notificationIcon.className = 'fas fa-exclamation-circle';
            } else if (tipo === 'warning') {
                notification.classList.add('warning');
                notificationIcon.className = 'fas fa-exclamation-triangle';
            } else {
                notification.classList.remove('error', 'warning');
                notificationIcon.className = 'fas fa-check-circle';
            }
            
            notification.classList.add('show');
            
            // Ocultar notificación después de 3 segundos
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Simulación de escaneo con teclado
        document.getElementById('codigo_barras').addEventListener('keydown', function(e) {
            // Si se presiona Enter sin Shift o Ctrl, enfocar automáticamente el botón de agregar
            if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey) {
                e.preventDefault();
                document.querySelector('.btn-primary').click();
            }
        });

        // Efecto de enfoque automático en el campo de código de barras
        window.addEventListener('load', function() {
            document.getElementById('codigo_barras').focus();
        });
    </script>
</body>
</html>