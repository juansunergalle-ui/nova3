<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova CM - Zaroz Cloud</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f4f4f4;
        }
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 60px 20px;
        }
        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h2 {
            color: #667eea;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
        }
        button {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            width: 100%;
        }
        button:hover {
            background: #764ba2;
        }
        .opinions {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .opinion-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .opinion-item strong {
            color: #667eea;
        }
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        .user-info {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .logout-btn {
            background: #dc3545;
            margin-top: 10px;
        }
        .logout-btn:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <header>
        <h1>Nova CM</h1>
        <p>Alojado en Zaroz Cloud con Docker</p>
    </header>

    <div class="container">
        <?php
        session_start();
        
        // Configuración de base de datos
        $db_host = getenv('DB_HOST') ?: 'db';
        $db_port = getenv('DB_PORT') ?: 3306;
        $db_name = getenv('DB_NAME') ?: 'novacm';
        $db_user = getenv('DB_USER') ?: 'novacm_user';
        $db_pass = getenv('DB_PASSWORD') ?: 'novacm_pass';

        try {
            $pdo = new PDO(
                "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
                $db_user,
                $db_pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (PDOException $e) {
            echo '<div class="message error">Error de conexión a la base de datos</div>';
            exit;
        }

        // Crear tablas si no existen
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(50) UNIQUE NOT NULL,
                    email VARCHAR(100) UNIQUE NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS opinions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    opinion TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id)
                )
            ");
        } catch (PDOException $e) {
            echo '<div class="message error">Error creando tablas: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }

        // Procesar registro
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'register') {
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            if ($username && $email && $password) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                    $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    echo '<div class="message success">¡Registro exitoso! Ahora inicia sesión.</div>';
                } catch (PDOException $e) {
                    echo '<div class="message error">Error en el registro. El usuario o email ya existe.</div>';
                }
            } else {
                echo '<div class="message error">Completa todos los campos.</div>';
            }
        }

        // Procesar login
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'login') {
            $username = $_POST['login_user'] ?? '';
            $password = $_POST['login_pass'] ?? '';

            if ($username && $password) {
                try {
                    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user && password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        echo '<div class="message success">¡Bienvenido ' . htmlspecialchars($user['username']) . '!</div>';
                    } else {
                        echo '<div class="message error">Usuario o contraseña incorrectos.</div>';
                    }
                } catch (PDOException $e) {
                    echo '<div class="message error">Error en el login.</div>';
                }
            }
        }

        // Procesar logout
        if (isset($_POST['logout'])) {
            session_destroy();
            $_SESSION = [];
            echo '<div class="message success">Sesión cerrada.</div>';
        }

        // Procesar opinión
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'opinion') {
            if (!isset($_SESSION['user_id'])) {
                echo '<div class="message error">Debes iniciar sesión para dejar una opinión.</div>';
            } else {
                $opinion = $_POST['opinion'] ?? '';
                if ($opinion) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO opinions (user_id, opinion) VALUES (?, ?)");
                        $stmt->execute([$_SESSION['user_id'], $opinion]);
                        echo '<div class="message success">¡Tu opinión ha sido registrada!</div>';
                    } catch (PDOException $e) {
                        echo '<div class="message error">Error al guardar la opinión.</div>';
                    }
                } else {
                    echo '<div class="message error">Escribe tu opinión.</div>';
                }
            }
        }
        ?>

        <div class="content">
            <!-- LOGIN -->
            <div class="card">
                <h2>Iniciar Sesión</h2>
                <?php if (!isset($_SESSION['user_id'])): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label for="login_user">Usuario:</label>
                        <input type="text" id="login_user" name="login_user" required>
                    </div>
                    <div class="form-group">
                        <label for="login_pass">Contraseña:</label>
                        <input type="password" id="login_pass" name="login_pass" required>
                    </div>
                    <button type="submit">Inicia Sesión</button>
                </form>
                <?php else: ?>
                <div class="user-info">
                    <p><strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <form method="POST">
                        <input type="hidden" name="logout" value="1">
                        <button type="submit" class="logout-btn">Cerrar Sesión</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- REGISTRO -->
            <div class="card">
                <h2>Crear Cuenta</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="register">
                    <div class="form-group">
                        <label for="username">Usuario:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Contraseña:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit">Registrarse</button>
                </form>
            </div>
        </div>

        <!-- OPINIONES -->
        <div style="margin-bottom: 40px;">
            <div class="card">
                <h2>Dejar tu Opinión</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="opinion">
                    <div class="form-group">
                        <label for="opinion">Tu opinión:</label>
                        <textarea id="opinion" name="opinion" rows="4" placeholder="¿Qué piensas?" required></textarea>
                    </div>
                    <button type="submit">Enviar Opinión</button>
                </form>
            </div>
        </div>

        <!-- OPINIONES REGISTRADAS -->
        <div class="opinions">
            <h2>Opiniones Registradas</h2>
            <?php
            try {
                $stmt = $pdo->query("
                    SELECT u.username, o.opinion, o.created_at 
                    FROM opinions o 
                    JOIN users u ON o.user_id = u.id 
                    ORDER BY o.created_at DESC 
                    LIMIT 20
                ");
                $opinions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if ($opinions) {
                    foreach ($opinions as $op) {
                        echo '<div class="opinion-item">';
                        echo '<strong>' . htmlspecialchars($op['username']) . '</strong>';
                        echo ' - ' . date('d/m/Y H:i', strtotime($op['created_at'])) . '<br>';
                        echo htmlspecialchars($op['opinion']);
                        echo '</div>';
                    }
                } else {
                    echo '<p>Sin opiniones aún. ¡Sé el primero!</p>';
                }
            } catch (PDOException $e) {
                echo '<p>Error al cargar opiniones.</p>';
            }
            ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Nova CM - Todos los derechos reservados</p>
    </footer>
</body>
</html>
