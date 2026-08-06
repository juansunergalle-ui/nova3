# 🚀 DEPLOYING NOVA CM TO ZAROZ CLOUD - COMPLETE GUIDE

## ⚡ Quick Start (3 pasos)

Si tienes SSH en Zaroz Cloud y Docker instalado, ejecuta esto:

```bash
# 1. Crear carpeta
mkdir -p ~/novacm && cd ~/novacm

# 2. Descargar archivos (o copiarlos manualmente)
# Copia todos los archivos de este paquete aquí

# 3. Iniciar
docker compose up -d --build
```

**¡Listo!** Tu sitio estará online en: `https://novacm.zone.mad.zaroz.cloud/`

---

## 📋 ARCHIVOS NECESARIOS

### OBLIGATORIOS:
- `Dockerfile` - Imagen con PHP 8 + Apache + MySQL drivers
- `compose.yaml` - Orquestación de contenedores
- `novacm-zone.conf` - Configuración de Apache para tu dominio
- `.dockerignore` - Archivos a ignorar
- `src/index.php` - Tu aplicación completa

### OPCIONALES (pero recomendados):
- `.env.production` - Variables de entorno
- `deploy.sh` - Script automático de despliegue
- `backup.sh` - Script de backup de BD
- `logs-monitor.sh` - Monitoreo de logs

---

## 🔑 VARIABLES CRÍTICAS

**En `compose.yaml`, cambia ANTES de desplegar:**

```yaml
# Línea 31-32: Root password (CAMBIAR!)
MYSQL_ROOT_PASSWORD: tu_password_root_super_seguro

# Línea 37: Password usuario (CAMBIAR!)
MYSQL_PASSWORD: tu_password_user_super_seguro
```

**Usa contraseñas fuertes en producción:**
```
Ejemplo: Abc123!@#XyZ789$%^defGHI
```

---

## 📁 ESTRUCTURA EN ZAROZ CLOUD

```
/home/usuario/novacm/
│
├── Dockerfile              ← Imagen Docker
├── compose.yaml            ← Orquestación
├── novacm-zone.conf       ← Config Apache
├── .dockerignore          ← Archivos ignorar
├── .env.production        ← Variables (opcional)
│
├── deploy.sh              ← Script despliegue (opcional)
├── backup.sh              ← Script backup (opcional)
├── logs-monitor.sh        ← Script logs (opcional)
│
└── src/
    └── index.php          ← Tu aplicación
```

---

## 🛠️ INSTALACIÓN PASO A PASO

### Paso 1: Conectar por SSH a Zaroz Cloud
```bash
ssh usuario@tu-servidor.mad.zaroz.cloud
# Ingresa tu contraseña
```

### Paso 2: Crear carpeta del proyecto
```bash
mkdir -p ~/novacm
cd ~/novacm
```

### Paso 3: Crear/Copiar los archivos

**Opción A: Copiar archivos manualmente**
- Sube todos los archivos vía SFTP o panel web de Zaroz Cloud

**Opción B: Crear archivos en servidor** (con nano o vi)
```bash
# Crear el Dockerfile
nano Dockerfile
# Pega el contenido, luego Ctrl+O, Enter, Ctrl+X

# Crear compose.yaml
nano compose.yaml
# Pega el contenido, luego Ctrl+O, Enter, Ctrl+X

# Y así con los demás archivos...
```

### Paso 4: Cambiar permisos de scripts (si los usas)
```bash
chmod +x deploy.sh backup.sh logs-monitor.sh
```

### Paso 5: IMPORTANTE - Editar compose.yaml
```bash
nano compose.yaml
```

Cambia líneas 31-32 y 37 con contraseñas fuertes:
```yaml
MYSQL_ROOT_PASSWORD: TuContraseñaRaíz123!@#
MYSQL_PASSWORD: TuContraseñaUsuario456!@#
```

Guarda: `Ctrl+O`, `Enter`, `Ctrl+X`

### Paso 6: Construir y desplegar
```bash
docker compose build
docker compose up -d
```

### Paso 7: Verificar que está online
```bash
docker ps
docker compose logs
```

Deberías ver:
- ✅ `novacm-server` - Running
- ✅ `novacm-db` - Running (healthy)

---

## 🌐 ACCESO A TU SITIO

Una vez online:

- **URL:** `https://novacm.zone.mad.zaroz.cloud/`
- **Registro:** Crear cuenta nueva
- **Login:** Iniciar sesión
- **Opiniones:** Dejar opiniones registradas en BD

---

## 📊 FUNCIONALIDADES ACTIVAS

### ✅ Registro de usuarios
```
- Username, Email, Contraseña
- Validación de datos
- Contraseñas con hash bcrypt
- Email y usuario únicos
```

### ✅ Login seguro
```
- Verificación de credenciales
- Sesiones persistentes
- Logout disponible
```

### ✅ Opiniones
```
- Solo usuarios logueados pueden comentar
- Se guardan en BD MySQL
- Se muestran las últimas 20
- Ordenadas por fecha
```

### ✅ Base de datos
```
Tabla: users
- id (INT PRIMARY KEY)
- username (VARCHAR UNIQUE)
- email (VARCHAR UNIQUE)
- password (VARCHAR hash)
- created_at (TIMESTAMP)

Tabla: opinions
- id (INT PRIMARY KEY)
- user_id (INT FOREIGN KEY)
- opinion (TEXT)
- created_at (TIMESTAMP)
```

---

## 🔧 COMANDOS ÚTILES (Zaroz Cloud SSH)

### Ver estado
```bash
docker ps
docker ps -a
```

### Ver logs en tiempo real
```bash
docker compose logs -f
docker compose logs -f server
docker compose logs -f db
```

### Reiniciar
```bash
docker compose restart
```

### Detener sin eliminar datos
```bash
docker compose stop
```

### Reanudar
```bash
docker compose start
```

### Apagar completamente (PIERDE DATOS SI NO HAY BACKUP)
```bash
docker compose down
```

### Acceder a MySQL
```bash
docker exec -it novacm-db mysql -u novacm_user -p novacm
# Contraseña: (la que pusiste en compose.yaml)
```

### Ver datos de usuarios
```bash
docker exec -it novacm-db mysql -u novacm_user -p novacm -e "SELECT * FROM users;"
```

### Ver opiniones
```bash
docker exec -it novacm-db mysql -u novacm_user -p novacm -e "SELECT * FROM opinions;"
```

---

## 💾 BACKUP Y RESTAURACIÓN

### Backup de la BD
```bash
docker exec novacm-db mysqldump -u novacm_user -p novacm_pass novacm > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restaurar desde backup
```bash
docker exec -i novacm-db mysql -u novacm_user -p novacm_pass novacm < backup_20240805_120000.sql
```

---

## 🐛 TROUBLESHOOTING

### "Error: No space left on device"
```bash
docker system prune -a
df -h  # Ver espacio disponible
```

### "Connection refused - Cannot reach db"
```bash
docker compose logs db
docker compose restart db
```

### "Port 80 already in use"
Cambiar en `compose.yaml`:
```yaml
ports:
  - "8080:80"  # Usar puerto 8080 en lugar de 80
```

Luego: `docker compose up -d`

### "MySQL not initializing"
```bash
docker compose down -v  # Elimina volumen
docker compose up -d    # Recrea todo (perderá datos!)
```

### "Website not accessible"
```bash
# 1. Verificar DNS apunta a Zaroz Cloud
# 2. Verificar firewall permite puerto 80
# 3. Ver logs: docker compose logs
# 4. Reiniciar: docker compose restart
```

---

## 🔐 SEGURIDAD

### ✅ Ya implementado:
- Hash bcrypt para contraseñas
- Escapado HTML (XSS prevention)
- Prepared statements (SQL injection prevention)
- Sesiones seguras

### 📋 TODO de seguridad:
- [ ] Usar HTTPS (SSL/TLS) en Zaroz Cloud
- [ ] Cambiar contraseñas MySQL en producción
- [ ] No subir `.env` a Git
- [ ] Hacer backups regulares
- [ ] Monitorear logs de errores
- [ ] Actualizar PHP/MySQL regularmente

---

## 📞 SOPORTE

### Si algo falla:

1. **Ver logs:**
   ```bash
   docker compose logs -f
   ```

2. **Reiniciar contenedores:**
   ```bash
   docker compose restart
   ```

3. **Resetear todo (PERDERÁ DATOS):**
   ```bash
   docker compose down -v
   docker compose up -d --build
   ```

4. **Contactar Zaroz Cloud:** support@zaroz.cloud

### Documentación:
- Docker: https://docs.docker.com/
- MySQL: https://dev.mysql.com/doc/
- PHP: https://www.php.net/manual/
- Apache: https://httpd.apache.org/docs/

---

## ✅ CHECKLIST PRE-DESPLIEGUE

- [ ] SSH funciona en Zaroz Cloud
- [ ] Docker está instalado (`docker --version`)
- [ ] Docker Compose está instalado (`docker compose version`)
- [ ] Cambié contraseñas en `compose.yaml`
- [ ] Archivos están en `/home/usuario/novacm/`
- [ ] Puerto 80 disponible o cambié puerto en compose.yaml
- [ ] Dominio `novacm.zone.mad.zaroz.cloud` apunta a servidor
- [ ] Hice backup de datos existentes

---

## 🎉 DESPUÉS DE DESPLEGAR

1. Visita: `https://novacm.zone.mad.zaroz.cloud/`
2. Crea una cuenta de prueba
3. Inicia sesión
4. Deja una opinión
5. Verifica que aparece en la lista

**¡Listo! Tu sitio está online con BD activa, login y opiniones.** 🚀

---

**Creado para:** Nova CM  
**Hosting:** Zaroz Cloud  
**Dominio:** novacm.zone.mad.zaroz.cloud  
**Stack:** Docker + PHP 8 + Apache + MySQL 8
