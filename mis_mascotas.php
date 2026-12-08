<?php
require_once 'auth.php';
requiereRol('cliente');
$id=(int)$_SESSION['idUsuario'];
$msg=$_SESSION['mascotas_msg']??'';
unset($_SESSION['mascotas_msg']);
if($_SERVER['REQUEST_METHOD']==='POST'){
    $accion=$_POST['accion']??'guardar';
    $idMascota=(int)($_POST['idMascota']??0);
    if($accion==='eliminar'){
        $q=$conexion->prepare('DELETE FROM mascotas WHERE idMascota=? AND idUsuario=?');
        try {
            $q->execute([$idMascota,$id]);
            $_SESSION['mascotas_msg']=$q->rowCount()?'Mascota eliminada correctamente.':'No se encontró la mascota.';
        } catch(PDOException $ex){$_SESSION['mascotas_msg']='No se puede eliminar esta mascota porque tiene registros relacionados.';}
    } elseif(in_array($accion,['guardar','editar'],true)){
        $n=trim($_POST['nombre']??''); $es=trim($_POST['especie']??'');
        $ra=trim($_POST['raza']??''); $edad=filter_var($_POST['edad']??null,FILTER_VALIDATE_INT);
        $peso=filter_var($_POST['peso']??null,FILTER_VALIDATE_FLOAT);
        $obs=trim($_POST['observaciones']??'');
        if($n==='' || !in_array($es,['Perro','Gato','Ave','Otro'],true) || $edad===false || $edad<0 || $peso===false || $peso<0){
            $_SESSION['mascotas_msg']='Revisa los datos de la mascota.';
        } elseif($accion==='editar'){
            $q=$conexion->prepare('UPDATE mascotas SET nombre=?,especie=?,raza=?,edad=?,peso=?,observaciones=? WHERE idMascota=? AND idUsuario=?');
            $q->execute([$n,$es,$ra,$edad,$peso,$obs,$idMascota,$id]);
            $_SESSION['mascotas_msg']='Datos de la mascota guardados correctamente.';
        } else {
            $q=$conexion->prepare('INSERT INTO mascotas(idUsuario,nombre,especie,raza,edad,peso,observaciones) VALUES(?,?,?,?,?,?,?)');
            $q->execute([$id,$n,$es,$ra,$edad,$peso,$obs]);
            $_SESSION['mascotas_msg']='Mascota registrada correctamente.';
        }
    }
    ir('mis_mascotas.php');
}
$editar=null;
if(isset($_GET['editar'])){
    $q=$conexion->prepare('SELECT * FROM mascotas WHERE idMascota=? AND idUsuario=?');
    $q->execute([(int)$_GET['editar'],$id]); $editar=$q->fetch()?:null;
}
$q=$conexion->prepare('SELECT * FROM mascotas WHERE idUsuario=? ORDER BY idMascota DESC');
$q->execute([$id]); $rows=$q->fetchAll();
encabezado('Mis mascotas'); alerta($msg);
?>
<section class="pet-intro"><div><span class="eyebrow">EXPEDIENTES DE TUS COMPAÑEROS</span><h2>Un espacio para cada mascota 🐾</h2><p>Registra sus datos, actualiza su información y mantenla organizada para sus próximas consultas.</p></div><div class="pet-intro-icon" aria-hidden="true">🐶 🐱</div></section>
<div class="pet-toolbar"><div><h2>Administra tus mascotas</h2><p>Consulta sus expedientes o registra una nueva mascota cuando lo necesites.</p></div><button type="button" class="btn pet-toggle" id="abrir-formulario-mascota" aria-controls="formulario-mascota" aria-expanded="<?= $editar?'true':'false' ?>"><?= $editar?'Cerrar formulario':'+ Agregar mascota' ?></button></div>
<div class="pet-layout pet-collapsible" id="contenedor-formulario-mascota" <?= $editar?'':'hidden' ?>><section class="form-card pet-form-card" id="formulario-mascota"><div class="pet-section-title"><span class="pet-icon">✚</span><div><h2><?= $editar?'Editar información':'Agregar una mascota' ?></h2><p>Completa los datos de tu compañero.</p></div></div>
<form method="post" class="form-grid pet-form">
<input type="hidden" name="accion" value="<?= $editar?'editar':'guardar' ?>">
<input type="hidden" name="idMascota" value="<?= (int)($editar['idMascota']??0) ?>">
<label>Nombre de la mascota<input name="nombre" placeholder="Ej. Max" required maxlength="100" value="<?=e($editar['nombre']??'')?>"></label>
<label>Especie<select name="especie"><?php foreach(['Perro','Gato','Ave','Otro'] as $especie):?><option value="<?=e($especie)?>" <?=($editar['especie']??'Perro')===$especie?'selected':''?>><?=e($especie)?></option><?php endforeach;?></select></label>
<label>Raza<input name="raza" placeholder="Ej. Labrador" value="<?=e($editar['raza']??'')?>"></label>
<label>Edad (años)<input type="number" name="edad" min="0" required value="<?=e($editar['edad']??0)?>"></label>
<label>Peso (kg)<input type="number" step="0.1" name="peso" min="0" required value="<?=e($editar['peso']??0)?>"></label>
<label class="wide">Observaciones<textarea name="observaciones" rows="3" placeholder="Alergias, cuidados especiales u otros datos..."><?=e($editar['observaciones']??'')?></textarea></label>
<div class="pet-form-actions wide"><button type="submit" class="btn"><?= $editar?'Guardar cambios':'Guardar mascota' ?></button><?php if($editar):?><a class="btn secondary" href="mis_mascotas.php">Cancelar edición</a><?php endif;?></div>
</form></section>
<aside class="pet-help"><div class="pet-help-emoji">🩺</div><h3>Su bienestar comienza aquí</h3><p>Mantén actualizados los datos de tus mascotas para facilitar la atención veterinaria.</p><div class="pet-help-count"><strong><?=count($rows)?></strong><span><?=count($rows)===1?'Mascota registrada':'Mascotas registradas'?></span></div><a class="btn secondary" href="solicitar_cita.php">Solicitar cita</a></aside></div>
<section class="pet-list"><div class="pet-section-title"><span class="pet-icon">♥</span><div><h2>Mis mascotas</h2><p>Consulta y administra tus registros.</p></div></div>
<?php if(!$rows):?><div class="pet-empty"><span>🐾</span><h3>Aún no has registrado mascotas</h3><p>Presiona «Agregar mascota» para registrar a tu primer compañero.</p></div><?php else:?><div class="pet-cards"><?php foreach($rows as $r):?><article class="pet-card"><div class="pet-card-top"><span class="pet-avatar"><?= $r['especie']==='Perro'?'🐶':($r['especie']==='Gato'?'🐱':($r['especie']==='Ave'?'🐦':'🐾')) ?></span><div><h3><?=e($r['nombre'])?></h3><p><?=e($r['especie'])?> · <?=e($r['raza']?:'Sin raza especificada')?></p></div></div><div class="pet-facts"><span>🎂 <?=e($r['edad'])?> años</span><span>⚖️ <?=e($r['peso'])?> kg</span></div><?php if(!empty($r['observaciones'])):?><p class="pet-notes"><?=e($r['observaciones'])?></p><?php endif;?><div class="pet-card-actions"><a class="btn secondary" href="mis_mascotas.php?editar=<?=(int)$r['idMascota']?>#formulario-mascota">Editar</a><form method="post" onsubmit="return confirm('¿Seguro que deseas eliminar esta mascota?')"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="idMascota" value="<?=(int)$r['idMascota']?>"><button type="submit" class="btn danger">Eliminar</button></form></div></article><?php endforeach;?></div><?php endif;?></section>
<script>
(() => {
 const boton = document.getElementById('abrir-formulario-mascota');
 const panel = document.getElementById('contenedor-formulario-mascota');
 if (!boton || !panel) return;
 boton.addEventListener('click', () => {
   const abrir = panel.hidden;
   panel.hidden = !abrir;
   boton.setAttribute('aria-expanded', String(abrir));
   boton.textContent = abrir ? 'Cerrar formulario' : '+ Agregar mascota';
   if (abrir) document.getElementById('formulario-mascota')?.scrollIntoView({behavior:'smooth',block:'start'});
 });
})();
</script>
<?php pie(); ?>
