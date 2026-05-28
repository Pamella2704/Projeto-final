<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    header("Location: cadastrar_usuario.php");
    exit();
}

define('UPLOAD_DIR',      __DIR__ . '/uploads/');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); 
define('ALLOWED_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jogo_titulo      = trim($_POST['jogo_titulo']      ?? '');
    $trofeu_nome      = trim($_POST['trofeu_nome']      ?? '');
    $plataforma       = trim($_POST['plataforma']       ?? '');
    $estrategia_texto = trim($_POST['estrategia_texto'] ?? '');

    if (empty($jogo_titulo) || empty($trofeu_nome) || empty($plataforma) || empty($estrategia_texto)) {
        $erro = "Todos os campos de texto são obrigatórios.";

    } elseif (!isset($_FILES['printscreen']) || $_FILES['printscreen']['error'] !== UPLOAD_ERR_OK) {
        $erro = "Erro no envio da imagem. Tente novamente.";

    } elseif ($_FILES['printscreen']['size'] > UPLOAD_MAX_BYTES) {
        $erro = "A imagem deve ter no máximo 5 MB.";

    } else {
        $arquivo = $_FILES['printscreen'];

        $finfo     = new finfo(FILEINFO_MIME_TYPE);
        $mime_real = $finfo->file($arquivo['tmp_name']);

        if (!array_key_exists($mime_real, ALLOWED_MIMES)) {
            $erro = "Formato de imagem inválido. Envie JPEG, PNG, GIF ou WebP.";
        } else {

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            $extensao         = ALLOWED_MIMES[$mime_real];
            $novo_nome        = bin2hex(random_bytes(16)) . '.' . $extensao;
            $caminho_destino  = UPLOAD_DIR . $novo_nome;
            $caminho_relativo = 'uploads/' . $novo_nome;

            if (!move_uploaded_file($arquivo['tmp_name'], $caminho_destino)) {
                $erro = "Não foi possível salvar a imagem. Tente novamente.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO guias_comunidade
                        (jogo_titulo, trofeu_nome, plataforma, estrategia_texto, caminho_printscreen)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("sssss", $jogo_titulo, $trofeu_nome, $plataforma, $estrategia_texto, $caminho_relativo);

                if ($stmt->execute()) {
                    header("Location: index.php?msg=sucesso_cad");
                    exit();
                } else {
                    unlink($caminho_destino);
                    error_log("Erro ao inserir guia: " . $conn->error);
                    $erro = "Erro interno ao salvar o guia. Tente novamente mais tarde.";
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
    <title>Compartilhar Guia - Comunidade</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="logo-area">
            <span class="icon-controle">💡</span>
            <h1>AJUDE A COMUNIDADE</h1>
        </div>
        <nav class="menu-links">
            <a href="index.php">Voltar ao Mural</a>
        </nav>
    </header>

    <main class="container-form">

        <?php if (isset($erro)): ?>
            <p class="alerta-erro" style="color: #ff007f; text-align: center; margin-bottom: 15px; font-weight: bold;">
                <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form action="cadastrar.php" method="POST" enctype="multipart/form-data" id="formGuiaComunidade">

            <div class="campo">
                <label for="jogo_titulo">Nome do Jogo:</label>
                <input type="text" name="jogo_titulo" id="jogo_titulo"
                       placeholder="Ex: Elden Ring"
                       maxlength="100"
                       value="<?php echo htmlspecialchars($_POST['jogo_titulo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       required>
            </div>

            <div class="campo">
                <label for="trofeu_nome">Nome do Troféu / Conquista:</label>
                <input type="text" name="trofeu_nome" id="trofeu_nome"
                       placeholder="Ex: Senhor de Elden"
                       maxlength="100"
                       value="<?php echo htmlspecialchars($_POST['trofeu_nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       required>
            </div>

            <div class="campo">
                <label for="plataforma">Plataforma:</label>
                <input type="text" name="plataforma" id="plataforma"
                       placeholder="Ex: PS5"
                       maxlength="30"
                       value="<?php echo htmlspecialchars($_POST['plataforma'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       required>
            </div>

            <div class="campo">
                <label for="estrategia_texto">Estratégia:</label>
                <textarea name="estrategia_texto" id="estrategia_texto"
                          rows="5" maxlength="2000"
                          required><?php echo htmlspecialchars($_POST['estrategia_texto'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="campo">
                <label for="printscreen">Imagem <small style="color:#888;">(JPEG, PNG, GIF ou WebP — máx. 5 MB)</small>:</label>
                <input type="file" name="printscreen" id="printscreen"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       required>
            </div>

            <button type="submit">Publicar Guia no Mural</button>
        </form>
    </main>
</body>
</html>