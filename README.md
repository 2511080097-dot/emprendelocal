# EmprendeLocal

EmprendeLocal es un marketplace local para descubrir tiendas y productos de emprendedores de Cañete. Los clientes pueden armar un carrito y registrar pedidos; los emprendedores administran sus productos y pedidos, y el administrador revisa la actividad del sitio.

## Tecnologías

- PHP con PDO para la lógica del sitio y la conexión a la base de datos.
- PHP cURL para comunicarse con los servicios de Google OAuth.
- MySQL o MariaDB para guardar usuarios, tiendas, productos y pedidos.
- HTML, CSS, JavaScript y Bootstrap para la interfaz.
- AdminLTE 3.2 para los dashboards de administración y emprendedor (cargado desde CDN).

## Requisitos

- Windows con [Laragon](https://laragon.org/) instalado y Apache y MySQL iniciados.
- PHP 8.0 o posterior.
- MySQL 8.0.16 o posterior, o una versión compatible de MariaDB. El esquema utiliza InnoDB y restricciones `CHECK`. El repositorio no fija una versión exacta del servidor.
- Extensiones de PHP PDO MySQL y cURL. cURL se utiliza para las solicitudes de Google.
- Conexión a Internet para cargar AdminLTE y otros recursos de interfaz desde CDN.
- Un navegador web.

## Instalación

1. Copia la carpeta del proyecto en `C:\laragon\www\emprendelocal`.
2. Abre Laragon y pulsa **Iniciar todo** para iniciar Apache y MySQL.
3. Abre phpMyAdmin desde Laragon. En la pestaña **Importar**, selecciona `sql/emprendelocal.sql` y ejecuta la importación. El script crea la base `emprendelocal`, las tablas de todas las fases y los datos de prueba. **Al volver a importarlo, elimina y vuelve a crear las tablas existentes y sus datos.** Para conservar datos de una instalación anterior, selecciona `emprendelocal` y ejecuta `sql/migracion_v2.sql`; esta migración agrega las tablas y columnas de planes, solicitudes y devoluciones de stock y se puede repetir sin duplicarlas.
4. Desde la carpeta del proyecto, copia la configuración de base de datos:

   ```powershell
   copy config\config.example.php config\config.php
   ```

   Edita `config/config.php` para que coincidan el host, puerto, nombre de la base de datos, usuario y contraseña de MySQL. La configuración de ejemplo usa `localhost`, puerto `3306`, base `emprendelocal`, usuario `root` y contraseña vacía. Ajusta también `BASE_URL` si la dirección local es distinta.

5. Para habilitar Google OAuth, copia la plantilla:

   ```powershell
   copy config\google.example.php config\google.php
   ```

   Edita `config/google.php` con las credenciales creadas en Google Cloud Console. Configura en Google la URI de redirección `http://localhost/emprendelocal/auth/google_callback.php`, que debe coincidir exactamente con `GOOGLE_REDIRECT_URI`. No publiques ni compartas el archivo con tus credenciales. Sin credenciales, el resto del sitio funciona y el acceso con Google muestra un aviso.

6. Abre [http://localhost/emprendelocal](http://localhost/emprendelocal).
7. Para presentar y explorar los archivos de texto publicados en GitHub, abre [http://localhost/emprendelocal/index.html](http://localhost/emprendelocal/index.html). En Vercel, la página está disponible en `/index.html`.

## Cuentas de prueba

La instalación nueva incluye estas cuentas:

| Rol / estado | Plan / tienda | Correo | Contraseña |
|---|---|---|---|
| Administrador | — | `admin@emprendelocal.pe` | `admin123` |
| Emprendedora activa | Gratis · Textiles Cañete | `maria@emprendelocal.pe` | `emprendedor123` |
| Emprendedor activo | Impulso · TecnoCañete | `carlos@emprendelocal.pe` | `emprendedor123` |
| Emprendedora activa | Premium · Cañete Natural | `elena@emprendelocal.pe` | `emprendedor123` |
| Emprendedora pendiente de aprobación | Gratis · Sabores de Cañete | `rosa@emprendelocal.pe` | `emprendedor123` |
| Cliente | — | `ana@emprendelocal.pe` | `cliente123` |
| Cliente | — | `luis@emprendelocal.pe` | `cliente123` |

Son credenciales de demostración; no las uses en un entorno público.

Los planes son demostrativos: **Gratis** admite hasta 10 productos, **Impulso** hasta 30 y **Premium** no limita el catálogo. Las suscripciones y pagos de planes no realizan cobros reales.

## Estructura de carpetas

- `admin/`: panel y herramientas de administración.
  - `panel.php`: resumen y actividad reciente.
  - `tiendas.php`: aprobación y activación de tiendas.
  - `usuarios.php`: búsqueda y filtros de cuentas.
  - `pedidos.php`: consulta y filtro de pedidos.
  - `calificaciones.php`: opiniones y promedio de puntuaciones.
  - `promociones.php`: promociones vigentes, programadas y vencidas.
- `api/`: endpoints usados por la interfaz, como las acciones del carrito.
- `assets/`: hojas de estilo, JavaScript e imágenes.
- `auth/`: registro, inicio y cierre de sesión.
- `cliente/`: checkout, historial de pedidos y calificaciones.
- `config/`: plantillas de configuración y conexión a la base de datos. Los archivos locales con credenciales no se deben publicar.
- `docs/`: casos de prueba del proyecto.
- `emprendedor/`: panel, productos, tienda y pedidos del emprendedor.
- `includes/`: funciones, layout AdminLTE, cabecera y control de autenticación compartidos.
- `sql/`: esquema de la base de datos y datos de prueba.

## Paneles privados

Los paneles usan AdminLTE 3.2 con una barra lateral para cambiar de apartado sin volver al diseño público:

- El administrador tiene secciones independientes para el resumen, tiendas, usuarios, pedidos, opiniones y promociones. La gestión de tiendas permite aprobar o activar/desactivar tiendas; las demás secciones son vistas de consulta.
- El emprendedor puede entrar a su resumen, administrar productos, revisar pedidos y editar la información de su tienda. Al crear o editar un producto, se conserva la misma navegación lateral.
- El stock que se muestra en el catálogo, carrito y panel se consulta desde MySQL. Al confirmar la compra, el servidor vuelve a validar el stock, descuenta las unidades en la misma transacción del pedido y cancela la operación completa si algo falla. La cancelación de un pedido pendiente por el cliente, o la cancelación desde el panel de tienda, devuelve el stock una sola vez.

## Cómo explicar el inicio de sesión con Google

- `config/google.example.php` es la plantilla de credenciales. Se copia como `config/google.php`, que no se publica.
- `auth/google_login.php` crea un valor aleatorio `state`, lo guarda en la sesión y redirige al usuario a Google con el ID de cliente, la URL de retorno y los permisos solicitados.
- `auth/google_callback.php` recibe el código de Google, comprueba el `state`, intercambia el código por un token usando cURL y consulta con ese token el correo y el perfil del usuario.
- El callback solo acepta correos verificados. Luego busca la cuenta en la base de datos, la vincula o crea un cliente nuevo, inicia la sesión y redirige según su rol.

No se necesita Composer ni una biblioteca de terceros para este flujo. Para probar Google hay que configurar las credenciales en Google Cloud Console y registrar la misma URL de retorno que figura en `config/google.php`.

## Probar el flujo de compra y pedido

1. Inicia sesión en `auth/login.php` como cliente con `ana@emprendelocal.pe` y `cliente123`.
2. Abre una tienda activa, añade un producto disponible al carrito y continúa a confirmar el pedido.
3. Selecciona recojo en tienda o delivery, completa el teléfono y, si corresponde, la dirección. Confirma el pedido. El pago es demostrativo y se coordina directamente con la tienda.
4. Cierra la sesión e inicia sesión como emprendedor de esa tienda. Por ejemplo, María (`maria@emprendelocal.pe` / `emprendedor123`) administra Textiles Cañete.
5. En el panel, abre **Pedidos**. Verifica que aparezca el pedido y cambia su estado, por ejemplo, de **Pendiente** a **Confirmado** o **En preparación**.
6. Inicia sesión de nuevo como cliente y abre **Mis pedidos** para comprobar el estado actualizado.

Si el carrito incluye productos de más de una tienda, el checkout crea un pedido independiente para cada tienda.

La guía extendida de comprobaciones, incluida la compra, devolución de stock, instalación nueva y migración repetible, está en [docs/casos_de_prueba.md](docs/casos_de_prueba.md).

## Limitaciones conocidas y mejoras futuras

- Los pagos no se procesan en línea: el pedido es demostrativo y el cliente coordina el pago con la tienda.
- Google OAuth requiere credenciales propias y que la URI de redirección coincida con la configuración del proyecto en Google Cloud.
- El proyecto está preparado para ejecutarse localmente con Laragon; publicarlo requiere configurar adecuadamente el servidor y proteger las credenciales.
- Mejoras futuras: integrar pagos reales y desarrollar promociones cruzadas entre tiendas.
