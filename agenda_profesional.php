<?php
require_once 'auth.php';
requiereRol('veterinario','estilista');
$tipo=$_SESSION['rol']==='veterinario'?'veterinaria':'estetica';
$med=$tipo==='veterinaria';
$_SESSION['csrf_profesional']=$_SESSION['csrf_profesional']??bin2hex(random_bytes(32));
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_profesional'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Solicitud inválida.');}
 $principal=trim($_POST['principal']??''); $secundario=trim($_POST['secundario']??''); $obs=trim($_POST['observaciones']??'');
 if($principal==='' || strlen($principal)+strlen($secundario)+strlen($obs)>12000){$msg='Completa los datos de atención.';}
 else{
 $detalle=($med?'Diagnóstico: ':'Servicio: ').$principal."\n".($med?'Tratamiento y medicamentos: ':'Detalles del servicio: ').$secundario."\nObservaciones: ".$obs;
 $q=$conexion->prepare("UPDATE citas SET detalle_atencion=?,finalizada_en=NOW(),profesional_nombre=? WHERE idCita=? AND tipo=? AND estado='Aceptada' AND finalizada_en IS NULL");
 $q->execute([$detalle,$_SESSION['nombre'],(int)($_POST['idCita']??0),$tipo]);
 $msg=$q->rowCount()?'Atención registrada.':'La cita no está disponible para atención.';
 }
}
$q=$conexion->prepare("SELECT c.*,m.nombre mascota,u.nombre cliente FROM citas c JOIN mascotas m ON m.idMascota=c.idMascota JOIN usuario u ON u.idUsuario=c.idUsuario WHERE c.tipo=? AND c.estado='Aceptada' ORDER BY (c.finalizada_en IS NULL) DESC,c.fecha_cita,c.hora");
$q->execute([$tipo]);$rows=$q->fetchAll();
encabezado($med?'Panel veterinario':'Panel de estilista');alerta($msg);
?>
<section class="hero"><div><span>VETCARE · <?= $med?'SALUD':'ESTÉTICA' ?></span><h2><?= $med?'Cuidamos su salud':'Bienestar de pies a cabeza' ?></h2><p>Consulta tu agenda de especialidad y registra cada atención.</p></div><div class="hero-pet"><?= $med?'🩺 🐶':'✂️ 🐩' ?></div></section>
<div class="stats"><article class="stat-card"><p>Por atender</p><strong><?=count(array_filter($rows,fn($r)=>!$r['finalizada_en']))?></strong></article><article class="stat-card"><p>Atendidas</p><strong><?=count(array_filter($rows,fn($r)=>$r['finalizada_en']))?></strong></article></div>
<h2>Agenda e historial</h2>
<?php if(!$rows):?><div class="notice">No hay citas aceptadas de tu especialidad.</div><?php endif;?>
<?php foreach($rows as $r):?><section class="form-card"><h3>🐾 <?=e($r['mascota'])?> · <?=e($r['cliente'])?></h3><p><?=e($r['fecha_cita'])?> · <?=e($r['hora'])?> · <?=e($r['motivo'])?></p>
<?php if($r['finalizada_en']):?><p><strong>Atendida por <?=e($r['profesional_nombre'])?></strong> · <?=e($r['finalizada_en'])?></p><p><?=nl2br(e($r['detalle_atencion']))?></p><?php else:?><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_profesional'])?>"><input type="hidden" name="idCita" value="<?=e($r['idCita'])?>"><label class="wide"><?= $med?'Diagnóstico':'Servicio realizado (baño, corte, uñas)' ?><textarea name="principal" required maxlength="4000"></textarea></label><label class="wide"><?= $med?'Tratamiento y medicamentos':'Detalles del servicio' ?><textarea name="secundario" maxlength="4000"></textarea></label><label class="wide">Observaciones<textarea name="observaciones" maxlength="4000"></textarea></label><button class="btn">Registrar atención</button></form><?php endif;?></section><?php endforeach;?>
<?php pie(); ?>
