<?php
/**
 * Página de Gerenciamento de Produtos
 * Sistema de Emissão de Notas Fiscais
 */
require_once '../inc/db.php';

// Buscar todos os produtos
$sql = "SELECT * FROM products ORDER BY name, size";
$products = query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Produtos - Sistema de Notas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .badge-active {
            background-color: #27ae60;
        }
        
        .badge-inactive {
            background-color: #e74c3c;
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-box-seam-fill"></i> Gerenciar Produtos</h1>
                    <p class="mb-0">Cadastre e gerencie os produtos (sacos de lixo)</p>
                </div>
                <a href="../index.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Botão Novo Produto -->
        <div class="mb-4">
            <button class="btn btn-warning btn-lg text-white" data-bs-toggle="modal" data-bs-target="#productModal">
                <i class="bi bi-plus-circle"></i> Novo Produto
            </button>
        </div>

        <!-- Tabela de Produtos -->
        <div class="card">
            <div class="card-body">
                <table id="productsTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Tamanho</th>
                            <th>Unidade</th>
                            <th>Preço Padrão</th>
                            <th>Status</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['code'] ?: '-') ?></td>
                            <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                            <td><?= htmlspecialchars($product['size']) ?></td>
                            <td><?= htmlspecialchars($product['unit']) ?></td>
                            <td><?= formatMoney($product['default_price']) ?></td>
                            <td>
                                <?php if ($product['active']): ?>
                                    <span class="badge badge-active">Ativo</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-primary btn-edit" 
                                        data-id="<?= $product['id'] ?>">
                                    <i class="bi bi-pencil"></i> Editar
                                </button>
                                <?php if ($product['active']): ?>
                                <button class="btn btn-sm btn-danger btn-delete" 
                                        data-id="<?= $product['id'] ?>">
                                    <i class="bi bi-x-circle"></i> Desativar
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Produto -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-box-seam"></i> <span id="modalTitle">Novo Produto</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="productForm">
                    <div class="modal-body">
                        <input type="hidden" id="productId" name="id">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="name" class="form-label">Nome do Produto *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       placeholder="Ex: Saco de Lixo Preto" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="code" class="form-label">Código</label>
                                <input type="text" class="form-control" id="code" name="code" 
                                       placeholder="Ex: SL-P-50L">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="size" class="form-label">Tamanho *</label>
                                <input type="text" class="form-control" id="size" name="size" 
                                       placeholder="Ex: 50 Litros" required>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label for="unit" class="form-label">Unidade *</label>
                                <select class="form-select" id="unit" name="unit" required>
                                    <option value="UN">UN (Unidade)</option>
                                    <option value="KG">KG (Quilograma)</option>
                                    <option value="CX">CX (Caixa)</option>
                                    <option value="PCT">PCT (Pacote)</option>
                                    <option value="RL">RL (Rolo)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label for="default_price" class="form-label">Preço Padrão *</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" class="form-control" id="default_price" 
                                           name="default_price" step="0.01" min="0" 
                                           placeholder="0.00" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Descrição</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="3" placeholder="Informações adicionais sobre o produto"></textarea>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="active" 
                                   name="active" checked>
                            <label class="form-check-label" for="active">
                                Produto ativo
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning text-white">
                            <i class="bi bi-check-circle"></i> Salvar Produto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Inicializar DataTable
            $('#productsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json'
                },
                order: [[1, 'asc']]
            });

            // Salvar produto
            $('#productForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=save_product',
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            $('#productModal').modal('hide');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            // Editar produto
            $('.btn-edit').on('click', function() {
                const productId = $(this).data('id');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'GET',
                    data: { action: 'get_product', id: productId },
                    success: function(response) {
                        if (response.success) {
                            const product = response.data;
                            $('#productId').val(product.id);
                            $('#name').val(product.name);
                            $('#code').val(product.code);
                            $('#size').val(product.size);
                            $('#unit').val(product.unit);
                            $('#default_price').val(product.default_price);
                            $('#description').val(product.description);
                            $('#active').prop('checked', product.active == 1);
                            $('#modalTitle').text('Editar Produto');
                            $('#productModal').modal('show');
                        }
                    }
                });
            });

            // Desativar produto
            $('.btn-delete').on('click', function() {
                if (!confirm('Deseja realmente desativar este produto?')) return;
                
                const productId = $(this).data('id');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: { action: 'delete_product', id: productId },
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            // Limpar formulário ao fechar modal
            $('#productModal').on('hidden.bs.modal', function() {
                $('#productForm')[0].reset();
                $('#productId').val('');
                $('#modalTitle').text('Novo Produto');
                $('#active').prop('checked', true);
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