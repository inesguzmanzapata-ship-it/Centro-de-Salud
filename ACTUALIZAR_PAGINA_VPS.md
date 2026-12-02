# Cómo actualizar la página del Centro de Salud

## 1. Guarda el cambio y súbelo desde Visual Studio Code

Abre la carpeta oficial en la terminal PowerShell de Visual Studio Code y comprueba la rama:

```powershell
Set-Location 'C:\laragon\www\Centro-de-Salud'
git status -sb
```

La primera línea debe mostrar `integracion-sprint3...origin/integracion-sprint3`. Guarda el archivo con **Ctrl + S** y prueba el cambio en tu página local. En **Control de código fuente**, pulsa **+** junto a los archivos del cambio, escribe un mensaje descriptivo y pulsa **Commit**. Si ya hiciste el commit y ves `ahead 1`, pasa directamente al envío:

```powershell
git push origin integracion-sprint3
git log -1 --oneline
```

Anota el código corto del commit para comprobarlo en el VPS. Si hiciste el cambio directamente en GitHub y lo guardaste en esa misma rama, continúa con el paso 2.

## 2. Descarga la actualización en PuTTY

Abre PuTTY, escribe `desplieguesalud@209.159.159.252` en **Host Name**, selecciona **SSH**, puerto **22**, y pulsa **Open**. Ingresa tu contraseña. Si ya ves `desplieguesalud@vps3855317`, usa esa sesión.

```bash
cd /var/www/centro-salud
git status -sb
```

Comprueba que la rama sea `integracion-sprint3` y que siga a `origin/integracion-sprint3`. Descarga el cambio:

```bash
git pull --ff-only && git log -1 --oneline
```

El código del commit debe coincidir con el de Visual Studio Code o GitHub. Si Git avisa que sobrescribiría cambios locales, detente y revisa los archivos que menciona con `git diff -- nombre-del-archivo`. Conserva los cambios propios del servidor.

## 3. Aplica los pasos que correspondan al cambio

Ejecuta estos comandos **en PuTTY**, dentro de la carpeta del proyecto.

| Qué modificaste | Qué ejecutar |
| --- | --- |
| Texto o contenido de una vista Blade | `php8.4 artisan view:clear` |
| CSS, JavaScript o clases de Tailwind en una vista | `npm ci --include=dev && npm run build && php8.4 artisan view:clear`. Requiere Node.js y npm compatibles con el proyecto en el VPS. |
| Dependencias PHP de Composer | `php8.4 /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction` |
| Rutas o configuración de Laravel | `php8.4 artisan route:clear && php8.4 artisan config:clear` |
| Estructura de una tabla | Crea una migración nueva en tu PC y súbela. En el VPS, respalda la base de datos y revisa las pendientes con `php8.4 artisan migrate:status`. Cuando corresponda aplicarlas, ejecuta `php8.4 artisan migrate --force`. |

Si el cambio abarca varias filas, instala primero las dependencias necesarias. Laravel registra las migraciones ejecutadas: editar en Visual Studio Code una migración antigua que figura como `Ran` no modifica la tabla existente.

## 4. Comprueba el resultado

Abre la dirección pública del VPS, entra con el perfil que usa la pantalla modificada y pulsa **Ctrl + F5**. Por ejemplo, si cambiaste el texto de un botón del registro, abre el formulario de registro y busca ese texto.

Si PuTTY mostró `Already up to date` y esperabas un cambio, compara `git log -1 --oneline` en tu PC y en el VPS. Si coinciden, usa `git show --stat -1` para confirmar que ese commit incluye el archivo esperado. Si el cambio es visual, comprueba también que la compilación haya terminado correctamente.
