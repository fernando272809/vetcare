# Guía del código de VetCare

## Páginas
- `index.php`: portada pública.
- `login.php`, `registro_cliente.php`, `logout.php`: acceso y registro.
- `admin_panel.php`, `empleado_panel.php`, `cliente.php`: paneles por rol.
- `usuarios.php`, `clientes.php`: administración de cuentas y clientes.
- `mascotas.php`, `mis_mascotas.php`: mascotas.
- `citas_admin.php`, `citas_empleado.php`, `citas_cliente.php`, `solicitar_cita.php`: citas.
- `productos.php`, `carrito.php`, `cobrar.php`, `mis_compras.php`, `compras_admin.php`: productos y ventas.
- `conexion.php`, `auth.php`: conexión, sesión y permisos.

## Estilos y scripts
- `estilos.css` y `sistema.css`: hojas de estilo organizadas en bloques y reglas.
- `usuarios-ui.js`: interacción de formularios.

## Base de datos
- Archivos `.sql`: esquema y actualizaciones. **No los vuelvas a importar sobre una base de datos existente sin revisar su contenido.**

Esta versión conserva la lógica de la aplicación; se ha dado formato conservador a los estilos y consultas SQL. Para formatear también PHP/HTML en VS Code sin alterar su ejecución, utiliza un formateador compatible con plantillas PHP y revisa los cambios antes de publicarlos.
