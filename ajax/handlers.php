<?php
/**
 * Handlers AJAX para Sistema de Notas Fiscais
 * Processa todas as requisições AJAX do sistema
 */

require_once '../inc/db.php';

header('Content-Type: application/json; charset=utf-8');

// Obter ação solicitada
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        
        // ============================================
        // CLIENTES
        // ============================================
        
        case 'get_clients':
            $sql = "SELECT id, name, cnpj, city, state, phone, email 
                    FROM clients 
                    ORDER BY name";
            $clients = query($sql)->fetchAll();
            jsonResponse(true, 'Clientes carregados', $clients);
            break;
            
        case 'get_client':
            $id = $_GET['id'] ?? 0;
            $sql = "SELECT * FROM clients WHERE id = ?";
            $client = query($sql, [$id])->fetch();
            
            if ($client) {
                jsonResponse(true, 'Cliente encontrado', $client);
            } else {
                jsonResponse(false, 'Cliente não encontrado');
            }
            break;
            
        case 'save_client':
            $id = $_POST['id'] ?? 0;
            $data = [
                'name' => sanitize($_POST['name']),
                'cnpj' => preg_replace('/[^0-9]/', '', $_POST['cnpj']),
                'address' => sanitize($_POST['address'] ?? ''),
                'city' => sanitize($_POST['city'] ?? ''),
                'state' => sanitize($_POST['state'] ?? ''),
                'zip_code' => sanitize($_POST['zip_code'] ?? ''),
                'phone' => sanitize($_POST['phone'] ?? ''),
                'email' => sanitize($_POST['email'] ?? ''),
                'observations' => sanitize($_POST['observations'] ?? '')
            ];
            
            // Validar CNPJ
            if (!validateCNPJ($data['cnpj'])) {
                jsonResponse(false, 'CNPJ inválido');
            }
            
            if ($id) {
                // Atualizar
                $sql = "UPDATE clients SET 
                        name = ?, cnpj = ?, address = ?, city = ?, 
                        state = ?, zip_code = ?, phone = ?, email = ?, observations = ?
                        WHERE id = ?";
                query($sql, [
                    $data['name'], $data['cnpj'], $data['address'], $data['city'],
                    $data['state'], $data['zip_code'], $data['phone'], $data['email'],
                    $data['observations'], $id
                ]);
                jsonResponse(true, 'Cliente atualizado com sucesso!');
            } else {
                // Inserir
                $sql = "INSERT INTO clients (name, cnpj, address, city, state, zip_code, phone, email, observations)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                query($sql, [
                    $data['name'], $data['cnpj'], $data['address'], $data['city'],
                    $data['state'], $data['zip_code'], $data['phone'], $data['email'],
                    $data['observations']
                ]);
                jsonResponse(true, 'Cliente cadastrado com sucesso!');
            }
            break;
            
        case 'delete_client':
            $id = $_POST['id'] ?? 0;
            
            // Verificar se tem notas vinculadas
            $sql = "SELECT COUNT(*) as total FROM invoices WHERE client_id = ?";
            $count = query($sql, [$id])->fetch()['total'];
            
            if ($count > 0) {
                jsonResponse(false, 'Não é possível excluir. Cliente possui notas fiscais vinculadas.');
            }
            
            $sql = "DELETE FROM clients WHERE id = ?";
            query($sql, [$id]);
            jsonResponse(true, 'Cliente excluído com sucesso!');
            break;
        
        // ============================================
        // PRODUTOS
        // ============================================
        
        case 'get_products':
            $sql = "SELECT * FROM products WHERE active = 1 ORDER BY name, size";
            $products = query($sql)->fetchAll();
            jsonResponse(true, 'Produtos carregados', $products);
            break;
            
        case 'get_product':
            $id = $_GET['id'] ?? 0;
            $sql = "SELECT * FROM products WHERE id = ?";
            $product = query($sql, [$id])->fetch();
            
            if ($product) {
                jsonResponse(true, 'Produto encontrado', $product);
            } else {
                jsonResponse(false, 'Produto não encontrado');
            }
            break;
            
        case 'save_product':
            $id = $_POST['id'] ?? 0;
            $data = [
                'name' => sanitize($_POST['name']),
                'code' => sanitize($_POST['code'] ?? ''),
                'size' => sanitize($_POST['size']),
                'unit' => sanitize($_POST['unit'] ?? 'UN'),
                'description' => sanitize($_POST['description'] ?? ''),
                'default_price' => floatval($_POST['default_price'] ?? 0),
                'active' => isset($_POST['active']) ? 1 : 1
            ];
            
            if ($id) {
                // Atualizar
                $sql = "UPDATE products SET 
                        name = ?, code = ?, size = ?, unit = ?, 
                        description = ?, default_price = ?, active = ?
                        WHERE id = ?";
                query($sql, [
                    $data['name'], $data['code'], $data['size'], $data['unit'],
                    $data['description'], $data['default_price'], $data['active'], $id
                ]);
                jsonResponse(true, 'Produto atualizado com sucesso!');
            } else {
                // Inserir
                $sql = "INSERT INTO products (name, code, size, unit, description, default_price, active)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                query($sql, [
                    $data['name'], $data['code'], $data['size'], $data['unit'],
                    $data['description'], $data['default_price'], $data['active']
                ]);
                jsonResponse(true, 'Produto cadastrado com sucesso!');
            }
            break;
            
        case 'delete_product':
            $id = $_POST['id'] ?? 0;
            
            // Desativar ao invés de excluir (para manter histórico)
            $sql = "UPDATE products SET active = 0 WHERE id = ?";
            query($sql, [$id]);
            jsonResponse(true, 'Produto desativado com sucesso!');
            break;
        
        // ============================================
        // PREÇOS POR CLIENTE
        // ============================================
        
        case 'get_client_prices':
            $clientId = $_GET['client_id'] ?? 0;
            
            // Buscar todos os produtos ativos
            $sql = "SELECT * FROM products WHERE active = 1 ORDER BY name, size";
            $products = query($sql)->fetchAll();
            
            // Buscar preços personalizados deste cliente
            $sql = "SELECT * FROM client_prices WHERE client_id = ? ORDER BY product_id, min_quantity";
            $prices = query($sql, [$clientId])->fetchAll();
            
            // Organizar preços por produto
            $pricesByProduct = [];
            foreach ($prices as $price) {
                if (!isset($pricesByProduct[$price['product_id']])) {
                    $pricesByProduct[$price['product_id']] = [];
                }
                $pricesByProduct[$price['product_id']][] = $price;
            }
            
            // Adicionar preços aos produtos
            foreach ($products as &$product) {
                $product['prices'] = $pricesByProduct[$product['id']] ?? [];
            }
            
            jsonResponse(true, 'Preços carregados', $products);
            break;
            
        case 'save_client_price':
            $data = [
                'client_id' => intval($_POST['client_id']),
                'product_id' => intval($_POST['product_id']),
                'price' => floatval($_POST['price']),
                'min_quantity' => intval($_POST['min_quantity']),
                'max_quantity' => !empty($_POST['max_quantity']) ? intval($_POST['max_quantity']) : null
            ];
            
            // Verificar se já existe uma faixa conflitante
            $sql = "SELECT COUNT(*) as total FROM client_prices 
                    WHERE client_id = ? AND product_id = ? AND min_quantity = ?";
            $exists = query($sql, [$data['client_id'], $data['product_id'], $data['min_quantity']])->fetch()['total'];
            
            if ($exists > 0) {
                jsonResponse(false, 'Já existe uma faixa de preço com essa quantidade mínima');
            }
            
            $sql = "INSERT INTO client_prices (client_id, product_id, price, min_quantity, max_quantity)
                    VALUES (?, ?, ?, ?, ?)";
            query($sql, [
                $data['client_id'], $data['product_id'], $data['price'],
                $data['min_quantity'], $data['max_quantity']
            ]);
            jsonResponse(true, 'Faixa de preço adicionada com sucesso!');
            break;
            
        case 'delete_client_price':
            $id = $_POST['id'] ?? 0;
            $sql = "DELETE FROM client_prices WHERE id = ?";
            query($sql, [$id]);
            jsonResponse(true, 'Faixa de preço removida com sucesso!');
            break;
        
        // ============================================
        // NOTAS FISCAIS
        // ============================================
        
        case 'save_invoice':
            $clientId = intval($_POST['client_id']);
            $items = json_decode($_POST['items'], true);
            $observations = sanitize($_POST['observations'] ?? '');
            
            if (empty($items)) {
                jsonResponse(false, 'Adicione pelo menos um item à nota');
            }
            
            beginTransaction();
            
            try {
                // Calcular total
                $totalAmount = array_reduce($items, function($sum, $item) {
                    return $sum + $item['total'];
                }, 0);
                
                // Gerar número da nota
                $invoiceNumber = generateInvoiceNumber();
                
                // Inserir nota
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
                
                jsonResponse(true, 'Nota fiscal gerada com sucesso!', [
                    'invoice_id' => $invoiceId,
                    'invoice_number' => $invoiceNumber
                ]);
                
            } catch (Exception $e) {
                rollback();
                jsonResponse(false, 'Erro ao gerar nota fiscal: ' . $e->getMessage());
            }
            break;
            
        case 'get_invoice_details':
            $id = $_GET['id'] ?? 0;
            
            // Buscar dados da nota
            $sql = "SELECT i.*, c.name as client_name, c.cnpj as client_cnpj
                    FROM invoices i
                    JOIN clients c ON i.client_id = c.id
                    WHERE i.id = ?";
            $invoice = query($sql, [$id])->fetch();
            
            if (!$invoice) {
                jsonResponse(false, 'Nota não encontrada');
            }
            
            // Buscar itens
            $sql = "SELECT ii.*, p.name as product_name, p.code as product_code, p.size as product_size
                    FROM invoice_items ii
                    JOIN products p ON ii.product_id = p.id
                    WHERE ii.invoice_id = ?";
            $items = query($sql, [$id])->fetchAll();
            
            $invoice['items'] = $items;
            $invoice['issue_date'] = date('d/m/Y', strtotime($invoice['issue_date']));
            
            jsonResponse(true, 'Detalhes carregados', $invoice);
            break;
        
        // ============================================
        // CONFIGURAÇÕES DA EMPRESA
        // ============================================
        
        case 'get_company_settings':
            $sql = "SELECT * FROM company_settings LIMIT 1";
            $settings = query($sql)->fetch();
            jsonResponse(true, 'Configurações carregadas', $settings);
            break;
            
        case 'save_company_settings':
            $data = [
                'company_name' => sanitize($_POST['company_name']),
                'cnpj' => preg_replace('/[^0-9]/', '', $_POST['cnpj']),
                'address' => sanitize($_POST['address'] ?? ''),
                'city' => sanitize($_POST['city'] ?? ''),
                'state' => sanitize($_POST['state'] ?? ''),
                'zip_code' => sanitize($_POST['zip_code'] ?? ''),
                'phone' => sanitize($_POST['phone'] ?? ''),
                'email' => sanitize($_POST['email'] ?? '')
            ];
            
            // Verificar se já existe
            $sql = "SELECT COUNT(*) as total FROM company_settings";
            $exists = query($sql)->fetch()['total'] > 0;
            
            if ($exists) {
                $sql = "UPDATE company_settings SET 
                        company_name = ?, cnpj = ?, address = ?, city = ?,
                        state = ?, zip_code = ?, phone = ?, email = ?
                        WHERE id = 1";
            } else {
                $sql = "INSERT INTO company_settings 
                        (company_name, cnpj, address, city, state, zip_code, phone, email)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            }
            
            query($sql, [
                $data['company_name'], $data['cnpj'], $data['address'], $data['city'],
                $data['state'], $data['zip_code'], $data['phone'], $data['email']
            ]);
            
            jsonResponse(true, 'Configurações salvas com sucesso!');
            break;
        
        default:
            jsonResponse(false, 'Ação não reconhecida: ' . $action);
    }
    
} catch (Exception $e) {
    error_log("Erro no handler AJAX: " . $e->getMessage());
    jsonResponse(false, 'Erro no servidor: ' . $e->getMessage());
}
?>