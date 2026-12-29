<?php
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'plenitude_louvor';
$dbUser = 'root';
$dbPass = 'root';

function conectarBanco(): ?PDO {
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass;
    try {
        return new PDO(
            "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    } catch (Throwable $e) {
        return null;
    }
}

function limparTitulo(string $titulo): string {
    $titulo = preg_replace('/\s*\(cifra\s+verificada\)\s*/iu', '', $titulo);
    return trim(preg_replace('/\s+/', ' ', $titulo));
}

function limparTermoBusca(string $termo): string {
    $limpo = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $termo);
    $limpo = preg_replace('/\s+/', ' ', $limpo);
    return trim($limpo);
}

function gerarSlug(string $texto): string {
    $texto = preg_replace('/\s*[\(\[].*?[\)\]]\s*/u', ' ', $texto);
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $mapa = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c','ñ'=>'n','&'=>'e'
    ];
    $texto = strtr($texto, $mapa);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim($texto, '-');
}

function formatarTextoParaCifraHtml(string $texto): string {
    $linhas = preg_split("/\r\n|\n|\r/", $texto);
    $tokenRegex = '/^[\(\|]*([A-G][#b]?)(m7M|maj7|m7|7M|7\+|sus4|sus2|add9|add11|dim|aug|m|7|9|4|6|11|13|5|2|°|\+)*(\([0-9b#\+\/]+\))?(\/[A-G][#b]?)?[\)\|\,\.\;:\*]*$/';
    $saida = [];

    foreach ($linhas as $linha) {
        $escapada = htmlspecialchars($linha, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $limpa = trim($linha);

        if ($limpa === '' || preg_match('/[\|├][-—0-9]{2,}|-{4,}/', $limpa)) {
            $saida[] = $escapada;
            continue;
        }

        $semRotulos = trim(preg_replace('/\[[^\]]+\]/', '', $limpa));
        if ($semRotulos === '') {
            $saida[] = $escapada;
            continue;
        }

        $tokens = array_filter(
            preg_split('/\s+/', $semRotulos),
            fn($t) => !preg_match('/^[\(\)\[\]\|\/\-–—xX0-9\.°\+,;:]+$/', $t)
        );

        $ehAcorde = count($tokens) > 0;
        foreach ($tokens as $t) {
            if (!preg_match($tokenRegex, $t)) {
                $ehAcorde = false;
                break;
            }
        }

        if (!$ehAcorde) {
            $saida[] = $escapada;
            continue;
        }

        $rotulos = [];
        $prot = preg_replace_callback('/\[[^\]]+\]/', function($m) use (&$rotulos) {
            $rotulos[] = $m[0];
            return '%%R' . (count($rotulos) - 1) . '%%';
        }, $escapada);

        $prot = preg_replace_callback('/\S+/', function($m) use ($tokenRegex) {
            $tok = $m[0];
            return preg_match($tokenRegex, $tok) ? '<b class="chord">' . $tok . '</b>' : $tok;
        }, $prot);

        $prot = preg_replace_callback('/%%R(\d+)%%/', fn($m) => $rotulos[(int)$m[1]], $prot);
        $saida[] = $prot;
    }

    return implode("\n", $saida);
}

function extrairTextoPdf(string $caminho): string {
    $out = @shell_exec('pdftotext -layout ' . escapeshellarg($caminho) . ' - 2>/dev/null');
    if (is_string($out) && trim($out) !== '') {
        return str_replace("\r\n", "\n", $out);
    }

    $raw = @file_get_contents($caminho);
    if ($raw === false) return '';

    preg_match_all('/\(([^()]*)\)\s*Tj/s', $raw, $m1);
    if (!empty($m1[1])) {
        $txt = implode("\n", array_map(fn($t) => stripcslashes($t), $m1[1]));
        if (trim($txt) !== '') return str_replace("\r\n", "\n", $txt);
    }

    return '';
}

function detectarMetadadosCifra(string $texto, string $nomeArquivo): array {
    $base = pathinfo($nomeArquivo, PATHINFO_FILENAME);
    $base = preg_replace('/[_]+/', ' ', $base);
    $partesArquivo = explode(' - ', $base, 2);

    $titulo = trim($partesArquivo[0] ?? $base);
    $artista = trim($partesArquivo[1] ?? '');

    $tom = 'G';
    if (preg_match('/\bTom\s*[:\-]?\s*([A-G][#b]?m?)\b/iu', $texto, $mTom)) {
        $tom = $mTom[1];
    }

    $linhas = array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $texto))));
    if ($artista === '' && count($linhas) >= 2) {
        $l0 = preg_replace('/\s*-\s*Cifra Club.*$/i', '', $linhas[0]);
        if (strpos($l0, ' - ') !== false) {
            [$t, $a] = explode(' - ', $l0, 2);
            $titulo = trim($t) ?: $titulo;
            $artista = trim($a);
        } elseif (mb_strlen($linhas[1]) <= 60 && !preg_match('/^\[/', $linhas[1])) {
            $artista = $linhas[1];
        }
    }

    return [
        'titulo'       => limparTitulo($titulo),
        'artista'      => $artista,
        'tom_original' => $tom,
        'cifra'        => trim($texto)
    ];
}

class CifraClubScraper {
    private static function headersPadrao(string $referer = ''): array {
        $headers = [
            'Accept-Language: pt-BR,pt;q=0.9,en-US;q=0.8',
            'Accept: text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
            'Cache-Control: no-cache'
        ];
        if ($referer !== '') $headers[] = 'Referer: ' . $referer;
        return $headers;
    }

    public static function requisicaoHttp(string $url, string $referer = ''): array {
        if (!function_exists('curl_init')) return ['code' => 0, 'body' => ''];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => self::headersPadrao($referer)
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['code' => $code, 'body' => $resp ?: ''];
    }

    public static function filtrarCifrasQueAbrem(array $itens): array {
        if (empty($itens) || !function_exists('curl_multi_init')) return $itens;

        $mh = curl_multi_init();
        $handles = [];
        $headers = self::headersPadrao('https://www.cifraclub.com.br/');

        foreach ($itens as $idx => $item) {
            $ch = curl_init($item['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_ENCODING       => '',
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => $headers
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$idx] = $ch;
        }

        $running = null;
        do {
            curl_multi_exec($mh, $running);
            if ($running > 0) curl_multi_select($mh, 0.5);
        } while ($running > 0);

        $validos = [];
        foreach ($handles as $idx => $ch) {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            if ($code === 200 && !empty($body)) {
                $dados = self::extrairCifraClub($body);
                if (!empty($dados['cifra_html'])) {
                    $itens[$idx]['titulo'] = limparTitulo($itens[$idx]['titulo']);
                    if (empty($itens[$idx]['artista']) && !empty($dados['artist'])) {
                        $itens[$idx]['artista'] = $dados['artist'];
                    }
                    $validos[] = $itens[$idx];
                }
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $validos;
    }

    public static function extrairCifraClub(string $html): array {
        $resultado = ['name' => '', 'artist' => '', 'tom' => '', 'cifra_html' => ''];
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $h1 = $xpath->query('//h1[contains(@class, "t1")]')->item(0) ?? $xpath->query('//h1')->item(0);
        $resultado['name'] = $h1 ? limparTitulo($h1->textContent) : '';

        $h2 = $xpath->query('//h2[contains(@class, "t3")]//a')->item(0) ?? $xpath->query('//h2[contains(@class, "t3")]')->item(0);
        $artista = $h2 ? trim($h2->textContent) : '';
        if ($artista === '' || mb_strtolower($artista, 'UTF-8') === 'menu principal') {
            $titleNode = $xpath->query('//title')->item(0);
            if ($titleNode) {
                $t = preg_replace('/\s*-\s*Cifra Club.*$/i', '', trim($titleNode->textContent));
                $p = explode(' - ', $t);
                if (count($p) >= 2) $artista = trim($p[1]);
            }
        }
        $resultado['artist'] = mb_strtolower($artista, 'UTF-8') === 'menu principal' ? '' : $artista;

        $tomNode = $xpath->query('//*[@id="cifra_tom"]//a')->item(0);
        $resultado['tom'] = $tomNode ? trim($tomNode->textContent) : '';

        $pre = $xpath->query('//div[contains(@class, "cifra_cnt")]//pre')->item(0) ?? $xpath->query('//pre')->item(0);
        if ($pre) {
            $preHtml = '';
            foreach ($pre->childNodes as $child) $preHtml .= $dom->saveHTML($child);
            $limpo = preg_replace('/<b\b[^>]*>/i', '<b class="chord">', strip_tags($preHtml, '<b>'));
            $resultado['cifra_html'] = trim($limpo);
        }
        return $resultado;
    }

    public static function buscarCifraClub(string $termo): array {
        $candidatos = [];
        $vistos = [];

        $respCC = self::requisicaoHttp('https://solr.sscdn.co/cc/h2/?q=' . urlencode($termo), 'https://www.cifraclub.com.br/');
        if ($respCC['code'] === 200 && !empty($respCC['body'])) {
            $body = rtrim(trim($respCC['body']), ';');
            if (strpos($body, '(') !== false && substr($body, -1) === ')') {
                $body = preg_replace('/^[^(]*\((.*)\)$/s', '$1', $body);
            }
            $data = json_decode($body, true);
            if (!empty($data['response']['docs'])) {
                foreach ($data['response']['docs'] as $doc) {
                    if (empty($doc['dns']) || empty($doc['url'])) continue;
                    $url = 'https://www.cifraclub.com.br/' . $doc['dns'] . '/' . $doc['url'] . '/';
                    if (isset($vistos[$url])) continue;
                    $vistos[$url] = true;
                    $candidatos[] = [
                        'titulo'  => limparTitulo($doc['txt'] ?? 'Sem título'),
                        'artista' => $doc['art'] ?? '',
                        'url'     => $url
                    ];
                    if (count($candidatos) >= 6) break;
                }
            }
        }

        if (count($candidatos) === 0) {
            $respDDG = self::requisicaoHttp('https://html.duckduckgo.com/html/?q=' . urlencode('site:cifraclub.com.br ' . $termo), 'https://html.duckduckgo.com/');
            if ($respDDG['code'] === 200 && !empty($respDDG['body'])) {
                if (preg_match_all('/class="result__a"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>/is', $respDDG['body'], $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        $href = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (preg_match('/uddg=([^&]+)/', $href, $u)) $href = urldecode($u[1]);
                        if (!preg_match('#^https://www\.cifraclub\.com\.br/([a-z0-9\-]+)/([a-z0-9\-]+)/?#i', $href, $parts)) continue;
                        $urlLimpa = 'https://www.cifraclub.com.br/' . $parts[1] . '/' . $parts[2] . '/';
                        if (isset($vistos[$urlLimpa])) continue;
                        $vistos[$urlLimpa] = true;
                        $tituloRaw = preg_replace('/\s*-\s*Cifra Club.*$/i', '', trim(strip_tags(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
                        $pedacos = explode(' - ', $tituloRaw, 2);
                        $candidatos[] = [
                            'titulo'  => limparTitulo(trim($pedacos[0])),
                            'artista' => isset($pedacos[1]) ? trim($pedacos[1]) : ucwords(str_replace('-', ' ', $parts[1])),
                            'url'     => $urlLimpa
                        ];
                        if (count($candidatos) >= 6) break;
                    }
                }
            }
        }

        if (count($candidatos) === 0) {
            $respIt = self::requisicaoHttp('https://itunes.apple.com/search?term=' . urlencode($termo) . '&entity=song&country=BR&limit=10');
            if ($respIt['code'] === 200 && !empty($respIt['body'])) {
                $dataIt = json_decode($respIt['body'], true);
                if (!empty($dataIt['results'])) {
                    foreach ($dataIt['results'] as $track) {
                        $artista = $track['artistName'] ?? '';
                        $titulo  = $track['trackName'] ?? '';
                        if ($artista === '' || $titulo === '') continue;
                        $slugArt = gerarSlug($artista);
                        $slugMus = gerarSlug($titulo);
                        if ($slugArt === '' || $slugMus === '') continue;
                        $url = 'https://www.cifraclub.com.br/' . $slugArt . '/' . $slugMus . '/';
                        if (isset($vistos[$url])) continue;
                        $vistos[$url] = true;
                        $candidatos[] = [
                            'titulo'  => limparTitulo(preg_replace('/\s*[\(\[].*?[\)\]]\s*/u', '', $titulo)),
                            'artista' => $artista,
                            'url'     => $url
                        ];
                        if (count($candidatos) >= 8) break;
                    }
                }
            }
        }

        return self::filtrarCifrasQueAbrem($candidatos);
    }
}

$acao = $_REQUEST['acao'] ?? '';

if ($acao === 'extrair_pdf') {
    if (empty($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['ok' => false, 'erro' => 'Selecione um arquivo PDF válido.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $nomeOriginal = $_FILES['pdf']['name'];
    if (strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION)) !== 'pdf') {
        echo json_encode(['ok' => false, 'erro' => 'Apenas arquivos .pdf são aceitos.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pastaPdf = __DIR__ . '/cifras_pdf';
    if (!is_dir($pastaPdf)) @mkdir($pastaPdf, 0775, true);
    $destino = $pastaPdf . '/' . preg_replace('/[^a-zA-Z0-9._\- ]/', '_', basename($nomeOriginal));
    @move_uploaded_file($_FILES['pdf']['tmp_name'], $destino);
    $texto = extrairTextoPdf(is_file($destino) ? $destino : $_FILES['pdf']['tmp_name']);
    if (trim($texto) === '') {
        echo json_encode(['ok' => false, 'erro' => 'Não foi possível ler texto desse PDF (pode ser imagem escaneada).'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['ok' => true] + detectarMetadadosCifra($texto, $nomeOriginal), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($acao === 'listar_repertorio') {
    $pdo = conectarBanco();
    if (!$pdo) {
        echo json_encode(['ok' => false, 'erro' => 'Banco ainda não criado. Importe banco_plenitude.sql no MySQL.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $stmt = $pdo->prepare("SELECT id, titulo, artista, tom_original FROM cifras WHERE titulo LIKE ? OR artista LIKE ? ORDER BY titulo ASC");
        $like = '%' . $q . '%';
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $pdo->query("SELECT id, titulo, artista, tom_original FROM cifras ORDER BY titulo ASC");
    }
    echo json_encode(['ok' => true, 'itens' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($acao === 'salvar_cifra') {
    $pdo = conectarBanco();
    if (!$pdo) {
        echo json_encode(['ok' => false, 'erro' => 'Erro ao conectar no MySQL.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $titulo = trim($body['titulo'] ?? '');
    $artista = trim($body['artista'] ?? '');
    $tom = trim($body['tom_original'] ?? 'C') ?: 'C';
    $cifra = trim($body['cifra'] ?? '');
    if ($titulo === '' || $cifra === '') {
        echo json_encode(['ok' => false, 'erro' => 'Informe o título e cole a cifra.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO cifras (titulo, artista, tom_original, cifra) VALUES (?, ?, ?, ?)");
    $stmt->execute([$titulo, $artista, $tom, $cifra]);
    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($acao === 'excluir_cifra') {
    $pdo = conectarBanco();
    if ($pdo) {
        $id = (int)($_REQUEST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM cifras WHERE id = ?");
            $stmt->execute([$id]);
        }
    }
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($acao === 'buscar_musicas') {
    $termo = limparTermoBusca(trim($_GET['q'] ?? ''));
    if ($termo === '') {
        echo json_encode(['ok' => false, 'erro' => 'Informe o nome da música.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resultados = [];

    $pdo = conectarBanco();
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT id, titulo, artista FROM cifras WHERE titulo LIKE ? OR artista LIKE ? OR cifra LIKE ? ORDER BY titulo ASC LIMIT 8");
        $like = '%' . $termo . '%';
        $stmt->execute([$like, $like, $like]);
        foreach ($stmt->fetchAll() as $row) {
            $resultados[] = [
                'titulo'  => limparTitulo($row['titulo']),
                'artista' => $row['artista'] ?: 'Autor não informado',
                'url'     => 'local:' . $row['id']
            ];
        }
    }

    if (count($resultados) === 0) {
        $resultados = CifraClubScraper::buscarCifraClub($termo);
    }

    echo json_encode(['ok' => true, 'resultados' => $resultados], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($acao === 'carregar_cifra') {
    $url = trim($_GET['url'] ?? '');

    if (strpos($url, 'local:') === 0) {
        $pdo = conectarBanco();
        if (!$pdo) {
            echo json_encode(['ok' => false, 'erro' => 'Erro ao conectar no MySQL.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $id = (int)substr($url, 6);
        $stmt = $pdo->prepare("SELECT * FROM cifras WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['ok' => false, 'erro' => 'Cifra não encontrada no banco.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode([
            'ok'           => true,
            'name'         => limparTitulo($row['titulo']),
            'artist'       => $row['artista'],
            'tom_original' => $row['tom_original'] ?: 'C',
            'cifra_html'   => formatarTextoParaCifraHtml($row['cifra'])
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (strpos($url, 'https://www.cifraclub.com.br/') !== 0) {
        echo json_encode(['ok' => false, 'erro' => 'URL inválida.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resp = CifraClubScraper::requisicaoHttp($url, 'https://www.cifraclub.com.br/');
    $dados = ($resp['code'] === 200 && !empty($resp['body'])) ? CifraClubScraper::extrairCifraClub($resp['body']) : null;
    if (!$dados || empty($dados['cifra_html'])) {
        echo json_encode(['ok' => false, 'erro' => 'Não foi possível extrair esta cifra.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok'           => true,
        'name'         => $dados['name'],
        'artist'       => $dados['artist'],
        'tom_original' => $dados['tom'] ?: '--',
        'cifra_html'   => $dados['cifra_html']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => false, 'erro' => 'Ação inválida.'], JSON_UNESCAPED_UNICODE);
