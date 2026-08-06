# Backend de login con Google — Nova Community Store

## ⚠️ Importante sobre seguridad
Has compartido la contraseña de tu base de datos y tu Client ID de Google en un chat.
El Client ID no es secreto (va en el frontend, es normal), pero **la contraseña de la
base de datos sí lo es**. Recomendaciones:
- Cambia esa contraseña de la base de datos cuando termines de configurar todo esto.
- Nunca subas el archivo `.env` a GitHub ni a ningún repo público (ya incluye `.gitignore`).
- El archivo `.env` con las credenciales reales solo debe vivir en el servidor donde
  despliegues este backend (no en tu web estática).

## 1. Configura el origen autorizado en Google Cloud
En [Google Cloud Console](https://console.cloud.google.com/apis/credentials), edita tu
Client ID OAuth y añade:
- En **"Orígenes de JavaScript autorizados"**: el dominio de tu web (ej. `https://www.tusitio.com`)
- No hace falta URI de redirección para este flujo (usa Google Identity Services / One Tap)

## 2. Instala dependencias
```bash
cd backend
npm install
```

## 3. Revisa el archivo `.env`
Ya está generado con tus datos de conexión. Solo te falta cambiar:
```
FRONTEND_ORIGIN=https://www.tusitio.com
```

### ⚠️ Por qué esto es obligatorio para que las sesiones se mantengan iniciadas
Tu `.env` tenía `FRONTEND_ORIGIN=*`. Eso rompe el login persistente: un navegador
**nunca** guarda una cookie de sesión (`credentials:'include'`) si el servidor
responde `Access-Control-Allow-Origin: *`. El backend generaba bien la cookie de
30 días, pero el navegador la descartaba en el acto, así que cada recarga parecía
cerrar la sesión. Ya lo he corregido en `server.js` para que valide el origen
correctamente, pero **tienes que poner tu dominio real** en `FRONTEND_ORIGIN`
(puedes poner varios separados por comas, ej. con y sin `www`):
```
FRONTEND_ORIGIN=https://www.tusitio.com,https://tusitio.com
```
Después de cambiar el `.env`, reinicia/redeploy el backend para que tome el nuevo valor.

## 4. Pruébalo en local
```bash
npm start
```
Debería mostrar: `Servidor de autenticación escuchando en el puerto 3001`
y `Tabla "usuarios" lista.` (esto crea la tabla `usuarios` en tu base de datos
automáticamente si no existe).

## 5. Despliega el backend
Tu web estática (HTML/CSS/JS) puede seguir donde esté, pero este backend necesita
un servidor que ejecute Node.js 24/7. Opciones sencillas y con capa gratuita:
- [Render](https://render.com) → "New Web Service", conecta el repo, build command
  `npm install`, start command `npm start`, y copia las variables del `.env` en su
  panel de "Environment".
- [Railway](https://railway.app)
- Un VPS propio con PM2

Cuando lo tengas desplegado, tendrás una URL como `https://tu-backend.onrender.com`.

## 6. Conecta el frontend
En tu `index.html`, busca esta línea (dentro del `<script>` del sistema de login):
```js
const API_URL = 'https://TU-BACKEND.example.com';
```
Y sustitúyela por la URL real de tu backend desplegado.

## Qué hace el backend
- `POST /api/auth/google` — recibe el token de Google, lo verifica, crea o
  actualiza el usuario en la tabla `usuarios` y abre una sesión (cookie httpOnly).
- `GET /api/auth/me` — comprueba si hay sesión activa (se usa al cargar la página).
- `POST /api/auth/logout` — cierra la sesión.

La sesión se guarda como una cookie firmada (JWT), no se guarda contraseña alguna
porque el login es 100% delegado a Google.
