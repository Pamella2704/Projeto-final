<?php
session_start();
include 'db.php';

if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['tentativas_login'])) {
    $_SESSION['tentativas_login']   = 0;
    $_SESSION['tentativas_inicio']  = time();
}

$bloqueado = false;
if ($_SESSION['tentativas_login'] >= 10) {
    $tempo_passado = time() - $_SESSION['tentativas_inicio'];
    if ($tempo_passado < 900) { 
        $bloqueado = true;
        $erro = "Muitas tentativas. Aguarde " . ceil((900 - $tempo_passado) / 60) . " minuto(s) e tente novamente.";
    } else {
        $_SESSION['tentativas_login']  = 0;
        $_SESSION['tentativas_inicio'] = time();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {

    $nome  = trim($_POST['nome_usuario']  ?? '');
    $email = trim($_POST['email_usuario'] ?? '');
    $senha = trim($_POST['senha_usuario'] ?? '');

    if (empty($nome) || empty($senha)) {
        $erro = "Por favor, preencha os campos obrigatórios (Nome e Senha).";

    } elseif (strlen($nome) < 3 || strlen($nome) > 50) {
        $erro = "O nome de usuário deve ter entre 3 e 50 caracteres.";

    } elseif (strlen($senha) < 8) {
        $erro = "A senha deve ter no mínimo 8 caracteres.";

    } else {
        $stmt = $conn->prepare("SELECT id, nome_usuario, email, senha FROM usuarios WHERE nome_usuario = ?");
        $stmt->bind_param("s", $nome);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $usuario = $result->fetch_assoc();

            if (password_verify($senha, $usuario['senha'])) {
                $_SESSION['tentativas_login']  = 0;
                $_SESSION['usuario_logado']    = true;
                $_SESSION['usuario_nome']      = $usuario['nome_usuario'];
                header("Location: index.php?msg=logado");
                exit();
            } else {
                $_SESSION['tentativas_login']++;
                $erro = "Nome de usuário ou senha incorretos.";
            }

        } else {
            if (empty($email)) {
                $erro = "O campo E-mail é obrigatório para novos cadastros.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erro = "Informe um endereço de e-mail válido.";
            } else {
                $stmt2 = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
                $stmt2->bind_param("s", $email);
                $stmt2->execute();
                $res_email = $stmt2->get_result();

                if ($res_email && $res_email->num_rows > 0) {
                    $erro = "Não foi possível criar a conta. Verifique os dados informados.";
                } else {
                    $senha_cripto = password_hash($senha, PASSWORD_DEFAULT);

                    $stmt3 = $conn->prepare("INSERT INTO usuarios (nome_usuario, email, senha) VALUES (?, ?, ?)");
                    $stmt3->bind_param("sss", $nome, $email, $senha_cripto);

                    if ($stmt3->execute()) {
                        $_SESSION['usuario_logado'] = true;
                        $_SESSION['usuario_nome']   = $nome;
                        header("Location: index.php?msg=cadastrado");
                        exit();
                    } else {
                        error_log("Erro ao criar usuário: " . $conn->error);
                        $erro = "Erro interno ao criar conta. Tente novamente mais tarde.";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Criar Conta / Login - Catálogo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="logo-area">
            <h1>CONEXÃO AO SISTEMA</h1>
        </div>
        <nav class="menu-links">
            <a href="index.php">Voltar ao Início</a>
        </nav>
    </header>

    <main class="container-form" style="max-width: 450px; margin: 60px auto;">
        <div class="instrucoes-comunidade" style="text-align: center;">
            <h3>Crie sua Conta</h3>
            <p>Insira seus dados para criar um perfil novo. Se já possuir cadastro, preencha seu Nome e Senha para entrar.</p>
        </div>

        <?php if (isset($erro)): ?>
            <p class="alerta-erro" style="color: #ff007f; text-align: center; margin-bottom: 15px; font-weight: bold;">
                <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form action="cadastrar_usuario.php" method="POST" id="formLoginUsuario" novalidate>

            <div class="campo">
                <label for="nome_usuario">Nome de Usuário / Gamertag:</label>
                <input type="text" name="nome_usuario" id="nome_usuario"
                       placeholder="Ex: Pamela_Gamer"
                       minlength="3" maxlength="50"
                       value="<?php echo htmlspecialchars($_POST['nome_usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       required
                       style="width: 100%; padding: 10px; background: #1a1a2e; border: 1px solid #333; color: #fff; border-radius: 4px;">
            </div>

            <div class="campo" style="margin-top: 15px;">
                <label for="email_usuario">E-mail <small style="color:#888;">(obrigatório para novos cadastros)</small>:</label>
                <input type="email" name="email_usuario" id="email_usuario"
                       placeholder="seu-email@email.com"
                       value="<?php echo htmlspecialchars($_POST['email_usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       style="width: 100%; padding: 10px; background: #1a1a2e; border: 1px solid #333; color: #fff; border-radius: 4px;">
            </div>

            <div class="campo" style="margin-top: 15px;">
                <label for="senha_usuario">Sua Senha <small style="color:#888;">(mínimo 8 caracteres)</small>:</label>
                <input type="password" name="senha_usuario" id="senha_usuario"
                       placeholder="Digite sua senha"
                       minlength="8"
                       required
                       style="width: 100%; padding: 10px; background: #1a1a2e; border: 1px solid #333; color: #fff; border-radius: 4px;">
            </div>

            <?php if ($bloqueado ?? false): ?>
                <button type="submit" disabled
                    style="width: 100%; padding: 12px; background: rgba(255,0,127,0.1); border: 2px solid #ff007f; color: #ff007f; font-weight: bold; border-radius: 5px; cursor: not-allowed; margin-top: 25px;">
                    Acesso Temporariamente Bloqueado
                </button>
            <?php else: ?>
                <button type="submit"
                    style="width: 100%; padding: 12px; background: transparent; border: 2px solid #00f2fe; color: #00f2fe; font-weight: bold; border-radius: 5px; cursor: pointer; box-shadow: 0 0 10px rgba(0,242,254,0.2); transition: 0.3s; margin-top: 25px;">
                    Cadastrar / Entrar
                </button>
            <?php endif; ?>

        </form>
    </main>
</body>
</html>