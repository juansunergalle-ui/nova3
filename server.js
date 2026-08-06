// Backend de autenticación con Google para Nova Community Store
require('dotenv').config();
const express = require('express');
const cors = require('cors');
const cookieParser = require('cookie-parser');
const jwt = require('jsonwebtoken');
const mysql = require('mysql2/promise');
const { OAuth2Client } = require('google-auth-library');

const app = express();

// ---------- Configuración ----------
const PORT = process.env.PORT || 3001;
const GOOGLE_CLIENT_ID = process.env.GOOGLE_CLIENT_ID;
const JWT_SECRET = process.env.JWT_SECRET;

// FRONTEND_ORIGIN admite uno o varios dominios separados por comas, ej:
// FRONTEND_ORIGIN=https://www.tusitio.com,https://tusitio.com
const origenesPermitidos = (process.env.FRONTEND_ORIGIN || '')
  .split(',')
  .map((s) => s.trim())
  .filter(Boolean);

if (!GOOGLE_CLIENT_ID || !JWT_SECRET) {
  console.error('Faltan variables de entorno: GOOGLE_CLIENT_ID y/o JWT_SECRET. Revisa el archivo .env');
  process.exit(1);
}

if (origenesPermitidos.length === 0 || origenesPermitidos.includes('*')) {
  // ¡IMPORTANTE! Un navegador NUNCA guarda una cookie de sesión (credentials:'include')
  // si el servidor responde con Access-Control-Allow-Origin: "*". Por eso, aunque el
  // backend generaba bien la cookie de 30 días, el navegador la descartaba y la sesión
  // parecía "no mantenerse". Hay que poner aquí el dominio EXACTO de tu web (con https://).
  console.warn(
    '⚠️  FRONTEND_ORIGIN no está configurado con un dominio real (está vacío o es "*"). ' +
    'Mientras esto no se corrija, las sesiones NO se mantendrán iniciadas en el navegador. ' +
    'Pon en tu .env algo como: FRONTEND_ORIGIN=https://www.tusitio.com'
  );
}

const googleClient = new OAuth2Client(GOOGLE_CLIENT_ID);

// ---------- Conexión a la base de datos ----------
// Estos valores vienen de tu cadena de conexión, ahora como variables de entorno (ver .env)
const pool = mysql.createPool({
  host: process.env.DB_HOST,
  port: Number(process.env.DB_PORT),
  database: process.env.DB_NAME,
  user: process.env.DB_USER,
  password: process.env.DB_PASSWORD,
  waitForConnections: true,
  connectionLimit: Number(process.env.DB_CONNECTION_LIMIT || 100),
  connectTimeout: Number(process.env.DB_CONNECT_TIMEOUT || 15000),
  enableKeepAlive: true,
  keepAliveInitialDelay: Number(process.env.DB_KEEPALIVE_DELAY || 60000),
  charset: 'utf8mb4'
});

async function inicializarBaseDeDatos() {
  await pool.query(`
    CREATE TABLE IF NOT EXISTS usuarios (
      id INT AUTO_INCREMENT PRIMARY KEY,
      google_id VARCHAR(255) UNIQUE NOT NULL,
      email VARCHAR(255) NOT NULL,
      nombre VARCHAR(255),
      username VARCHAR(60) UNIQUE,
      foto VARCHAR(500),
      creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
      ultimo_login DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  `);
  // Por si la tabla ya existía de antes de añadir username
  try {
    await pool.query(`ALTER TABLE usuarios ADD COLUMN username VARCHAR(60) UNIQUE`);
  } catch (e) {
    // ya existe la columna: no pasa nada
  }
  console.log('Tabla "usuarios" lista.');
}

// ---------- Middleware ----------
app.use(cors({
  origin: function (origin, callback) {
    // Sin origin = peticiones que no vienen de un navegador (curl, apps nativas, health checks)
    if (!origin) return callback(null, true);
    if (origenesPermitidos.includes(origin)) return callback(null, true);
    return callback(new Error('Origen no permitido por CORS: ' + origin));
  },
  credentials: true
}));
app.use(express.json());
app.use(cookieParser());

function crearSesion(res, usuario) {
  const token = jwt.sign(
    { id: usuario.id, email: usuario.email, nombre: usuario.nombre, username: usuario.username, foto: usuario.foto },
    JWT_SECRET,
    { expiresIn: '30d' }
  );
  // Tu web (frontend) y este backend viven en dominios distintos,
  // así que la cookie es "cross-site". Para que el navegador la
  // guarde y la reenvíe en cada fetch (incluso después de cerrar
  // la pestaña) necesita sameSite:'none' + secure:true. Con
  // sameSite:'lax' el navegador la descarta en peticiones fetch
  // entre dominios, así que la sesión "parecía" cerrarse aunque
  // la cookie siguiera viva 30 días.
  res.cookie('sesion', token, {
    httpOnly: true,
    secure: true, // obligatorio cuando sameSite es 'none'; tu backend en Render ya sirve por HTTPS
    sameSite: 'none',
    maxAge: 30 * 24 * 60 * 60 * 1000
  });
}

function requiereSesion(req, res, next) {
  const token = req.cookies.sesion;
  if (!token) return res.status(401).json({ error: 'No hay sesión activa' });
  try {
    req.usuario = jwt.verify(token, JWT_SECRET);
    next();
  } catch (e) {
    return res.status(401).json({ error: 'Sesión inválida o caducada' });
  }
}

// ---------- Rutas ----------

// Login / registro con Google
app.post('/api/auth/google', async (req, res) => {
  const { credential } = req.body;
  if (!credential) return res.status(400).json({ error: 'Falta el token de Google' });

  try {
    const ticket = await googleClient.verifyIdToken({
      idToken: credential,
      audience: GOOGLE_CLIENT_ID
    });
    const payload = ticket.getPayload();
    const googleId = payload.sub;
    const email = payload.email;
    const nombre = payload.name || email;
    const foto = payload.picture || null;

    // Upsert del usuario
    await pool.query(
      `INSERT INTO usuarios (google_id, email, nombre, foto, ultimo_login)
       VALUES (?, ?, ?, ?, NOW())
       ON DUPLICATE KEY UPDATE
         email = VALUES(email),
         nombre = VALUES(nombre),
         foto = VALUES(foto),
         ultimo_login = NOW()`,
      [googleId, email, nombre, foto]
    );

    const [filas] = await pool.query('SELECT * FROM usuarios WHERE google_id = ?', [googleId]);
    const usuario = filas[0];

    crearSesion(res, usuario);
    res.json({
      ok: true,
      necesitaUsername: !usuario.username,
      usuario: {
        id: usuario.id,
        email: usuario.email,
        nombre: usuario.nombre,
        username: usuario.username,
        foto: usuario.foto
      }
    });
  } catch (err) {
    console.error('Error verificando token de Google:', err.message);
    res.status(401).json({ error: 'Token de Google inválido' });
  }
});

// Elegir nombre de usuario (primera vez que inicia sesión)
app.post('/api/auth/username', requiereSesion, async (req, res) => {
  const { username } = req.body;
  const limpio = (username || '').trim();

  if (limpio.length < 3 || limpio.length > 20 || !/^[a-zA-Z0-9_]+$/.test(limpio)) {
    return res.status(400).json({ error: 'El nombre debe tener 3-20 caracteres (letras, números o _)' });
  }

  try {
    await pool.query('UPDATE usuarios SET username = ? WHERE id = ?', [limpio, req.usuario.id]);
    const [filas] = await pool.query('SELECT * FROM usuarios WHERE id = ?', [req.usuario.id]);
    const usuario = filas[0];
    crearSesion(res, usuario);
    res.json({
      ok: true,
      usuario: { id: usuario.id, email: usuario.email, nombre: usuario.nombre, username: usuario.username, foto: usuario.foto }
    });
  } catch (err) {
    if (err.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'Ese nombre de usuario ya está en uso' });
    }
    console.error('Error guardando username:', err.message);
    res.status(500).json({ error: 'No se pudo guardar el nombre de usuario' });
  }
});

// Comprobar sesión actual (para saber si ya está logueado al cargar la web)
app.get('/api/auth/me', requiereSesion, (req, res) => {
  res.json({ usuario: req.usuario, necesitaUsername: !req.usuario.username });
});

// Cerrar sesión
app.post('/api/auth/logout', (req, res) => {
  res.clearCookie('sesion', { httpOnly: true, secure: true, sameSite: 'none' });
  res.json({ ok: true });
});

app.get('/api/health', (req, res) => res.json({ ok: true }));

// ---------- Arranque ----------
inicializarBaseDeDatos()
  .then(() => {
    app.listen(PORT, () => console.log(`Servidor de autenticación escuchando en el puerto ${PORT}`));
  })
  .catch((err) => {
    console.error('No se pudo conectar a la base de datos:', err.message);
    process.exit(1);
  });
