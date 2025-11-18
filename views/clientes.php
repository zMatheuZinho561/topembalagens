<?php
/**
 * Página de Gerenciamento de Clientes
 * Sistema de Emissão de Notas Fiscais
 */
require_once '../inc/db.php';

// Buscar todos os clientes
$sql = "SELECT * FROM clients ORDER BY name";
$clients = query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Clientes - Sistema de Notas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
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
        
        .table-hover tbody tr:hover {
            background-color: #e3f2fd;
            cursor: pointer;
        }
        
        .btn-action {
            padding: 5px 10px;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-people-fill"></i> Gerenciar Clientes</h1>
                    <p class="mb-0">Cadastre e gerencie os clientes do sistema</p>
                </div>
                <a href="../index.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Botão Novo Cliente -->
        <div class="mb-4">
            <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#clientModal">
                <i class="bi bi-plus-circle"></i> Novo Cliente
            </button>
        </div>

        <!-- Tabela de Clientes -->
        <div class="card">
            <div class="card-body">
                <table id="clientsTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>CNPJ</th>
                            <th>Cidade</th>
                            <th>Telefone</th>
                            <th>Email</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $client): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($client['name']) ?></strong></td>
                            <td><?= formatCNPJ($client['cnpj']) ?></td>
                            <td><?= htmlspecialchars($client['city']) ?> - <?= htmlspecialchars($client['state']) ?></td>
                            <td><?= htmlspecialchars($client['phone']) ?></td>
                            <td><?= htmlspecialchars($client['email']) ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-primary btn-action btn-edit" 
                                        data-id="<?= $client['id'] ?>">
                                    <i class="bi bi-pencil"></i> Editar
                                </button>
                                <a href="precos.php?client_id=<?= $client['id'] ?>" 
                                   class="btn btn-sm btn-info btn-action text-white">
                                    <i class="bi bi-tag"></i> Preços
                                </a>
                                <button class="btn btn-sm btn-danger btn-action btn-delete" 
                                        data-id="<?= $client['id'] ?>">
                                    <i class="bi bi-trash"></i> Excluir
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Cliente -->
    <div class="modal fade" id="clientModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus"></i> <span id="modalTitle">Novo Cliente</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="clientForm">
                    <div class="modal-body">
                        <input type="hidden" id="clientId" name="id">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="name" class="form-label">Nome / Razão Social *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="cnpj" class="form-label">CNPJ *</label>
                                <input type="text" class="form-control" id="cnpj" name="cnpj" 
                                       placeholder="00.000.000/0000-00" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="address" class="form-label">Endereço</label>
                                <input type="text" class="form-control" id="address" name="address">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="zip_code" class="form-label">CEP</label>
                                <input type="text" class="form-control" id="zip_code" name="zip_code" 
                                       placeholder="00000-000">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="city" class="form-label">Cidade</label>
                                <input type="text" class="form-control" id="city" name="city">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="state" class="form-label">UF</label>
                                <select class="form-select" id="state" name="state">
                                    <option value="">Selecione</option>
                                    <option value="AC">AC</option>
                                    <option value="AL">AL</option>
                                    <option value="AP">AP</option>
                                    <option value="AM">AM</option>
                                    <option value="BA">BA</option>
                                    <option value="CE">CE</option>
                                    <option value="DF">DF</option>
                                    <option value="ES">ES</option>
                                    <option value="GO">GO</option>
                                    <option value="MA">MA</option>
                                    <option value="MT">MT</option>
                                    <option value="MS">MS</option>
                                    <option value="MG">MG</option>
                                    <option value="PA">PA</option>
                                    <option value="PB">PB</option>
                                    <option value="PR">PR</option>
                                    <option value="PE">PE</option>
                                    <option value="PI">PI</option>
                                    <option value="RJ">RJ</option>
                                    <option value="RN">RN</option>
                                    <option value="RS">RS</option>
                                    <option value="RO">RO</option>
                                    <option value="RR">RR</option>
                                    <option value="SC">SC</option>
                                    <option value="SP">SP</option>
                                    <option value="SE">SE</option>
                                    <option value="TO">TO</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Telefone</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       placeholder="(00) 0000-0000">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="observations" class="form-label">Observações</label>
                            <textarea class="form-control" id="observations" name="observations" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Salvar Cliente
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Inicializar DataTable
            $('#clientsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json'
                },
                order: [[0, 'asc']]
            });

            // Máscaras
            $('#cnpj').mask('00.000.000/0000-00');
            $('#zip_code').mask('00000-000');
            $('#phone').mask('(00) 0000-00009');

            // Salvar cliente
            $('#clientForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=save_client',
                    success: function(response) {
                        if (response.success) {
                            showAlert(response.message, 'success');
                            $('#clientModal').modal('hide');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            // Editar cliente
            $('.btn-edit').on('click', function() {
                const clientId = $(this).data('id');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'GET',
                    data: { action: 'get_client', id: clientId },
                    success: function(response) {
                        if (response.success) {
                            const client = response.data;
                            $('#clientId').val(client.id);
                            $('#name').val(client.name);
                            $('#cnpj').val(client.cnpj);
                            $('#address').val(client.address);
                            $('#city').val(client.city);
                            $('#state').val(client.state);
                            $('#zip_code').val(client.zip_code);
                            $('#phone').val(client.phone);
                            $('#email').val(client.email);
                            $('#observations').val(client.observations);
                            $('#modalTitle').text('Editar Cliente');
                            $('#clientModal').modal('show');
                        }
                    }
                });
            });

            // Excluir cliente
            $('.btn-delete').on('click', function() {
                if (!confirm('Deseja realmente excluir este cliente?')) return;
                
                const clientId = $(this).data('id');
                
                $.ajax({
                    url: '../ajax/handlers.php',
                    method: 'POST',
                    data: { action: 'delete_client', id: clientId },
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
            $('#clientModal').on('hidden.bs.modal', function() {
                $('#clientForm')[0].reset();
                $('#clientId').val('');
                $('#modalTitle').text('Novo Cliente');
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