<?php
/**
 * Página de Configuração de Preços por Cliente - VERSÃO SIMPLIFICADA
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

// Buscar todos os produtos com preços do cliente
$sql = "SELECT 
            p.*,
            cp.id as price_id,
            cp.price as client_price
        FROM products p
        LEFT JOIN client_prices cp ON p.id = cp.product_id AND cp.client_id = ?
        WHERE p.active = 1
        ORDER BY p.name, p.size";
$products = query($sql, [$clientId])->fetchAll();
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
        
        .price-badge {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 1.1rem;
            font-weight: bold;
        }
        
        .default-price-badge {
            background-color: #95a5a6;
            color: white;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
        }
        
        .custom-price-input {
            max-width: 200px;
        }
        
        .has-custom-price {
            border-color: #27ae60;
            background-color: #f0fff4;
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
                    <p class="mb-0">Defina preços específicos para este cliente</p>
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

        <!-- Instruções -->
        <div class="alert alert-info mb-4">
            <i class="bi bi-info-circle"></i> 
            <strong>Como usar:</strong> Digite o preço personalizado para cada produto. Se não definir um preço, o preço padrão será usado nas notas fiscais.
        </div>

        <!-- Lista de Produtos -->
        <div class="mb-3">
            <h4><i class="bi bi-box-seam"></i> Produtos e Preços</h4>
        </div>

        <?php foreach ($products as $product): 
            $hasCustomPrice = !empty($product['client_price']);
            $cardClass = $hasCustomPrice ? 'has-custom-price' : '';
        ?>
        <div class="product-price-card <?= $cardClass ?>" data-product-id="<?= $product['id'] ?>">
            <div class="row align-items-center">
                <div class="col-md-5">
                    <h5 class="mb-1">
                        <?= htmlspecialchars($product['name']) ?>
                        <?php if ($hasCustomPrice): ?>
                        <i class="bi bi-check-circle-fill text-success" title="Preço personalizado configurado"></i>
                        <?php endif; ?>
                    </h5>
                    <small class="text-muted">
                        <?= htmlspecialchars($product['size']) ?> | 
                        Código: <?= htmlspecialchars($product['code']) ?: 'N/A' ?> |
                        Unidade: <?= htmlspecialchars($product['unit']) ?>
                    </small>
                </div>
                
                <div class="col-md-3 text-center">
                    <span class="default-price-badge">Preço Padrão</span><br>
                    <strong style="font-size: 1.2rem; color: #95a5a6;">
                        <?= formatMoney($product['default_price']) ?>
                    </strong>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label mb-1">
                        <strong>Preço Personalizado:</strong>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">R$</span>
                        <input type="number" 
                               class="form-control price-input" 
                               step="0.01" 
                               min="0.01"
                               placeholder="<?= number_format($product['default_price'], 2, ',', '.') ?>"
                               value="<?= $hasCustomPrice ? number_format($product['client_price'], 2, '.', '') : '' ?>"
                               data-product-id="<?= $product['id'] ?>"
                               data-price-id="<?= $product['price_id'] ?? '' ?>">
                        <button class="btn btn-success btn-save-price" 
                                data-product-id="<?= $product['id'] ?>"
                                <?= !$hasCustomPrice ? 'style="display:none;"' : '' ?>>
                            <i class="bi bi-check"></i>
                        </button>
                        <?php if ($hasCustomPrice): ?>
                        <button class="btn btn-danger btn-remove-price" 
                                data-price-id="<?= $product['price_id'] ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php if ($hasCustomPrice): 
                        $discount = (($product['default_price'] - $product['client_price']) / $product['default_price']) * 100;
                    ?>
                    <small class="text-muted mt-1 d-block">
                        <?php if ($discount > 0): ?>
                            <span class="text-success">
                                <i class="bi bi-arrow-down"></i> <?= number_format($discount, 1) ?>% desconto
                            </span>
                        <?php elseif ($discount < 0): ?>
                            <span class="text-danger">
                                <i class="bi bi-arrow-up"></i> <?= number_format(abs($discount), 1) ?>% acréscimo
                            </span>
                        <?php endif; ?>
                    </small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        $(document).ready(function() {
            const clientId = <?= $clientId ?>;
            
            // Mostrar botão de salvar ao digitar
            $('.price-input').on('input', function() {
                const productId = $(this).data('product-id');
                const value = $(this).val();
                const saveBtn = $(`.btn-save-price[data-product-id="${productId}"]`);
                
                if (value && parseFloat(value) > 0) {
                    saveBtn.show();
                } else {
                    saveBtn.hide();
                }
            });
            
            // Salvar preço
            $(document).on('click', '.btn-save-price', function() {
                const productId = $(this).data('product-id');
                const priceInput = $(`.price-input[data-product-id="${productId}"]`);
                const price = parseFloat(priceInput.val());
                
                if (!price || price <= 0) {
                    showAlert('Digite um preço válido', 'warning');
                    return;
                }
                
                $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: {
                        action: 'save_client_price',
                        client_id: clientId,
                        product_id: productId,
                        price: price
                    },
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    },
                    error: function() {
                        showAlert('Erro ao salvar preço', 'danger');
                    },
                    complete: function() {
                        $(`.btn-save-price[data-product-id="${productId}"]`)
                            .prop('disabled', false)
                            .html('<i class="bi bi-check"></i>');
                    }
                });
            });
            
            // Remover preço personalizado
            $('.btn-remove-price').on('click', function() {
                if (!confirm('Deseja realmente remover este preço personalizado? O preço padrão será usado.')) {
                    return;
                }
                
                const priceId = $(this).data('price-id');
                const btn = $(this);
                
                btn.prop('disabled', true);
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: {
                        action: 'delete_client_price',
                        id: priceId
                    },
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(response.message, 'danger');
                            btn.prop('disabled', false);
                        }
                    },
                    error: function() {
                        showAlert('Erro ao remover preço', 'danger');
                        btn.prop('disabled', false);
                    }
                });
            });
            
            // Enter para salvar
            $('.price-input').on('keypress', function(e) {
                if (e.which === 13) {
                    const productId = $(this).data('product-id');
                    $(`.btn-save-price[data-product-id="${productId}"]`).click();
                }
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