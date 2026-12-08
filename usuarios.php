<?php
require_once 'auth.php'; requiereAdmin();
if(empty($_SESSION['csrf_usuarios'])) $_SESSION['csrf_usuarios']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf_usuarios']; $msg=''; $error=''; $edit=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,(string)($_POST['csrf']??''))){$error='Sesión de formulario no válida. Recarga la página.';}
 else {
  $accion=$_POST['accion']??''; $id=(int)($_POST['id']??0);
  try {
   if($accion==='crear'||$accion==='editar'){
    $n=trim($_POST['nombre']??'');$u=trim($_POST['usuario']??'');$pass=$_POST['password']??'';$rol=$_POST['rol']??'';
    if(!$n||!$u||!in_array($rol,['administrador','empleado','cliente','veterinario','estilista'],true)) throw new RuntimeException('Completa los datos correctamente.');
    if(($accion==='crear'||$pass!=='')&&strlen($pass)<8)throw new RuntimeException('La contraseña debe tener al menos 8 caracteres.');
    if($accion==='crear'){
     $conexion->beginTransaction();
     $q=$conexion->prepare('INSERT INTO usuario(nombre,usuario,password,rol) VALUES(?,?,?,?)');$q->execute([$n,$u,password_hash($pass,PASSWORD_DEFAULT),$rol]);
     $nuevo=(int)$conexion->lastInsertId();
     if($rol==='cliente'){$q=$conexion->prepare('INSERT INTO clientes(idUsuario,nombre,telefono,correo,direccion) VALUES(?,?,?,?,?)');$q->execute([$nuevo,$n,'','','']);}
     $conexion->commit();$msg='Cuenta creada correctamente.';
    }else{
     $q=$conexion->prepare('SELECT rol FROM usuario WHERE idUsuario=?');$q->execute([$id]);$anterior=$q->fetchColumn();
     if($anterior===false)throw new RuntimeException('Cuenta no encontrada.');
     if($id===(int)$_SESSION['idUsuario']&&$rol!=='administrador')throw new RuntimeException('No puedes quitarte tu propio acceso de administrador.');
     if($anterior==='administrador'&&$rol!=='administrador'){
      $total=(int)$conexion->query("SELECT COUNT(*) FROM usuario WHERE rol='administrador'")->fetchColumn();
      if($total<=1)throw new RuntimeException('Debe existir al menos un administrador.');
     }
     $conexion->beginTransaction();
     if($pass!==''){$q=$conexion->prepare('UPDATE usuario SET nombre=?,usuario=?,rol=?,password=? WHERE idUsuario=?');$q->execute([$n,$u,$rol,password_hash($pass,PASSWORD_DEFAULT),$id]);}
     else{$q=$conexion->prepare('UPDATE usuario SET nombre=?,usuario=?,rol=? WHERE idUsuario=?');$q->execute([$n,$u,$rol,$id]);}
     if($rol==='cliente'){
      $q=$conexion->prepare('SELECT idCliente FROM clientes WHERE idUsuario=? LIMIT 1');$q->execute([$id]);
      if($q->fetchColumn()){$q=$conexion->prepare('UPDATE clientes SET nombre=? WHERE idUsuario=?');$q->execute([$n,$id]);}
      else{$q=$conexion->prepare('INSERT INTO clientes(idUsuario,nombre,telefono,correo,direccion) VALUES(?,?,?,?,?)');$q->execute([$id,$n,'','','']);}
     }
     $conexion->commit();if($id===(int)$_SESSION['idUsuario']){$_SESSION['nombre']=$n;$_SESSION['usuario']=$u;} $msg='Cuenta actualizada correctamente.';
    }
   }elseif($accion==='eliminar'){
    if($id===(int)$_SESSION['idUsuario'])throw new RuntimeException('No puedes eliminar tu propia cuenta.');
    $q=$conexion->prepare('SELECT rol FROM usuario WHERE idUsuario=?');$q->execute([$id]);$rol=$q->fetchColumn();
    if($rol===false)throw new RuntimeException('Cuenta no encontrada.');
    if($rol==='administrador'&&(int)$conexion->query("SELECT COUNT(*) FROM usuario WHERE rol='administrador'")->fetchColumn()<=1)throw new RuntimeException('No puedes eliminar el último administrador.');
    // Eliminación definitiva y atómica del historial relacionado.
    // Si alguna restricción adicional impide el borrado, se revierte todo.
    $conexion->beginTransaction();
    $q=$conexion->prepare('SELECT idUsuario FROM usuario WHERE idUsuario=? FOR UPDATE');$q->execute([$id]);
    if(!$q->fetchColumn())throw new RuntimeException('La cuenta ya no existe.');
    // Ventas y renglones de venta: se borran expresamente antes del usuario.
    $q=$conexion->prepare('DELETE dv FROM detalle_venta dv INNER JOIN ventas v ON dv.idVenta=v.idVenta WHERE v.idUsuario=?');$q->execute([$id]);
    $q=$conexion->prepare('DELETE FROM ventas WHERE idUsuario=?');$q->execute([$id]);
    // Citas propias y citas atendidas por el empleado.
    $q=$conexion->prepare('DELETE FROM citas WHERE idUsuario=? OR atendidaPor=?');$q->execute([$id,$id]);
    $q=$conexion->prepare('DELETE FROM mascotas WHERE idUsuario=?');$q->execute([$id]);
    $q=$conexion->prepare('DELETE FROM clientes WHERE idUsuario=?');$q->execute([$id]);
    $q=$conexion->prepare('DELETE FROM usuario WHERE idUsuario=?');$q->execute([$id]);
    $conexion->commit();
    $msg='Cuenta y su historial asociado eliminados definitivamente.';
   }
  }catch(Throwable $t){if($conexion->inTransaction())$conexion->rollBack();$error=$t instanceof RuntimeException?$t->getMessage():'No se pudo eliminar la cuenta. Puede haber otras tablas relacionadas; no se borró ningún dato. Revisa el registro de errores del servidor.';}
 }
}
if(isset($_GET['editar'])){$q=$conexion->prepare('SELECT idUsuario,nombre,usuario,rol FROM usuario WHERE idUsuario=?');$q->execute([(int)$_GET['editar']]);$edit=$q->fetch()?:null;}
$rows=$conexion->query('SELECT idUsuario,nombre,usuario,rol FROM usuario ORDER BY idUsuario DESC')->fetchAll();
encabezado('Usuarios y empleados');
?>
<section class="hero users-hero"><div><span>ADMINISTRACIÓN DE CUENTAS</span><h2>Tu equipo, bajo control</h2><p>Crea, consulta, edita y elimina cuentas de forma sencilla. Los formularios se abren solo cuando los necesitas.</p></div><div class="hero-pet" aria-hidden="true">👥 🐾</div></section>
<div class="stats"><article class="stat-card"><p>Cuentas registradas</p><strong><?=count($rows)?></strong></article><article class="stat-card"><p>Empleados</p><strong><?=count(array_filter($rows,fn($r)=>$r['rol']==='empleado'))?></strong></article><article class="stat-card"><p>Clientes</p><strong><?=count(array_filter($rows,fn($r)=>$r['rol']==='cliente'))?></strong></article></div>
<?php if($msg):?><div class="notice success" role="status"><?=e($msg)?></div><?php endif;?><?php if($error):?><div class="alert error" role="alert"><?=e($error)?></div><?php endif;?>
<div class="section-head user-heading"><div><h2>Administrar cuentas</h2><p>Elige una acción para mostrar el formulario correspondiente.</p></div><button type="button" class="btn" id="toggle-crear" aria-expanded="false" aria-controls="panel-crear">＋ Crear cuenta</button></div>
<section id="panel-crear" class="form-card account-panel" hidden><h2>＋ Nueva cuenta</h2><p>Selecciona el rol de la cuenta.</p><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="accion" value="crear"><label>Nombre completo<input name="nombre" maxlength="120" required></label><label>Nombre de usuario<input name="usuario" maxlength="100" required></label><label>Contraseña<input type="password" name="password" minlength="8" autocomplete="new-password" required></label><label>Tipo de cuenta<select name="rol"><option value="empleado">Empleado</option><option value="veterinario">Veterinario</option><option value="estilista">Estilista</option><option value="cliente">Cliente</option><option value="administrador">Administrador</option></select></label><div class="wide form-buttons"><button class="btn" type="submit">Guardar cuenta</button><button type="button" class="btn secondary close-account" data-close="panel-crear">Cancelar</button></div></form></section>
<section id="panel-editar" class="form-card account-panel" <?= $edit?'':'hidden' ?>><h2>✎ Editar usuario</h2><p>Deja la contraseña vacía si deseas conservarla.</p><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" id="editar-id" value="<?=e($edit['idUsuario']??'')?>"><label>Nombre completo<input name="nombre" id="editar-nombre" value="<?=e($edit['nombre']??'')?>" required></label><label>Nombre de usuario<input name="usuario" id="editar-usuario" value="<?=e($edit['usuario']??'')?>" required></label><label>Nueva contraseña (opcional)<input type="password" name="password" minlength="8" autocomplete="new-password"></label><label>Tipo de cuenta<select name="rol" id="editar-rol"><?php foreach(['empleado'=>'Empleado','veterinario'=>'Veterinario','estilista'=>'Estilista','cliente'=>'Cliente','administrador'=>'Administrador'] as $v=>$l):?><option value="<?=e($v)?>" <?=($edit['rol']??'')===$v?'selected':''?>><?=e($l)?></option><?php endforeach;?></select></label><div class="wide form-buttons"><button class="btn" type="submit">Guardar cambios</button><button type="button" class="btn secondary close-account" data-close="panel-editar">Cancelar</button></div></form></section>
<div class="table-wrap"><table><thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Acciones</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['nombre'])?></strong></td><td><?=e($r['usuario'])?></td><td><span class="pill"><?=e(ucfirst($r['rol']))?></span></td><td><div class="account-actions"><button type="button" class="btn secondary small edit-account" data-id="<?=e($r['idUsuario'])?>" data-nombre="<?=e($r['nombre'])?>" data-usuario="<?=e($r['usuario'])?>" data-rol="<?=e($r['rol'])?>">Editar</button><?php if((int)$r['idUsuario']!==(int)$_SESSION['idUsuario']):?><form method="post" onsubmit="return confirm('¿ELIMINAR DEFINITIVAMENTE esta cuenta, sus ventas, detalles de compra, citas y mascotas? Esta acción NO se puede deshacer. Haz una copia de seguridad antes de continuar.');"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?=e($r['idUsuario'])?>"><button type="submit" class="btn danger small">Eliminar definitivamente</button></form><?php endif;?></div></td></tr><?php endforeach;?></tbody></table></div>
<script src="usuarios-ui.js" defer></script>
<?php pie(); ?>
