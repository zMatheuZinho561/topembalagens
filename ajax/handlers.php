<?php
/**
 * Manipuladores de Requisições AJAX - VERSÃO CORRIGIDA
 * Sistema de Emissão de Notas Fiscais
 */

require_once '../inc/db.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_client_prices':
            getClientPrices();
            break;
        
        case 'get_products':
            getProducts();
            break;
        
        case 'get_product':
            getProduct();
            break;
        
        case 'save_client':
            saveClient();
            break;
        
        case 'save_product':
            saveProduct();
            break;
        
        case 'save_client_price':
            saveClientPrice();
            break;
        
        case 'delete_client_price':
            deleteClientPrice();
            break;
        
        case 'get_clients':
            getClients();
            break;
        
        case 'get_client':
            getClient();
            break;
        
        case 'delete_client':
            deleteClient();
            break;
        
        case 'delete_product':
            deleteProduct();
            break;
        
        case 'save_invoice':
            saveInvoice();
            break;
        
        case 'get_invoices':
            getInvoices();
            break;
        
        default:
            jsonResponse(false, 'Ação não reconhecida');
    }
} catch (Exception $e) {
    error_log("Erro AJAX: " . $e->getMessage());
    jsonResponse(false, 'Erro no servidor: ' . $e->getMessage());
}

/**
 * Buscar preços do cliente para todos os produtos - VERSÃO CORRIGIDA
 */
function getClientPrices() {
    $clientId = $_GET['client_id'] ?? 0;
    
    if (!$clientId) {
        jsonResponse(false, 'ID do cliente não fornecido');
    }
    
    // Query corrigida - sem min_quantity e max_quantity
    $sql = "SELECT 
                p.id,
                p.name,
                p.code,
                p.size,
                p.unit,
                p.default_price,
                COALESCE(cp.price, p.default_price) as price
            FROM products p
            LEFT JOIN client_prices cp ON p.id = cp.product_id 
                AND cp.client_id = ? 
                AND cp.active = 1
            WHERE p.active = 1
            ORDER BY p.name, p.size";
    
    $stmt = query($sql, [$clientId]);
    $products = $stmt->fetchAll();
    
    jsonResponse(true, 'Preços carregados', $products);
}

/**
 * Buscar todos os produtos ativos
 */
function getProducts() {
    $sql = "SELECT * FROM products WHERE active = 1 ORDER BY name, size";
    $stmt = query($sql);
    $products = $stmt->fetchAll();
    
    jsonResponse(true, 'Produtos carregados', $products);
}

/**
 * Buscar um produto específico - ADICIONADO
 */
function getProduct() {
    $id = $_GET['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(false, 'ID não fornecido');
    }
    
    $sql = "SELECT * FROM products WHERE id = ?";
    $stmt = query($sql, [$id]);
    $product = $stmt->fetch();
    
    if ($product) {
        jsonResponse(true, 'Produto encontrado', $product);
    } else {
        jsonResponse(false, 'Produto não encontrado');
    }
}

/**
 * Salvar ou atualizar cliente
 */
function saveClient() {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $cnpj = preg_replace('/[^0-9]/', '', $_POST['cnpj'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $zipCode = preg_replace('/[^0-9]/', '', $_POST['zip_code'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $observations = sanitize($_POST['observations'] ?? '');
    
    // Validações
    if (empty($name)) {
        jsonResponse(false, 'Nome é obrigatório');
    }
    
    if (empty($cnpj)) {
        jsonResponse(false, 'CNPJ é obrigatório');
    }
    
    if (!validateCNPJ($cnpj)) {
        jsonResponse(false, 'CNPJ inválido');
    }
    
    try {
        if ($id) {
            // Atualizar cliente existente
            $sql = "UPDATE clients SET 
                    name = ?, cnpj = ?, address = ?, city = ?, state = ?,
                    zip_code = ?, phone = ?, email = ?, observations = ?
                    WHERE id = ?";
            query($sql, [$name, $cnpj, $address, $city, $state, $zipCode, $phone, $email, $observations, $id]);
            jsonResponse(true, 'Cliente atualizado com sucesso', ['id' => $id]);
        } else {
            // Inserir novo cliente
            $sql = "INSERT INTO clients (name, cnpj, address, city, state, zip_code, phone, email, observations)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            query($sql, [$name, $cnpj, $address, $city, $state, $zipCode, $phone, $email, $observations]);
            $newId = lastInsertId();
            jsonResponse(true, 'Cliente cadastrado com sucesso', ['id' => $newId]);
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            jsonResponse(false, 'CNPJ já cadastrado');
        }
        throw $e;
    }
}

/**
 * Salvar ou atualizar produto
 */
function saveProduct() {
    $id = $_POST['id'] ?? null;
    $name = sanitize($_POST['name'] ?? '');
    $code = sanitize($_POST['code'] ?? '');
    $size = sanitize($_POST['size'] ?? '');
    $unit = sanitize($_POST['unit'] ?? 'UN');
    $description = sanitize($_POST['description'] ?? '');
    $defaultPrice = floatval($_POST['default_price'] ?? 0);
    
    if (empty($name) || empty($size)) {
        jsonResponse(false, 'Nome e tamanho são obrigatórios');
    }
    
    try {
        if ($id) {
            $sql = "UPDATE products SET 
                    name = ?, code = ?, size = ?, unit = ?, description = ?, default_price = ?
                    WHERE id = ?";
            query($sql, [$name, $code, $size, $unit, $description, $defaultPrice, $id]);
            jsonResponse(true, 'Produto atualizado com sucesso', ['id' => $id]);
        } else {
            $sql = "INSERT INTO products (name, code, size, unit, description, default_price)
                    VALUES (?, ?, ?, ?, ?, ?)";
            query($sql, [$name, $code, $size, $unit, $description, $defaultPrice]);
            $newId = lastInsertId();
            jsonResponse(true, 'Produto cadastrado com sucesso', ['id' => $newId]);
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            jsonResponse(false, 'Código de produto já existe');
        }
        throw $e;
    }
}

/**
 * Salvar preço personalizado do cliente - VERSÃO SIMPLIFICADA
 */
function saveClientPrice() {
    $clientId = $_POST['client_id'] ?? 0;
    $productId = $_POST['product_id'] ?? 0;
    $price = floatval($_POST['price'] ?? 0);
    
    if (!$clientId || !$productId) {
        jsonResponse(false, 'Cliente e produto são obrigatórios');
    }
    
    if ($price <= 0) {
        jsonResponse(false, 'Preço deve ser maior que zero');
    }
    
    // Verificar se já existe um preço para este cliente e produto
    $sql = "SELECT id FROM client_prices WHERE client_id = ? AND product_id = ?";
    $stmt = query($sql, [$clientId, $productId]);
    $existing = $stmt->fetch();
    
    try {
        if ($existing) {
            // Atualizar preço existente
            $sql = "UPDATE client_prices SET price = ?, active = 1 WHERE id = ?";
            query($sql, [$price, $existing['id']]);
        } else {
            // Inserir novo preço
            $sql = "INSERT INTO client_prices (client_id, product_id, price, active)
                    VALUES (?, ?, ?, 1)";
            query($sql, [$clientId, $productId, $price]);
        }
        jsonResponse(true, 'Preço salvo com sucesso');
    } catch (PDOException $e) {
        jsonResponse(false, 'Erro ao salvar preço: ' . $e->getMessage());
    }
}

/**
 * Deletar preço personalizado do cliente - ADICIONADO
 */
function deleteClientPrice() {
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(false, 'ID não fornecido');
    }
    
    $sql = "DELETE FROM client_prices WHERE id = ?";
    query($sql, [$id]);
    
    jsonResponse(true, 'Preço removido com sucesso');
}

/**
 * Buscar todos os clientes
 */
function getClients() {
    $sql = "SELECT * FROM clients ORDER BY name";
    $stmt = query($sql);
    $clients = $stmt->fetchAll();
    
    jsonResponse(true, 'Clientes carregados', $clients);
}

/**
 * Buscar um cliente específico
 */
function getClient() {
    $id = $_GET['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(false, 'ID não fornecido');
    }
    
    $sql = "SELECT * FROM clients WHERE id = ?";
    $stmt = query($sql, [$id]);
    $client = $stmt->fetch();
    
    if ($client) {
        jsonResponse(true, 'Cliente encontrado', $client);
    } else {
        jsonResponse(false, 'Cliente não encontrado');
    }
}

/**
 * Deletar cliente
 */
function deleteClient() {
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(false, 'ID não fornecido');
    }
    
    try {
        $sql = "DELETE FROM clients WHERE id = ?";
        query($sql, [$id]);
        jsonResponse(true, 'Cliente excluído com sucesso');
    } catch (PDOException $e) {
        // Se houver notas fiscais associadas
        if ($e->getCode() == 23000) {
            jsonResponse(false, 'Não é possível excluir cliente com notas fiscais emitidas');
        }
        throw $e;
    }
}

/**
 * Deletar produto
 */
function deleteProduct() {
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(false, 'ID não fornecido');
    }
    
    // Apenas desativar o produto ao invés de excluir
    $sql = "UPDATE products SET active = 0 WHERE id = ?";
    query($sql, [$id]);
    
    jsonResponse(true, 'Produto desativado com sucesso');
}

/**
 * Salvar nota fiscal
 */
function saveInvoice() {
    $clientId = $_POST['client_id'] ?? 0;
    $items = json_decode($_POST['items'] ?? '[]', true);
    $observations = sanitize($_POST['observations'] ?? '');
    
    if (!$clientId) {
        jsonResponse(false, 'Cliente não selecionado');
    }
    
    if (empty($items)) {
        jsonResponse(false, 'Adicione pelo menos um item à nota');
    }
    
    try {
        beginTransaction();
        
        // Gerar número da nota
        $invoiceNumber = generateInvoiceNumber();
        
        // Calcular total
        $totalAmount = 0;
        foreach ($items as $item) {
            $totalAmount += floatval($item['total']);
        }
        
        // Inserir nota fiscal
        $sql = "INSERT INTO invoices (invoice_number, client_id, issue_date, total_amount, observations, status)
                VALUES (?, ?, CURDATE(), ?, ?, 'issued')";
        query($sql, [$invoiceNumber, $clientId, $totalAmount, $observations]);
        $invoiceId = lastInsertId();
        
        // Inserir itens
        $sql = "INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, total_price)
                VALUES (?, ?, ?, ?, ?)";
        
        foreach ($items as $item) {
            query($sql, [
                $invoiceId,
                $item['product_id'],
                $item['quantity'],
                $item['unit_price'],
                $item['total']
            ]);
        }
        
        commit();
        
        jsonResponse(true, 'Nota fiscal gerada com sucesso', [
            'invoice_id' => $invoiceId,
            'invoice_number' => $invoiceNumber
        ]);
        
    } catch (Exception $e) {
        rollback();
        jsonResponse(false, 'Erro ao salvar nota fiscal: ' . $e->getMessage());
    }
}

/**
 * Buscar notas fiscais
 */
function getInvoices() {
    $sql = "SELECT 
                i.*,
                c.name as client_name,
                c.cnpj as client_cnpj,
                (SELECT COUNT(*) FROM invoice_items WHERE invoice_id = i.id) as items_count
            FROM invoices i
            JOIN clients c ON i.client_id = c.id
            ORDER BY i.id DESC
            LIMIT 100";
    
    $stmt = query($sql);
    $invoices = $stmt->fetchAll();
    
    jsonResponse(true, 'Notas carregadas', $invoices);
}