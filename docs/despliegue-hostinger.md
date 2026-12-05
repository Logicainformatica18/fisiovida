# Despliegue en Hostinger

> Guía breve. La guía completa (estructura, .env de producción, cron, permisos)
> se ampliará al final del proyecto.

## Cómo funciona

- Hostinger despliega desde GitHub (rama `main`) en `public_html`.
- El `.htaccess` de la raíz envía internamente todas las peticiones a `public/`
  y niega cualquier ruta que empiece con punto (`.env`, `.git/`…). Sin
  `mod_rewrite` deniega todo.
- `public/.htaccess` es el estándar de Laravel y además fuerza HTTPS.
- Los assets van compilados en `public/build` (el servidor no necesita Node):
  ejecutar **`npm run build` antes de cada commit**.

## Comprobación después de cada despliegue

Cambia `DOMINIO` por el dominio real. Las cuatro primeras deben responder
**403 o 404** (nunca 200):

```bash
curl -s -o /dev/null -w "%{http_code}  /.env\n"                   https://DOMINIO/.env
curl -s -o /dev/null -w "%{http_code}  /composer.json\n"          https://DOMINIO/composer.json
curl -s -o /dev/null -w "%{http_code}  /storage/logs/laravel.log\n" https://DOMINIO/storage/logs/laravel.log
curl -s -o /dev/null -w "%{http_code}  /.git/config\n"            https://DOMINIO/.git/config
```

Además:

- [ ] `http://DOMINIO/login` redirige (301) a `https://DOMINIO/login`.
- [ ] `https://DOMINIO/login` carga con estilos (assets de `public/build`).
- [ ] Iniciar sesión y abrir un paciente funciona (rutas de Laravel).
- [ ] En un consentimiento con documento, **Ver documento** abre el archivo
      (URL firmada).
- [ ] Administración → Configuración → Servidor: cron "Funcionando" y límites
      de subida en verde.
