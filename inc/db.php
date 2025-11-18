<?php
/**
 * Configuração e Conexão com Banco de Dados
 * Sistema de Emissão de Notas Fiscais
 */

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_notas');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configurações da aplicação
define('BASE_URL', 'http://localhost/sistema-notas/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('PDF_PATH', __DIR__ . '/../pdfs/');

// Criar conexão com o banco de dados
function getConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Erro na conexão: " . $e->getMessage());
            die(json_encode(['success' => false, 'message' => 'Erro ao conectar com o banco de dados']));
        }
    }
    
    return $pdo;
}

/**
 * Função auxiliar para executar queries
 */
function query($sql, $params = []) {
    $pdo = getConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Função para iniciar transação
 */
function beginTransaction() {
    return getConnection()->beginTransaction();
}

/**
 * Função para confirmar transação
 */
function commit() {
    return getConnection()->commit();
}

/**
 * Função para reverter transação
 */
function rollback() {
    return getConnection()->rollBack();
}

/**
 * Função para retornar último ID inserido
 */
function lastInsertId() {
    return getConnection()->lastInsertId();
}

/**
 * Função para sanitizar entrada
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Função para formatar moeda brasileira
 */
function formatMoney($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/**
 * Função para formatar CNPJ
 */
function formatCNPJ($cnpj) {
    return preg_replace("/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/", "$1.$2.$3/$4-$5", $cnpj);
}

/**
 * Função para gerar número de nota fiscal
 */
function generateInvoiceNumber() {
    $year = date('Y');
    $pdo = getConnection();
    
    // Buscar o último número da nota do ano
    $sql = "SELECT invoice_number FROM invoices 
            WHERE invoice_number LIKE ? 
            ORDER BY id DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["NF-$year-%"]);
    $last = $stmt->fetch();
    
    if ($last) {
        // Extrair o número sequencial
        preg_match('/NF-\d{4}-(\d+)/', $last['invoice_number'], $matches);
        $next = intval($matches[1]) + 1;
    } else {
        $next = 1;
    }
    
    return sprintf("NF-%s-%04d", $year, $next);
}

/**
 * Função para retornar resposta JSON
 */
function jsonResponse($success, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Função para validar CNPJ
 */
function validateCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    
    if (strlen($cnpj) != 14) {
        return false;
    }
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{13}/', $cnpj)) {
        return false;
    }
    
    // Validação dos dígitos verificadores
    $tamanho = strlen($cnpj) - 2;
    $numeros = substr($cnpj, 0, $tamanho);
    $digitos = substr($cnpj, $tamanho);
    $soma = 0;
    $pos = $tamanho - 7;
    
    for ($i = $tamanho; $i >= 1; $i--) {
        $soma += $numeros[$tamanho - $i] * $pos--;
        if ($pos < 2) {
            $pos = 9;
        }
    }
    
    $resultado = $soma % 11 < 2 ? 0 : 11 - $soma % 11;
    if ($resultado != $digitos[0]) {
        return false;
    }
    
    $tamanho = $tamanho + 1;
    $numeros = substr($cnpj, 0, $tamanho);
    $soma = 0;
    $pos = $tamanho - 7;
    
    for ($i = $tamanho; $i >= 1; $i--) {
        $soma += $numeros[$tamanho - $i] * $pos--;
        if ($pos < 2) {
            $pos = 9;
        }
    }
    
    $resultado = $soma % 11 < 2 ? 0 : 11 - $soma % 11;
    if ($resultado != $digitos[1]) {
        return false;
    }
    
    return true;
}

// Criar diretórios necessários se não existirem
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

if (!file_exists(PDF_PATH)) {
    mkdir(PDF_PATH, 0755, true);
}