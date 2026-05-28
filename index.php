<?php
session_start();
include 'db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_GET['acao']) && $_GET['acao'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {

    if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        header("Location: index.php");
        exit();
    }

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die("Ação não autorizada.");
    }

    $id = intval($_POST['excluir']);

    $stmt = $conn->prepare("SELECT caminho_printscreen FROM guias_comunidade WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $guia    = $res->fetch_assoc();
        $caminho = $guia['caminho_printscreen'];

        $upload_dir   = realpath(__DIR__ . '/uploads');
        $caminho_real = realpath($caminho);

        if ($caminho_real && $upload_dir && strpos($caminho_real, $upload_dir) === 0) {
            unlink($caminho_real);
        }
    }
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM guias_comunidade WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php");
    exit();
}

$pesquisa  = "";
$resultado = null;

if (isset($_GET['busca']) && !empty(trim($_GET['busca']))) {
    $pesquisa = trim($_GET['busca']);
    $like     = "%" . $pesquisa . "%";

    $stmt = $conn->prepare(
        "SELECT * FROM guias_comunidade
         WHERE jogo_titulo LIKE ? OR trofeu_nome LIKE ? OR plataforma LIKE ?
         ORDER BY id DESC"
    );
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conn->query("SELECT * FROM guias_comunidade ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de Troféus & Guias</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="logo-area">
            <h1>CATÁLOGO DE TROFÉUS & GUIAS</h1>
        </div>
        <nav class="menu-links">
            <a href="index.php" class="active">Início</a>
            <a href="cadastrar.php" class="btn-destaque-neon">Enviar Guia</a>
        </nav>
    </header>

    <div class="layout-principal">
        <main class="coluna-esquerda">

            <section class="banner-rotativo">
                <div class="banner-seta">&lt;</div>
                <div class="banner-conteudo">
                    <span class="banner-sub">Destaque da Semana:</span>
                    <h2>ELDEN RING</h2>
                </div>
                <div class="banner-seta">&gt;</div>
            </section>

            <section class="busca-container">
                <form action="index.php" method="GET" class="form-busca">
                    <input type="text" name="busca"
                           placeholder="Procurar jogo ou troféu..."
                           value="<?php echo htmlspecialchars($pesquisa, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit">Filtrar</button>
                </form>
            </section>

            <h2 class="secao-titulo">GUIAS ADICIONADOS</h2>

            <div class="grid-guias">
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($guia = $resultado->fetch_assoc()): ?>

                        <div class="card-guia" id="card_<?php echo (int)$guia['id']; ?>">

                            <div class="card-img">
                                <?php
                                    $img_src = (!empty($guia['caminho_printscreen']) && file_exists($guia['caminho_printscreen']))
                                        ? htmlspecialchars($guia['caminho_printscreen'], ENT_QUOTES, 'UTF-8')
                                        : 'assets/img-placeholder.png';
                                    $img_alt = htmlspecialchars($guia['trofeu_nome'], ENT_QUOTES, 'UTF-8');
                                ?>
                                <img src="<?php echo $img_src; ?>"
                                     alt="Screenshot do troféu: <?php echo $img_alt; ?>"
                                     onerror="this.src='assets/img-placeholder.png'">
                            </div>

                            <div class="card-info">
                                <span class="tag-plataforma"><?php echo htmlspecialchars($guia['plataforma'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="jogo-nome"><?php echo htmlspecialchars($guia['jogo_titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <h3>🏆 <?php echo htmlspecialchars($guia['trofeu_nome'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="estrategia-prev">
                                    <strong>Dica:</strong> <?php echo htmlspecialchars($guia['estrategia_texto'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                                <div class="status-platinado-box">
                                    <input type="checkbox"
                                           id="check_guia_<?php echo (int)$guia['id']; ?>"
                                           data-id="<?php echo (int)$guia['id']; ?>"
                                           class="check-platinado">
                                    <label id="label_guia_<?php echo (int)$guia['id']; ?>"
                                           for="check_guia_<?php echo (int)$guia['id']; ?>">
                                        Marcar como Platinado
                                    </label>
                                </div>

                                <div class="card-botoes">
                                    <a href="editar.php?id=<?php echo (int)$guia['id']; ?>" class="btn-editar">Editar</a>

                                    <?php if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true): ?>
                                        <form method="POST" action="index.php"
                                              class="form-excluir"
                                              style="display:inline;">
                                            <input type="hidden" name="excluir" value="<?php echo (int)$guia['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" class="btn-excluir">Remover</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="sem-resultados">Nenhum guia foi encontrado.</p>
                <?php endif; ?>
            </div>
        </main>

        <aside class="coluna-direita">
            <div class="sidebar-box">
                <?php if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true): ?>
                    <div class="perfil-logado-container" style="display:flex;flex-direction:column;gap:12px;">
                        <div class="perfil-mock" style="display:flex;align-items:center;gap:15px;">
                            <div class="avatar-mock" style="font-size:30px;background:rgba(255,255,255,0.1);padding:10px;border-radius:50%;">👤</div>
                            <div>
                                <h4 style="color:#00f2fe;font-size:14px;margin:0;">
                                    BEM-VINDO, <?php echo strtoupper(htmlspecialchars($_SESSION['usuario_nome'], ENT_QUOTES, 'UTF-8')); ?>!
                                </h4>
                                <p style="font-size:11px;color:#888;margin:5px 0 0 0;">Seu Perfil de Conquistas</p>
                            </div>
                        </div>
                        <a href="index.php?acao=logout"
                           class="btn-logout"
                           style="display:block;text-align:center;text-decoration:none;font-size:11px;font-weight:bold;color:#ff007f;background:rgba(255,0,127,0.1);border:1px solid #ff007f;padding:6px;border-radius:4px;">
                            Sair da Conta
                        </a>
                    </div>
                <?php else: ?>
                    <div class="perfil-deslogado" style="text-align:center;">
                        <h4 style="margin-bottom:15px;color:#fff;">ENTRE NA SUA CONTA</h4>
                        <a href="cadastrar_usuario.php"
                           class="btn-destaque-neon"
                           style="display:block;text-decoration:none;padding:12px;border:2px solid #ff007f;color:#ff007f;border-radius:5px;font-weight:bold;">
                            🎮 Criar Conta / Login
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <script>
    document.querySelectorAll('.check-platinado').forEach(function(checkbox) {
        const id    = checkbox.dataset.id;
        const label = document.getElementById('label_guia_' + id);
        const key   = 'platinado_' + id;

        if (localStorage.getItem(key) === '1') {
            checkbox.checked  = true;
            label.innerText   = 'Troféu conquistado!';
            label.style.color = '#00f2fe';
        }

        checkbox.addEventListener('change', function() {
            if (this.checked) {
                localStorage.setItem(key, '1');
                label.innerText   = 'Troféu conquistado!';
                label.style.color = '#00f2fe';
            } else {
                localStorage.removeItem(key);
                label.innerText   = 'Marcar como Platinado';
                label.style.color = '#888';
            }
        });
    });

    document.querySelectorAll('.form-excluir').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            const card = form.closest('.card-guia');
            const nome = card?.querySelector('.jogo-nome')?.textContent ?? 'este guia';

            if (form.dataset.confirmado === '1') return;

            event.preventDefault();

            if (card.querySelector('.confirm-banner')) return;

            const banner = document.createElement('div');
            banner.className = 'confirm-banner';
            banner.innerHTML =
                '<span>Remover <strong>' + nome + '</strong>?</span>' +
                '<div class="confirm-banner-btns">' +
                    '<button type="button" class="confirm-sim">Sim, remover</button>' +
                    '<button type="button" class="confirm-nao">Cancelar</button>' +
                '</div>';
            card.appendChild(banner);

            banner.querySelector('.confirm-sim').addEventListener('click', function() {
                form.dataset.confirmado = '1';
                banner.remove();
                form.submit();
            });

            banner.querySelector('.confirm-nao').addEventListener('click', function() {
                banner.remove();
            });
        });
    });
    </script>
</body>
</html>