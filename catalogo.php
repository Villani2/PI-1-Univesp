<?php
include('conexao.php'); // Conexão padrão

// Inicia a sessão se necessário (pode vir do cabeçalho se for incluído)
// session_start(); // Remova se cabecalho.php já inicia

// Preparar filtros dinâmicos
$condicoes = ["d.estoque > 0"]; // Exibir apenas produtos com estoque > 0 por padrão

if (!empty($_GET['busca'])) {
    $busca = mysqli_real_escape_string($conn, $_GET['busca']);
    $condicoes[] = "d.nome LIKE '%$busca%'";
}

if (!empty($_GET['categoria'])) {
    $categoria = (int) $_GET['categoria'];
    if ($categoria > 0) { // Apenas adicionar filtro se uma categoria válida for selecionada
        $condicoes[] = "d.categoria_id = $categoria";
    }
}

if (!empty($_GET['preco_min'])) {
    // Limpa e valida a entrada
    $preco_min_str = str_replace(',', '.', $_GET['preco_min']);
    if (is_numeric($preco_min_str)) {
       $preco_min = (float) $preco_min_str;
       $condicoes[] = "d.preco >= $preco_min";
    }
}

if (!empty($_GET['preco_max'])) {
    // Limpa e valida a entrada
     $preco_max_str = str_replace(',', '.', $_GET['preco_max']);
    if (is_numeric($preco_max_str)) {
       $preco_max = (float) $preco_max_str;
       $condicoes[] = "d.preco <= $preco_max";
    }
}


$condicaoFinal = implode(' AND ', $condicoes);
if (empty($condicaoFinal)) {
    $condicaoFinal = "1"; // Cláusula WHERE sempre verdadeira se não houver filtros
}


// Definir ordenação
$ordem = "d.nome ASC"; // padrão
if (!empty($_GET['ordenar'])) {
    switch ($_GET['ordenar']) {
        case 'nome_az':
            $ordem = "d.nome ASC";
            break;
        case 'nome_za':
            $ordem = "d.nome DESC";
            break;
        case 'preco_menor':
            $ordem = "d.preco ASC";
            break;
        case 'preco_maior':
            $ordem = "d.preco DESC";
            break;
        default:
            $ordem = "d.nome ASC"; // Padrão se valor inválido
            break;
    }
}

// Buscar produtos com filtros e ordenação - INCLUINDO ESTOQUE
// Removido o comentário PHP // dentro da string SQL
$sql = "SELECT d.id, d.nome, c.nome AS categoria, d.preco, d.descricao, d.imagem, d.estoque
        FROM doces d
        LEFT JOIN categorias c ON d.categoria_id = c.id
        WHERE $condicaoFinal
        ORDER BY $ordem";

$resultado = mysqli_query($conn, $sql);

// Verifica se houve erro na consulta
if (!$resultado) {
    die("Erro na consulta: " . mysqli_error($conn));
}


// Inclui o cabeçalho público (sem autenticação)
include 'cabecalho_publico.php';
?>
<div class="conteudo">
    <h1>Catálogo de Produtos</h1>

    <!-- FORMULÁRIO DE FILTROS -->
    <form method="GET" action="catalogo.php" class="catalogo-filter-form">
        
        <div class="form-row">
            <label for="busca">Buscar produto:</label>
            <input type="text" 
                   name="busca" 
                   id="busca"
                   placeholder="Digite o nome do produto..." 
                   value="<?php echo isset($_GET['busca']) ? htmlspecialchars($_GET['busca']) : ''; ?>">
        </div>

        <div class="form-row">
            <label for="categoria">Categoria:</label>
            <select name="categoria" id="categoria">
                <option value="">Todas as Categorias</option>
                <?php
                $queryCategorias = mysqli_query($conn, "SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome ASC");
                if ($queryCategorias) {
                     while($cat = mysqli_fetch_assoc($queryCategorias)):
                        $selected = (isset($_GET['categoria']) && $_GET['categoria'] == $cat['id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($cat['nome']); ?>
                        </option>
                    <?php endwhile;
                } else {
                     echo "<option value=''>Erro ao carregar categorias</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-row linha-horizontal">
            <div>
                <label for="preco_min">Preço mínimo:</label>
                <input type="number" 
                       name="preco_min" 
                       id="preco_min"
                       step="0.01"
                       placeholder="R$ 0,00" 
                       value="<?php echo isset($_GET['preco_min']) ? htmlspecialchars($_GET['preco_min']) : ''; ?>">
            </div>
            <div>
                <label for="preco_max">Preço máximo:</label>
                <input type="number" 
                       name="preco_max" 
                       id="preco_max"
                       step="0.01"
                       placeholder="R$ 999,99" 
                       value="<?php echo isset($_GET['preco_max']) ? htmlspecialchars($_GET['preco_max']) : ''; ?>">
            </div>
        </div>

        <div class="form-row">
            <label for="ordenar">Ordenar por:</label>
            <select name="ordenar" id="ordenar">
                <option value="">Padrão</option>
                <option value="nome_az" <?php echo (isset($_GET['ordenar']) && $_GET['ordenar'] == 'nome_az') ? 'selected' : ''; ?>>Nome (A → Z)</option>
                <option value="nome_za" <?php echo (isset($_GET['ordenar']) && $_GET['ordenar'] == 'nome_za') ? 'selected' : ''; ?>>Nome (Z → A)</option>
                <option value="preco_menor" <?php echo (isset($_GET['ordenar']) && $_GET['ordenar'] == 'preco_menor') ? 'selected' : ''; ?>>Menor Preço</option>
                <option value="preco_maior" <?php echo (isset($_GET['ordenar']) && $_GET['ordenar'] == 'preco_maior') ? 'selected' : ''; ?>>Maior Preço</option>
            </select>
        </div>

        <div class="form-row form-buttons-row">
            <input type="submit" value="Filtrar Produtos">
            <a href="catalogo.php">Limpar Filtros</a>
        </div>
    </form>

    <!-- CONTADOR DE RESULTADOS -->
    <?php 
    $total_produtos = mysqli_num_rows($resultado);
    $tem_filtros = !empty($_GET['busca']) || !empty($_GET['categoria']) || !empty($_GET['preco_min']) || !empty($_GET['preco_max']) || !empty($_GET['ordenar']);
    ?>
    <div class="contador-resultados">
        <?php if ($tem_filtros): ?>
            <p>📦 <strong><?php echo $total_produtos; ?></strong> produto(s) encontrado(s) com os filtros aplicados</p>
        <?php else: ?>
            <p>📦 Exibindo <strong><?php echo $total_produtos; ?></strong> produto(s) disponíveis</p>
        <?php endif; ?>
    </div>

    <!-- GRID DE PRODUTOS -->
    <div class="produtos">
    <?php if (mysqli_num_rows($resultado) > 0): ?>
        <?php while($produto = mysqli_fetch_assoc($resultado)): ?>
            <div class="produto">
                <?php
                    // Lógica para exibir a imagem (produto ou categoria padrão)
                    $caminho_imagem = "imagens/categorias/default.png"; // Imagem padrão

                    if (!empty($produto['imagem'])) {
                        $caminho_imagem_produto = "imagens/" . htmlspecialchars($produto['imagem']);
                         if (file_exists($caminho_imagem_produto)) {
                             $caminho_imagem = $caminho_imagem_produto;
                         }
                    } elseif (!empty($produto['categoria'])) {
                        // Lógica para imagem de categoria (semelhante ao que você tinha)
                        $categoria_slug = strtolower(trim($produto['categoria']));
                        $categoria_slug = str_replace(
                            ['á','à','â','ã','é','è','ê','í','ì','î','ó','ò','ô','õ','ú','ù','û','ç',' '],
                            ['a','a','a','a','e','e','e','i','i','i','o','o','o','o','u','u','u','c','_'],
                            $categoria_slug
                        );
                        $caminho_imagem_categoria = "imagens/categorias/{$categoria_slug}.png";
                        if (file_exists($caminho_imagem_categoria)) {
                            $caminho_imagem = $caminho_imagem_categoria;
                        }
                    }
                ?>
                <img src="<?php echo $caminho_imagem; ?>" alt="Imagem do Produto">

                <h2><?php echo htmlspecialchars($produto['nome']); ?></h2>
                <p><strong>Categoria:</strong> <?php echo htmlspecialchars($produto['categoria'] ?? 'Sem categoria'); ?></p>
                <p class="preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                 <p><?php echo nl2br(htmlspecialchars(substr($produto['descricao'], 0, 100)) . (strlen($produto['descricao']) > 100 ? '...' : '')); ?></p>

                 <p class="estoque-catalogo"><strong>Estoque:</strong> <?php echo htmlspecialchars($produto['estoque']); ?></p>
                 </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Nenhum produto encontrado com os filtros aplicados.</p>
    <?php endif; ?>
    </div> <!-- Fecha .produtos -->

</div> <!-- Fecha .conteudo -->

<?php include 'rodape.php'; ?>