<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    header("Location: cadastrar_usuario.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

define('UPLOAD_DIR',       __DIR__ . '/uploads/');
define('UPLOAD_MAX_BYTES',  5 * 1024 * 1024); // 5 MB
define('ALLOWED_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
]);

$guia = null;
$erro = null;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM guias_comunidade WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $guia = $result->fetch_assoc();
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Valida CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die("Ação não autorizada.");
    }

    $id               = intval($_POST['id']);
    $jogo_titulo      = trim($_POST['jogo_titulo']      ?? '');
    $trofeu_nome      = trim($_POST['trofeu_nome']      ?? '');
    $plataforma       = trim($_POST['plataforma']       ?? '');
    $estrategia_texto = trim($_POST['estrategia_texto'] ?? '');

    if (empty($jogo_titulo) || empty($trofeu_nome) || empty($plataforma) || empty($estrategia_texto)) {
        $erro = "Todos os campos de texto são obrigatórios.";
    } else {
        $stmt = $conn->prepare("SELECT caminho_printscreen FROM guias_comunidade WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();

        if (!$res || $res->num_rows === 0) {
            $erro = "Guia não encontrado.";
        } else {
            $registro          = $res->fetch_assoc();
            $caminho_atual     = $registro['caminho_printscreen'];
            $caminho_final     = $caminho_atual; // mantém a imagem antiga por padrão

            if (isset($_FILES['printscreen']) && $_FILES['printscreen']['error'] === UPLOAD_ERR_OK) {
                $arquivo = $_FILES['printscreen'];

                if ($arquivo['size'] > UPLOAD_MAX_BYTES) {
                    $erro = "A imagem deve ter no máximo 5 MB.";
                } else {

                    $finfo     = new finfo(FILEINFO_MIME_TYPE);
                    $mime_real = $finfo->file($arquivo['tmp_name']);

                    if (!array_key_exists($mime_real, ALLOWED_MIMES)) {
                        $erro = "Formato inválido. Envie JPEG, PNG, GIF ou WebP.";
                    } else {
                        if (!is_dir(UPLOAD_DIR)) {
                            mkdir(UPLOAD_DIR, 0755, true);
                        }

                        $extensao        = ALLOWED_MIMES[$mime_real];
                        $novo_nome       = bin2hex(random_bytes(16)) . '.' . $extensao;
                        $novo_caminho    = UPLOAD_DIR . $novo_nome;
                        $novo_relativo   = 'uploads/' . $novo_nome;

                        if (!move_uploaded_file($arquivo['tmp_name'], $novo_caminho)) {
                            $erro = "Não foi possível salvar a nova imagem.";
                        } else {
                            if (!empty($caminho_atual)) {
                                $caminho_real_antigo = realpath(__DIR__ . '/' . $caminho_atual);
                                $upload_dir_real     = realpath(UPLOAD_DIR);
                                if ($caminho_real_antigo && $upload_dir_real &&
                                    strpos($caminho_real_antigo, $upload_dir_real) === 0) {
                                    unlink($caminho_real_antigo);
                                }
                            }
                            $caminho_final = $novo_relativo;
                        }
                    }
                }
            }

            if (!$erro) {
                $stmt = $conn->prepare(
                    "UPDATE guias_comunidade
                     SET jogo_titulo = ?, trofeu_nome = ?, plataforma = ?,
                         estrategia_texto = ?, caminho_printscreen = ?
                     WHERE id = ?"
                );
                $stmt->bind_param("sssssi", $jogo_titulo, $trofeu_nome, $plataforma,
                                            $estrategia_texto, $caminho_final, $id);

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: index.php?msg=sucesso_edit");
                    exit();
                } else {
                    error_log("Erro ao atualizar guia: " . $conn->error);
                    $erro = "Erro interno ao salvar. Tente novamente mais tarde.";
                }
                $stmt->close();
            }

            $stmt = $conn->prepare("SELECT * FROM guias_comunidade WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $res2 = $stmt->get_result();
            if ($res2 && $res2->num_rows > 0) {
                $guia = $res2->fetch_assoc();
                $guia['jogo_titulo']      = $jogo_titulo;
                $guia['trofeu_nome']      = $trofeu_nome;
                $guia['plataforma']       = $plataforma;
                $guia['estrategia_texto'] = $estrategia_texto;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Editar Guia</title>
    <link rel="stylesheet" href="style.css">
</head>
<script src="validation.js"></script>
<body>
    <header class="navbar">
        <div class="logo-area">
            <h1>ATUALIZAR MEU GUIA</h1>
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

        <?php if ($guia): ?>
            <form action="editar.php?id=<?php echo (int)$guia['id']; ?>"
      method="POST" enctype="multipart/form-data"
      id="formGuiaComunidade" data-modo="edicao">

                <input type="hidden" name="id"
                       value="<?php echo (int)$guia['id']; ?>">
                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">


                <div class="campo">
                    <label for="jogo_titulo">Nome do Jogo:</label>
                    <input type="text" name="jogo_titulo" id="jogo_titulo"
                           maxlength="100"
                           value="<?php echo htmlspecialchars($guia['jogo_titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                           required>
                </div>

                <div class="campo">
                    <label for="trofeu_nome">Nome do Troféu:</label>
                    <input type="text" name="trofeu_nome" id="trofeu_nome"
                           maxlength="100"
                           value="<?php echo htmlspecialchars($guia['trofeu_nome'], ENT_QUOTES, 'UTF-8'); ?>"
                           required>
                </div>

                <div class="campo">
                    <label for="plataforma">Plataforma:</label>
                    <input type="text" name="plataforma" id="plataforma"
                           maxlength="30"
                           value="<?php echo htmlspecialchars($guia['plataforma'], ENT_QUOTES, 'UTF-8'); ?>"
                           required>
                </div>

                <div class="campo">
                    <label for="estrategia_texto">Estratégia:</label>
                    <textarea name="estrategia_texto" id="estrategia_texto"
                              rows="5" maxlength="2000"
                              required><?php echo htmlspecialchars($guia['estrategia_texto'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="campo">
                    <label>Imagem Atual:</label><br>
                    <?php
                        $img_src = (!empty($guia['caminho_printscreen']) && file_exists($guia['caminho_printscreen']))
                            ? htmlspecialchars($guia['caminho_printscreen'], ENT_QUOTES, 'UTF-8')
                            : 'assets/img-placeholder.png';
                    ?>
                    <img src="<?php echo $img_src; ?>"
                         alt="Imagem atual do guia"
                         width="150"
                         style="border-radius: 5px; margin-bottom: 10px;"
                         onerror="this.src='assets/img-placeholder.png'"><br>
                    <label for="printscreen">Nova imagem <small style="color:#888;">(JPEG, PNG, GIF ou WebP — máx. 5 MB — opcional)</small>:</label>
                    <input type="file" name="printscreen" id="printscreen"
                           accept="image/jpeg,image/png,image/gif,image/webp">
                </div>

                <button type="submit">Salvar Alterações</button>
            </form>
        <?php else: ?>
            <p>Guia não encontrado. <a href="index.php">Voltar ao mural.</a></p>
        <?php endif; ?>
    </main>
</body>
</html>