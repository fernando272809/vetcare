<?php
require_once __DIR__ . '/auth.php';
requiereRol('empleado');
if (!isset($_SESSION['caja_carrito'])) $_SESSION['caja_carrito'] = [];
$mensaje = '';
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'agregar') {
        $id = (int)($_POST['idProducto'] ?? 0);
        $cantidad = max(1, (int)($_POST['cantidad'] ?? 1));
        $q = $conexion->prepare('SELECT nombre,stock FROM productos WHERE idProducto=?');
        $q->execute([$id]); $p = $q->fetch();
        if (!$p) $mensaje = 'El producto no existe.';
        elseif ((int)$p['stock'] < $cantidad + (int)($_SESSION['caja_carrito'][$id] ?? 0)) $mensaje = 'No hay suficientes existencias de '.$p['nombre'].'.';
        else { $_SESSION['caja_carrito'][$id] = $cantidad + (int)($_SESSION['caja_carrito'][$id] ?? 0); $mensaje = 'Producto agregado a la cuenta.'; }
    } elseif ($accion === 'actualizar') {
        foreach (($_POST['cantidades'] ?? []) as $id => $cantidad) {
            $id=(int)$id; $cantidad=(int)$cantidad;
            if ($cantidad<=0) { unset($_SESSION['caja_carrito'][$id]); continue; }
            $q=$conexion->prepare('SELECT stock FROM productos WHERE idProducto=?'); $q->execute([$id]); $stock=$q->fetchColumn();
            if ($stock !== false) $_SESSION['caja_carrito'][$id]=min($cantidad,(int)$stock);
        }
        $mensaje='Cuenta actualizada.';
    } elseif ($accion === 'vaciar') {
        $_SESSION['caja_carrito']=[]; $mensaje='Se canceló la cuenta.';
    } elseif ($accion === 'cobrar') {
        if (empty($_SESSION['caja_carrito'])) $mensaje='Agrega al menos un producto antes de cobrar.';
        else {
            try {
                $conexion->beginTransaction();
                $total=0; $items=[];
                $q=$conexion->prepare('SELECT idProducto,nombre,precio,stock FROM productos WHERE idProducto=? FOR UPDATE');
                foreach ($_SESSION['caja_carrito'] as $id=>$cantidad) {
                    $q->execute([(int)$id]); $p=$q->fetch();
                    if (!$p || (int)$p['stock'] < (int)$cantidad) throw new RuntimeException('Existencias insuficientes para '.$p['nombre'].'. Actualiza la cuenta.');
                    $items[]=['id'=>(int)$id,'cantidad'=>(int)$cantidad,'precio'=>(float)$p['precio']];
                    $total+=(float)$p['precio']*(int)$cantidad;
                }
                $q=$conexion->prepare('INSERT INTO ventas (idUsuario,total) VALUES (?,?)');
                $q->execute([(int)$_SESSION['idUsuario'],$total]);
                $venta=(int)$conexion->lastInsertId();
                $det=$conexion->prepare('INSERT INTO detalle_venta (idVenta,idProducto,cantidad,precio) VALUES (?,?,?,?)');
                $stock=$conexion->prepare('UPDATE productos SET stock=stock-? WHERE idProducto=?');
                foreach($items as $it){$det->execute([$venta,$it['id'],$it['cantidad'],$it['precio']]);$stock->execute([$it['cantidad'],$it['id']]);}
                $conexion->commit();
                $_SESSION['caja_carrito']=[];
                $_SESSION['ultimo_cobro']=$venta;
                header('Location: cobrar.php?cobrado='.$venta); exit;
            } catch(Throwable $ex) {
                if($conexion->inTransaction()) $conexion->rollBack();
                $mensaje=$ex instanceof RuntimeException ? $ex->getMessage() : 'No se pudo registrar el cobro. Comprueba que las tablas ventas y detalle_venta existan.';
            }
        }
    }
}
if (isset($_GET['cobrado'])) { $ok=true; $mensaje='¡Compra finalizada! Cobro registrado correctamente. Folio #'.(int)$_GET['cobrado']; }
$productos=$conexion->query('SELECT idProducto,nombre,precio,stock,categoria FROM productos WHERE stock>0 ORDER BY nombre')->fetchAll();
$items=[]; $total=0;
if($_SESSION['caja_carrito']){
    $ids=array_map('intval',array_keys($_SESSION['caja_carrito']));
    $in=implode(',',array_fill(0,count($ids),'?'));
    $q=$conexion->prepare("SELECT * FROM productos WHERE idProducto IN ($in)");$q->execute($ids);
    foreach($q->fetchAll() as $p){$cant=(int)$_SESSION['caja_carrito'][$p['idProducto']];$sub=(float)$p['precio']*$cant;$total+=$sub;$items[]=['p'=>$p,'cantidad'=>$cant,'subtotal'=>$sub];}
}
encabezado('Caja y cobros');
if($mensaje) echo '<div class="notice '.($ok?'success':'').'">'.e($mensaje).'</div>';
?>
<div class="cashier-layout">
 <section class="form-card"><span class="eyebrow">PUNTO DE VENTA</span><h2>Agregar productos</h2>
  <form method="POST" class="cashier-add"><input type="hidden" name="accion" value="agregar">
   <label>Producto</label><select name="idProducto" required><option value="">Selecciona un producto</option><?php foreach($productos as $p):?><option value="<?=$p['idProducto']?>"><?=e($p['nombre'])?> · $<?=number_format($p['precio'],2)?> · Stock: <?=$p['stock']?></option><?php endforeach;?></select>
   <label>Cantidad</label><input type="number" name="cantidad" min="1" value="1" required><button class="btn">Agregar a la cuenta</button>
  </form>
  <p class="cashier-tip">El sistema valida las existencias y las descuenta al confirmar el cobro.</p>
 </section>
 <section class="table-card"><div class="cashier-title"><div><span class="eyebrow">RESUMEN DE VENTA</span><h2>Cuenta actual</h2></div><span class="pill"><?=count($items)?> artículos</span></div>
 <?php if($items):?><form method="POST"><input type="hidden" name="accion" value="actualizar"><div class="table-wrap"><table><thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Importe</th></tr></thead><tbody>
 <?php foreach($items as $it):?><tr><td><?=e($it['p']['nombre'])?></td><td>$<?=number_format($it['p']['precio'],2)?></td><td><input class="quantity-input" type="number" min="0" max="<?=$it['p']['stock']?>" name="cantidades[<?=$it['p']['idProducto']?>]" value="<?=$it['cantidad']?>"></td><td>$<?=number_format($it['subtotal'],2)?></td></tr><?php endforeach;?>
 </tbody></table></div><button class="btn secondary">Actualizar cantidades</button></form>
 <div class="cashier-total"><span>Total a cobrar</span><strong>$<?=number_format($total,2)?></strong></div>
 <div class="cashier-actions"><form method="POST" onsubmit="return confirm('¿Cancelar esta cuenta?')"><input type="hidden" name="accion" value="vaciar"><button class="btn danger">Cancelar cuenta</button></form><form method="POST" onsubmit="return confirm('¿Confirmas que recibiste el pago? Se registrará la venta y se descontará el inventario.')"><input type="hidden" name="accion" value="cobrar"><button class="btn">Confirmar cobro</button></form></div>
 <?php else:?><div class="empty-state"><span>🧾</span><h3>No hay productos en la cuenta</h3><p>Selecciona los productos que llevará el cliente.</p></div><?php endif;?>
 </section>
</div>
<?php pie(); ?>