<?php
/**
 * Página de Configuração de Preços por Cliente
 * Sistema de Emissão de Notas Fiscais
 */
require_once '../inc/db.php';

$clientId = $_GET['client_id'] ?? 0;

if (!$clientId) {
    header('Location: clientes.php');
    exit;
}

// Buscar dados do cliente
$sql = "SELECT * FROM clients WHERE id = ?";
$client = query($sql, [$clientId])->fetch();

if (!$client) {
    header('Location: clientes.php');
    exit;
}

// Buscar todos os produtos
$sql = "SELECT * FROM products WHERE active = 1 ORDER BY name, size";
$products = query($sql)->fetchAll();

// Buscar preços do cliente
$sql = "SELECT * FROM client_prices WHERE client_id = ? ORDER BY product_id, min_quantity";
$clientPrices = query($sql, [$clientId])->fetchAll();

// Organizar preços por produto
$pricesByProduct = [];
foreach ($clientPrices as $price) {
    if (!isset($pricesByProduct[$price['product_id']])) {
        $pricesByProduct[$price['product_id']] = [];
    }
    $pricesByProduct[$price['product_id']][] = $price;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Preços - <?= htmlspecialchars($client['name']) ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .client-info {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .product-price-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .product-price-card:hover {
            border-color: #9b59b6;
            box-shadow: 0 5px 15px rgba(155, 89, 182, 0.2);
        }
        
        .price-range {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            position: relative;
        }
        
        .price-badge {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .btn-remove-range {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .default-price-badge {
            background-color: #95a5a6;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-tag-fill"></i> Configurar Preços Personalizados</h1>
                    <p class="mb-0">Defina preços específicos e faixas de desconto</p>
                </div>
                <a href="clientes.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Voltar para Clientes
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Informações do Cliente -->
        <div class="client-info">
            <h4><i class="bi bi-person-circle"></i> Cliente Selecionado</h4>
            <div class="row mt-3">
                <div class="col-md-6">
                    <p class="mb-2"><strong>Nome:</strong> <?= htmlspecialchars($client['name']) ?></p>
                    <p class="mb-2"><strong>CNPJ:</strong> <?= formatCNPJ($client['cnpj']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-2"><strong>Cidade:</strong> <?= htmlspecialchars($client['city']) ?> - <?= htmlspecialchars($client['state']) ?></p>
                    <p class="mb-2"><strong>Telefone:</strong> <?= htmlspecialchars($client['phone']) ?></p>
                </div>
            </div>
        </div>

        <!-- Lista de Produtos -->
        <div class="mb-3">
            <h4><i class="bi bi-box-seam"></i> Produtos e Preços</h4>
            <p class="text-muted">Configure preços personalizados para este cliente. Se não configurar, o preço padrão será usado.</p>
        </div>

        <?php foreach ($products as $product): ?>
        <div class="product-price-card" data-product-id="<?= $product['id'] ?>">
            <div class="row align-items-center mb-3">
                <div class="col-md-6">
                    <h5 class="mb-1"><?= htmlspecialchars($product['name']) ?></h5>
                    <small class="text-muted">
                        <?= htmlspecialchars($product['size']) ?> | 
                        Código: <?= htmlspecialchars($product['code']) ?: 'N/A' ?> |
                        Unidade: <?= htmlspecialchars($product['unit']) ?>
                    </small>
                </div>
                <div class="col-md-3 text-center">
                    <span class="default-price-badge">Preço Padrão</span><br>
                    <strong style="font-size: 1.3rem; color: #95a5a6;"><?= formatMoney($product['default_price']) ?></strong>
                </div>
                <div class="col-md-3 text-end">
                    <button class="btn btn-success btn-sm btn-add-price" 
                            data-product-id="<?= $product['id'] ?>">
                        <i class="bi bi-plus-circle"></i> Adicionar Faixa
                    </button>
                </div>
            </div>

            <!-- Faixas de Preço Existentes -->
            <div class="price-ranges" id="ranges-<?= $product['id'] ?>">
                <?php if (isset($pricesByProduct[$product['id']])): ?>
                    <?php foreach ($pricesByProduct[$product['id']] as $priceRange): ?>
                    <div class="price-range">
                        <button class="btn btn-sm btn-danger btn-remove-range" 
                                data-range-id="<?= $priceRange['id'] ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                        
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <strong>Quantidade:</strong><br>
                                <span class="text-muted">
                                    <?= number_format($priceRange['min_quantity'], 0, ',', '.') ?>
                                    <?php if ($priceRange['max_quantity']): ?>
                                        a <?= number_format($priceRange['max_quantity'], 0, ',', '.') ?>
                                    <?php else: ?>
                                        ou mais
                                    <?php endif; ?>
                                    unidades
                                </span>
                            </div>
                            <div class="col-md-4 text-center">
                                <strong>Preço:</strong><br>
                                <span class="price-badge"><?= formatMoney($priceRange['price']) ?></span>
                            </div>
                            <div class="col-md-4 text-end">
                                <?php 
                                $discount = (($product['default_price'] - $priceRange['price']) / $product['default_price']) * 100;
                                if ($discount > 0):
                                ?>
                                <span class="badge bg-success">
                                    <i class="bi bi-arrow-down"></i> <?= number_format($discount, 1) ?>% desconto
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> Nenhuma faixa de preço configurada. 
                        Será usado o preço padrão.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Modal para Adicionar Faixa de Preço -->
    <div class="modal fade" id="priceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-tag"></i> Adicionar Faixa de Preço
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="priceForm">
                    <div class="modal-body">
                        <input type="hidden" id="modalProductId" name="product_id">
                        <input type="hidden" name="client_id" value="<?= $clientId ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Produto</label>
                            <input type="text" class="form-control" id="modalProductName" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="min_quantity" class="form-label">Quantidade Mínima *</label>
                                <input type="number" class="form-control" id="min_quantity" 
                                       name="min_quantity" min="1" value="1" required>
                                <small class="text-muted">A partir de quantas unidades</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="max_quantity" class="form-label">Quantidade Máxima</label>
                                <input type="number" class="form-control" id="max_quantity" 
                                       name="max_quantity" min="1">
                                <small class="text-muted">Deixe vazio para "ou mais"</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price" class="form-label">Preço Unitário *</label>
                            <div class="input-group">
                                <span class="input-group-text">R$</span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       step="0.01" min="0.01" required>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> 
                            <strong>Atenção:</strong> Configure as faixas de quantidade em ordem crescente 
                            para evitar conflitos.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Adicionar Faixa
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Adicionar nova faixa de preço
            $('.btn-add-price').on('click', function() {
                const productId = $(this).data('product-id');
                const productCard = $(this).closest('.product-price-card');
                const productName = productCard.find('h5').text();
                
                $('#modalProductId').val(productId);
                $('#modalProductName').val(productName);
                $('#priceModal').modal('show');
            });

            // Salvar faixa de preço
            $('#priceForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=save_client_price',
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            $('#priceModal').modal('hide');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    },
                    error: function() {
                        showAlert('Erro ao salvar preço', 'danger');
                    }
                });
            });

            // Remover faixa de preço
            $('.btn-remove-range').on('click', function() {
                if (!confirm('Deseja realmente remover esta faixa de preço?')) return;
                
                const rangeId = $(this).data('range-id');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: { 
                        action: 'delete_client_price', 
                        id: rangeId 
                    },
                    success: function(response) {
                        if (response.success) {
                            showAlert('Faixa de preço removida', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            // Limpar formulário ao fechar modal
            $('#priceModal').on('hidden.bs.modal', function() {
                $('#priceForm')[0].reset();
            });
        });

        function showAlert(message, type) {
            const alert = $(`
                <div class="alert alert-${type} alert-dismissible fade show position-fixed" 
                     style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            $('body').append(alert);
            setTimeout(() => alert.alert('close'), 3000);
        }
    </script>
</body>
</html>