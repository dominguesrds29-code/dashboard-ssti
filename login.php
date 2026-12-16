<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = sanitizeAuth((string) ($_POST['usuario'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($loginInput !== '' && $senha !== '') {
        try {
            $db = getAuthDbConnection();

            // Identificar dinamicamente a tabela de seções (mesmo padrão SECSA)
            $secTable = 'sections';
            $secCol = 'name';
            try {
                $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('sections', $tables, true)) {
                    $secTable = 'sections';
                } elseif (in_array('secoes', $tables, true)) {
                    $secTable = 'secoes';
                }

                $cols = $db->query("SHOW COLUMNS FROM `$secTable`")->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('name', $cols, true)) {
                    $secCol = 'name';
                } elseif (in_array('nome', $cols, true)) {
                    $secCol = 'nome';
                } elseif (in_array('sigla', $cols, true)) {
                    $secCol = 'sigla';
                }
            } catch (Throwable $e) {
                // fallback silencioso
            }

            $cleanLogin = str_replace(['.', '-', '/', ' '], '', $loginInput);

            $stmt = $db->prepare("
                SELECT u.*,
                       COALESCE(s.`$secCol`, 'Sem Seção') AS secao_nome
                FROM users u
                LEFT JOIN `$secTable` s ON u.section_id = s.id
                WHERE (
                    u.saram = ?
                    OR REPLACE(REPLACE(REPLACE(u.saram, '.', ''), '-', ''), ' ', '') = ?
                    OR u.email = ?
                    OR u.war_name = ?
                    OR u.name = ?
                )
                AND u.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([$loginInput, $cleanLogin, $loginInput, $loginInput, $loginInput]);
            $user = $stmt->fetch();

            if ($user && password_verify($senha, (string) $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_saram'] = $user['saram'] ?? '';
                $_SESSION['user_email'] = $user['email'] ?? '';
                $_SESSION['user_nome'] = formatarNomeMilitarAuth($user);
                $_SESSION['user_secao_id'] = $user['section_id'] ?? null;
                $_SESSION['user_secao'] = $user['secao_nome'] ?? 'SSTI';
                $_SESSION['user_is_admin'] = !empty($user['is_admin']) && (int) $user['is_admin'] === 1;

                header('Location: index.php');
                exit;
            }

            $error = 'SARAM, E-mail, Nome ou senha incorretos.';
        } catch (PDOException $e) {
            $error = 'Erro na base de autenticação: ' . $e->getMessage();
        }
    } else {
        $error = 'Por favor, preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logon — Painel Operacional SSTI | DTCEA-SJ</title>
    <style>
        :root {
            --primary: #002F6C;
            --primary-dark: #001F4C;
            --primary-light: #1E4E8C;
            --accent: #FEC111;
            --bg: #F0F4FA;
            --card-bg: #FFFFFF;
            --text: #1E293B;
            --text-muted: #64748B;
            --border: #CBD5E1;
            --danger: #DC2626;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 50%, #0a4ebd 100%);
            font-family: "Inter", "Segoe UI", system-ui, sans-serif;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 410px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }
        .login-header {
            background: var(--primary-dark);
            color: #ffffff;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px solid var(--accent);
        }
        .login-header img {
            height: 52px;
            width: auto;
            object-fit: contain;
        }
        .login-header .kicker {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #93C5FD;
        }
        .login-header h1 {
            font-size: 1.12rem;
            font-weight: 800;
            margin-top: 2px;
        }
        .login-header p {
            font-size: 0.78rem;
            color: #CBD5E1;
        }
        .login-body {
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .error-box {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: var(--danger);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .form-group label {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text);
        }
        .form-group input {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            font-size: 0.9rem;
            font-family: inherit;
            background: #F8FAFC;
        }
        .form-group input:focus {
            outline: none;
            border-color: #0a4ebd;
            background: #FFFFFF;
        }
        .btn-submit {
            margin-top: 4px;
            padding: 11px;
            border: none;
            border-radius: 8px;
            background: var(--primary);
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-submit:hover {
            background: var(--primary-light);
        }
        .login-footer {
            text-align: center;
            font-size: 0.74rem;
            color: var(--text-muted);
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <img src="assets/img/dtcea_sj_logo.png" alt="Logo DTCEA-SJ">
            <div>
                <div class="kicker">Força Aérea Brasileira</div>
                <h1>DTCEA-SJ • SSTI</h1>
                <p>Painel Operacional de Tecnologia da Informação</p>
            </div>
        </div>
        <form method="POST" class="login-body" autocomplete="on">
            <?php if ($error !== ''): ?>
                <div class="error-box"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="usuario">SARAM, E-mail ou Nome de Guerra</label>
                <input type="text" id="usuario" name="usuario" required autofocus
                       value="<?= htmlspecialchars($_POST['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Ex: 1234567 ou nome.guerra">
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn-submit">Entrar no Painel</button>

            <div class="login-footer">
                Autenticação integrada à base de efetivo do DTCEA-SJ
            </div>
        </form>
    </div>
</body>
</html>
