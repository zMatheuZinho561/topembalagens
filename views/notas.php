<?php
/**
 * Página de Visualização de Notas Emitidas
 * Sistema de Emissão de Notas Fiscais
 */
require_once '../inc/db.php';

// Buscar notas fiscais
$sql = "SELECT 
            i.*,
            c.name as client_name,
            c.cnpj as client_cnpj,
            (SELECT COUNT(*) FROM invoice_items WHERE invoice_id = i.id) as items_count
        FROM invoices i
        JOIN clients c ON i.client_id = c.id
        ORDER BY i.id DESC
        LIMIT 500";

$invoices = query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notas Emitidas - Sistema de Notas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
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
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-issued {
            background-color: #27ae60;
            color: white;
        }
        
        .status-draft {
            background-color: #f39c12;
            color: white;
        }
        
        .status-cancelled {
            background-color: #e74c3c;
            color: white;
        }
        
        .invoice-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            background: white;
            transition: all 0.3s ease;
        }
        
        .invoice-card:hover {
            border-color: #e74c3c;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.2);
            transform: translateY(-2px);
        }
        
        .invoice-number {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .invoice-total {
            font-size: 1.5rem;
            font-weight: bold;
            color: #27ae60;
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-journal-text"></i> Notas Fiscais Emitidas</h1>
                    <p class="mb-0">Histórico completo de notas fiscais geradas</p>
                </div>
                <div>
                    <a href="nova_nota.php" class="btn btn-light me-2">
                        <i class="bi bi-plus-circle"></i> Nova Nota
                    </a>
                    <a href="../index.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Estatísticas Rápidas -->
        <div class="row g-3 mb-4">
            <?php
            $totalEmitted = count(array_filter($invoices, fn($i) => $i['status'] === 'issued'));
            $totalAmount = array_reduce($invoices, fn($sum, $i) => $sum + ($i['status'] === 'issued' ? $i['total_amount'] : 0), 0);
            $thisMonth = count(array_filter($invoices, fn($i) => 
                $i['status'] === 'issued' && 
                date('Y-m', strtotime($i['issue_date'])) === date('Y-m')
            ));
            $monthlyAmount = array_reduce(
                array_filter($invoices, fn($i) => 
                    $i['status'] === 'issued' && 
                    date('Y-m', strtotime($i['issue_date'])) === date('Y-m')
                ),
                fn($sum, $i) => $sum + $i['total_amount'],
                0
            );
            ?>
            
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-receipt-cutoff" style="font-size: 2rem; color: #3498db;"></i>
                        <h3 class="mt-2 mb-0"><?= $totalEmitted ?></h3>
                        <p class="text-muted mb-0">Total de Notas</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-currency-dollar" style="font-size: 2rem; color: #27ae60;"></i>
                        <h3 class="mt-2 mb-0"><?= formatMoney($totalAmount) ?></h3>
                        <p class="text-muted mb-0">Valor Total</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-calendar-check" style="font-size: 2rem; color: #f39c12;"></i>
                        <h3 class="mt-2 mb-0"><?= $thisMonth ?></h3>
                        <p class="text-muted mb-0">Notas este Mês</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-graph-up" style="font-size: 2rem; color: #e74c3c;"></i>
                        <h3 class="mt-2 mb-0"><?= formatMoney($monthlyAmount) ?></h3>
                        <p class="text-muted mb-0">Faturamento Mensal</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botões de Visualização -->
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-list-ul"></i> Lista de Notas</h4>
            <div>
                <button class="btn btn-outline-primary" id="viewTable">
                    <i class="bi bi-table"></i> Tabela
                </button>
                <button class="btn btn-outline-secondary active" id="viewCards">
                    <i class="bi bi-grid"></i> Cards
                </button>
            </div>
        </div>

        <!-- Visualização em Cards -->
        <div id="cardsView">
            <?php if (empty($invoices)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Nenhuma nota fiscal emitida ainda</h5>
                <p>Comece emitindo sua primeira nota fiscal</p>
                <a href="nova_nota.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Emitir Nova Nota
                </a>
            </div>
            <?php else: ?>
                <?php foreach ($invoices as $invoice): ?>
                <div class="invoice-card">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <div class="invoice-number"><?= htmlspecialchars($invoice['invoice_number']) ?></div>
                            <small class="text-muted">
                                <i class="bi bi-calendar3"></i> 
                                <?= date('d/m/Y', strtotime($invoice['issue_date'])) ?>
                            </small>
                        </div>
                        
                        <div class="col-md-4">
                            <h6 class="mb-1"><?= htmlspecialchars($invoice['client_name']) ?></h6>
                            <small class="text-muted">CNPJ: <?= formatCNPJ($invoice['client_cnpj']) ?></small>
                        </div>
                        
                        <div class="col-md-2 text-center">
                            <span class="status-badge status-<?= $invoice['status'] ?>">
                                <?php
                                $statusLabels = [
                                    'issued' => 'Emitida',
                                    'draft' => 'Rascunho',
                                    'cancelled' => 'Cancelada'
                                ];
                                echo $statusLabels[$invoice['status']] ?? $invoice['status'];
                                ?>
                            </span>
                            <div class="mt-2">
                                <small class="text-muted"><?= $invoice['items_count'] ?> itens</small>
                            </div>
                        </div>
                        
                        <div class="col-md-2 text-center">
                            <div class="invoice-total"><?= formatMoney($invoice['total_amount']) ?></div>
                        </div>
                        
                        <div class="col-md-1 text-end">
                            <div class="btn-group-vertical">
                                <a href="../pdf/generate.php?id=<?= $invoice['id'] ?>" 
                                   target="_blank" 
                                   class="btn btn-sm btn-danger mb-1"
                                   title="Ver PDF">
                                    <i class="bi bi-file-pdf"></i>
                                </a>
                                <button class="btn btn-sm btn-info text-white btn-view-details" 
                                        data-invoice-id="<?= $invoice['id'] ?>"
                                        title="Ver Detalhes">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Visualização em Tabela -->
        <div id="tableView" class="card d-none">
            <div class="card-body">
                <table id="invoicesTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>CNPJ</th>
                            <th>Status</th>
                            <th>Itens</th>
                            <th>Total</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $invoice): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($invoice['invoice_number']) ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($invoice['issue_date'])) ?></td>
                            <td><?= htmlspecialchars($invoice['client_name']) ?></td>
                            <td><?= formatCNPJ($invoice['client_cnpj']) ?></td>
                            <td>
                                <span class="status-badge status-<?= $invoice['status'] ?>">
                                    <?php
                                    $statusLabels = [
                                        'issued' => 'Emitida',
                                        'draft' => 'Rascunho',
                                        'cancelled' => 'Cancelada'
                                    ];
                                    echo $statusLabels[$invoice['status']] ?? $invoice['status'];
                                    ?>
                                </span>
                            </td>
                            <td><?= $invoice['items_count'] ?></td>
                            <td><strong><?= formatMoney($invoice['total_amount']) ?></strong></td>
                            <td class="text-center">
                                <a href="../pdf/generate.php?id=<?= $invoice['id'] ?>" 
                                   target="_blank" 
                                   class="btn btn-sm btn-danger">
                                    <i class="bi bi-file-pdf"></i> PDF
                                </a>
                                <button class="btn btn-sm btn-info text-white btn-view-details" 
                                        data-invoice-id="<?= $invoice['id'] ?>">
                                    <i class="bi bi-eye"></i> Detalhes
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-receipt-cutoff"></i> Detalhes da Nota Fiscal
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-danger" role="status">
                            <span class="visually-hidden">Carregando...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                    <a id="btnPrintPDF" href="#" target="_blank" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> Baixar PDF
                    </a>
                </div>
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
            // Alternar visualizações
            $('#viewTable').on('click', function() {
                $('#cardsView').addClass('d-none');
                $('#tableView').removeClass('d-none');
                $(this).addClass('active');
                $('#viewCards').removeClass('active');
                
                if (!$.fn.DataTable.isDataTable('#invoicesTable')) {
                    $('#invoicesTable').DataTable({
                        language: {
                            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json'
                        },
                        order: [[0, 'desc']]
                    });
                }
            });

            $('#viewCards').on('click', function() {
                $('#tableView').addClass('d-none');
                $('#cardsView').removeClass('d-none');
                $(this).addClass('active');
                $('#viewTable').removeClass('active');
            });

            // Ver detalhes da nota
            $(document).on('click', '.btn-view-details', function() {
                const invoiceId = $(this).data('invoice-id');
                loadInvoiceDetails(invoiceId);
            });
        });

        function loadInvoiceDetails(invoiceId) {
            $('#btnPrintPDF').attr('href', `../pdf/generate.php?id=${invoiceId}`);
            $('#detailsModal').modal('show');
            
            // Simular carregamento de detalhes (você pode criar um endpoint AJAX para isso)
            $.ajax({
                url: '../ajax/handlers.php',
                method: 'GET',
                data: { action: 'get_invoice_details', id: invoiceId },
                success: function(response) {
                    if (response.success) {
                        displayInvoiceDetails(response.data);
                    } else {
                        $('#detailsContent').html(`
                            <div class="alert alert-danger">
                                Erro ao carregar detalhes da nota
                            </div>
                        `);
                    }
                },
                error: function() {
                    $('#detailsContent').html(`
                        <div class="alert alert-info">
                            <h5>Funcionalidade em Desenvolvimento</h5>
                            <p>Os detalhes completos da nota estarão disponíveis em breve.</p>
                            <p>Por enquanto, você pode visualizar o PDF completo.</p>
                        </div>
                    `);
                }
            });
        }

        function displayInvoiceDetails(data) {
            // Implementar exibição dos detalhes
            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Informações da Nota</h6>
                        <p><strong>Número:</strong> ${data.invoice_number}</p>
                        <p><strong>Data:</strong> ${data.issue_date}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Cliente</h6>
                        <p><strong>Nome:</strong> ${data.client_name}</p>
                        <p><strong>CNPJ:</strong> ${data.client_cnpj}</p>
                    </div>
                </div>
            `;
            $('#detailsContent').html(html);
        }
    </script>
</body>
</html>