<?php
session_start();
include("conexion.php");

// Verificar sesión manualmente si el archivo verificar_sesion.php no existe
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Obtener parámetros de filtro
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$vendedor_id = isset($_GET['vendedor_id']) ? intval($_GET['vendedor_id']) : 0;

// Construir consulta base
$where_conditions = ["DATE(v.fecha) BETWEEN ? AND ?"];
$params = [$fecha_inicio, $fecha_fin];
$types = "ss";

if ($vendedor_id > 0) {
    $where_conditions[] = "v.usuario_id = ?";
    $params[] = $vendedor_id;
    $types .= "i";
}

$where_clause = implode(" AND ", $where_conditions);

// Consulta para obtener ventas
$sql_ventas = "SELECT v.*, u.nombre as vendedor_nombre, u.usuario as vendedor_usuario
               FROM ventas v 
               LEFT JOIN usuarios u ON v.usuario_id = u.id 
               WHERE $where_clause 
               ORDER BY v.fecha DESC";

$stmt_ventas = $conn->prepare($sql_ventas);
if ($stmt_ventas) {
    $stmt_ventas->bind_param($types, ...$params);
    $stmt_ventas->execute();
    $result_ventas = $stmt_ventas->get_result();
} else {
    die("Error en la consulta: " . $conn->error);
}

// Consulta para obtener totales
$sql_totales = "SELECT 
                COUNT(*) as total_ventas,
                COALESCE(SUM(v.total), 0) as monto_total,
                COALESCE(AVG(v.total), 0) as promedio_venta
                FROM ventas v 
                WHERE $where_clause";

$stmt_totales = $conn->prepare($sql_totales);
if ($stmt_totales) {
    $stmt_totales->bind_param($types, ...$params);
    $stmt_totales->execute();
    $result_totales = $stmt_totales->get_result();
    $totales = $result_totales->fetch_assoc();
} else {
    $totales = ['total_ventas' => 0, 'monto_total' => 0, 'promedio_venta' => 0];
}

// Obtener lista de vendedores para el filtro
$sql_vendedores = "SELECT id, nombre, usuario FROM usuarios WHERE activo = 1 ORDER BY nombre";
$result_vendedores = $conn->query($sql_vendedores);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cortes de Ventas - Sistema de Ventas</title>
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
            max-width: 1400px;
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
            align-items: center;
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 8px;
        }

        .user-info i {
            font-size: 1.2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 25px;
            text-align: center;
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--secondary);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 0;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary);
        }

        input[type="date"], select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        input[type="date"]:focus, select:focus {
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

        .btn-info {
            background-color: var(--primary);
            color: var(--white);
        }

        .btn-info:hover {
            background-color: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-success {
            background-color: var(--success);
            color: var(--white);
        }

        .btn-success:hover {
            background-color: #27ae60;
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
            position: sticky;
            top: 0;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tr:hover {
            background-color: #e9ecef;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background-color: var(--success);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }

        .empty-state i {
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

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 2px solid var(--light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }

        footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: var(--gray);
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">
                    <img src="fotos/huevera.png" alt="Logo" width="60" height="60">
                    <h1>Cortes de Ventas</h1>
                </div>
                <div class="nav-links">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-cash-register"></i>
                        Punto de Venta
                    </a>
                    <a href="gestion_productos.php" class="nav-link">
                        <i class="fas fa-boxes"></i>
                        Productos
                    </a>
                    <div class="user-info">
                        <i class="fas fa-user"></i>
                        <span><?php echo isset($_SESSION['usuario']['nombre']) ? $_SESSION['usuario']['nombre'] : 'Usuario'; ?></span>
                    </div>
                    <a href="logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        Salir
                    </a>
                </div>
            </div>
        </header>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-shopping-cart"></i>
                <div class="stat-number"><?php echo $totales['total_ventas']; ?></div>
                <div class="stat-label">Total de Ventas</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-dollar-sign"></i>
                <div class="stat-number">$<?php echo number_format($totales['monto_total'], 2); ?></div>
                <div class="stat-label">Monto Total</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-chart-line"></i>
                <div class="stat-number">$<?php echo number_format($totales['promedio_venta'], 2); ?></div>
                <div class="stat-label">Promedio por Venta</div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-filter"></i>
                Filtros de Búsqueda
            </h2>
            <form method="GET" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" id="fecha_inicio" value="<?php echo $fecha_inicio; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin">Fecha Fin</label>
                        <input type="date" name="fecha_fin" id="fecha_fin" value="<?php echo $fecha_fin; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="vendedor_id">Vendedor</label>
                        <select name="vendedor_id" id="vendedor_id">
                            <option value="0">Todos los vendedores</option>
                            <?php 
                            if ($result_vendedores && $result_vendedores->num_rows > 0) {
                                while ($vendedor = $result_vendedores->fetch_assoc()) {
                                    $selected = $vendedor_id == $vendedor['id'] ? 'selected' : '';
                                    echo "<option value='{$vendedor['id']}' $selected>{$vendedor['nombre']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Buscar
                    </button>
                    <a href="cortes_ventas.php" class="btn btn-info">
                        <i class="fas fa-sync"></i>
                        Limpiar Filtros
                    </a>
                </div>
            </form>
        </div>

        <!-- Lista de Ventas -->
        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-list"></i>
                Historial de Ventas
            </h2>
            
            <?php if ($result_ventas && $result_ventas->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Venta</th>
                                <th>Fecha y Hora</th>
                                <th>Vendedor</th>
                                <th>Total</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($venta = $result_ventas->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $venta['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td>
                                    <td>
                                        <div><?php echo $venta['vendedor_nombre'] ?: 'N/A'; ?></div>
                                        <small style="color: var(--gray);">@<?php echo $venta['vendedor_usuario'] ?: 'N/A'; ?></small>
                                    </td>
                                    <td>
                                        <strong>$<?php echo number_format($venta['total'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <button class="btn btn-success" onclick="verDetallesVenta(<?php echo $venta['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                            Ver Detalles
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>No hay ventas registradas</h3>
                    <p>No se encontraron ventas con los filtros seleccionados</p>
                </div>
            <?php endif; ?>
        </div>

        <footer>
            <p>Sistema de Ventas &copy; <?php echo date('Y'); ?> - Todos los derechos reservados (CURC-ULS)</p>
        </footer>
    </div>

    <!-- Modal para detalles de venta -->
    <div id="modalDetalles" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title">
                    <i class="fas fa-list"></i>
                    Detalles de Venta
                </h2>
                <button class="close" onclick="cerrarModal()">&times;</button>
            </div>
            <div class="modal-body" id="detallesVentaContent">
                <!-- Los detalles se cargarán aquí via AJAX -->
            </div>
        </div>
    </div>

    <!-- Notificación -->
    <div class="notification" id="notification">
        <i class="fas fa-check-circle" id="notification-icon"></i>
        <span id="notification-text">Operación completada</span>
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
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        function verDetallesVenta(ventaId) {
            // Mostrar loading
            document.getElementById('detallesVentaContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--secondary);"></i>
                    <p>Cargando detalles...</p>
                </div>
            `;
            
            // Mostrar modal
            document.getElementById('modalDetalles').style.display = 'flex';
            
            // Cargar detalles via AJAX
            const xhr = new XMLHttpRequest();
            xhr.open('GET', `obtener_detalles_venta.php?venta_id=${ventaId}`, true);
            xhr.onload = function() {
                if (this.status === 200) {
                    document.getElementById('detallesVentaContent').innerHTML = this.responseText;
                } else {
                    document.getElementById('detallesVentaContent').innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>Error al cargar los detalles</h3>
                            <p>Intente nuevamente</p>
                        </div>
                    `;
                }
            };
            xhr.send();
        }

        function cerrarModal() {
            document.getElementById('modalDetalles').style.display = 'none';
        }

        // Cerrar modal al hacer click fuera
        window.onclick = function(event) {
            const modal = document.getElementById('modalDetalles');
            if (event.target === modal) {
                cerrarModal();
            }
        }

        // Establecer fecha fin por defecto como hoy
        document.getElementById('fecha_fin').max = new Date().toISOString().split('T')[0];
        
        // Establecer fecha inicio por defecto como primer día del mes
        const today = new Date();
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        document.getElementById('fecha_inicio').max = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>
<?php
// Cerrar statements si existen
if (isset($stmt_ventas)) $stmt_ventas->close();
if (isset($stmt_totales)) $stmt_totales->close();
?>