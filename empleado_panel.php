<?php
require_once 'auth.php';
requiereRol('empleado');
$pend=(int)$conexion->query("SELECT COUNT(*) FROM citas WHERE estado='Pendiente'")->fetchColumn();
$hoy=(int)$conexion->query("SELECT COUNT(*) FROM citas WHERE fecha_cita=CURDATE()")->fetchColumn();
$stockBajo=(int)$conexion->query("SELECT COUNT(*) FROM productos WHERE stock<=5")->fetchColumn();
encabezado('Panel del empleado');
?>
<section class="hero"><div><span>ÁREA DE TRABAJO</span><h2>Bienvenido a VetCare</h2><p>Administra el inventario, atiende las citas y registra cobros de mostrador.</p></div><div class="hero-pet"><img src="vet-art-pets.svg" alt="Ilustración de mascotas"></div></section>
<div class="stats">
 <article class="stat-card"><p>Citas pendientes</p><strong><?=$pend?></strong></article>
 <article class="stat-card"><p>Citas para hoy</p><strong><?=$hoy?></strong></article>
 <article class="stat-card"><p>Productos con stock bajo (5 o menos)</p><strong><?=$stockBajo?></strong></article>
</div>
<div class="cards">
 <a class="quick-card" href="citas_empleado.php"><h3>📅 Solicitudes de citas</h3><p>Revisa, acepta o rechaza las solicitudes de los clientes.</p></a>
 <a class="quick-card" href="mascotas.php"><h3>🐾 Consultar mascotas</h3><p>Consulta la información de las mascotas registradas.</p></a>
 <a class="quick-card" href="productos.php"><h3>📦 Administrar inventario</h3><p>Agrega nuevos productos al catálogo. Solo el administrador puede editar productos y existencias.</p></a>
 <a class="quick-card" href="cobrar.php"><h3>💳 Caja y cobros</h3><p>Registra ventas de mostrador, calcula el total y descuenta el inventario.</p></a>
</div>
<?php pie(); ?>