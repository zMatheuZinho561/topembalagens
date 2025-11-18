<?php
/**
 * Página de Emissão de Nova Nota Fiscal
 * Sistema de Emissão de Notas Fiscais
 */
require_once '../inc/db.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Nota Fiscal - Sistema de Notas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .page-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            font-weight: bold;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
        }
        
        .product-item {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .product-item:hover {
            background: #e9ecef;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .invoice-item {
            background: white;
            border: 2px solid #3498db;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
        }
        
        .total-section {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .btn-custom {
            padding: 12px 30px;
            font-weight: 500;
            border-radius: 8px;
        }
        
        .price-badge {
            background-color: #3498db;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-block;
        }
        
        .select2-container--default .select2-selection--single {
            height: 38px;
            padding: 6px 12px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-file-earmark-plus"></i> Emitir Nova Nota Fiscal</h1>
                    <p class="mb-0">Selecione o cliente e adicione os produtos</p>
                </div>
                <a href="../index.php" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Seleção de Cliente e Produtos -->
            <div class="col-lg-7">
                <!-- Seleção de Cliente -->
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-person-check"></i> 1. Selecione o Cliente
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="clientSelect" class="form-label">Cliente *</label>
                            <select id="clientSelect" class="form-select" required>
                                <option value="">-- Selecione um cliente --</option>
                            </select>
                        </div>
                        
                        <div id="clientInfo" class="alert alert-info d-none">
                            <h6 class="alert-heading"><i class="bi bi-info-circle"></i> Informações do Cliente</h6>
                            <div id="clientDetails"></div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Produtos -->
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-box-seam"></i> 2. Adicione Produtos à Nota
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <input type="text" id="searchProduct" class="form-control" 
                                   placeholder="🔍 Buscar produto...">
                        </div>
                        
                        <div id="productsList">
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-arrow-up-circle" style="font-size: 3rem;"></i>
                                <p class="mt-3">Selecione um cliente para ver os produtos disponíveis</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumo da Nota -->
            <div class="col-lg-5">
                <div class="card sticky-top" style="top: 20px;">
                    <div class="card-header">
                        <i class="bi bi-receipt"></i> Resumo da Nota
                    </div>
                    <div class="card-body">
                        <div id="invoiceItems">
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                                <p class="mt-3">Nenhum item adicionado</p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-3">
                            <label for="observations" class="form-label">Observações</label>
                            <textarea id="observations" class="form-control" rows="3" 
                                      placeholder="Informações adicionais..."></textarea>
                        </div>
                        
                        <div class="total-section text-center">
                            <div>TOTAL DA NOTA</div>
                            <div id="totalAmount" style="font-size: 2rem;">R$ 0,00</div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-3">
                            <button id="btnSaveInvoice" class="btn btn-success btn-lg btn-custom" disabled>
                                <i class="bi bi-check-circle"></i> Gerar Nota Fiscal
                            </button>
                            <button id="btnClearInvoice" class="btn btn-outline-danger btn-custom">
                                <i class="bi bi-trash"></i> Limpar Tudo
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Sucesso -->
    <div class="modal fade" id="successModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle"></i> Nota Fiscal Gerada!
                    </h5>
                </div>
                <div class="modal-body text-center">
                    <div style="font-size: 4rem; color: #27ae60;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h4 class="mt-3">Sucesso!</h4>
                    <p>Nota fiscal <strong id="invoiceNumber"></strong> gerada com sucesso!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                    <a id="btnViewPDF" href="#" target="_blank" class="btn btn-primary">
                        <i class="bi bi-file-pdf"></i> Ver PDF
                    </a>
                    <button id="btnNewInvoice" class="btn btn-success">
                        <i class="bi bi-plus-circle"></i> Nova Nota
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        // Variáveis globais
        let selectedClient = null;
        let availableProducts = [];
        let invoiceItems = [];
        let productsWithPrices = {};

        $(document).ready(function() {
            loadClients();
            initializeEventHandlers();
        });

        // Carregar lista de clientes
        function loadClients() {
            $.ajax({
                url: '../ajax/handlers.php',
                method: 'GET',
                data: { action: 'get_clients' },
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">-- Selecione um cliente --</option>';
                        response.data.forEach(client => {
                            options += `<option value="${client.id}">${client.name} - ${formatCNPJ(client.cnpj)}</option>`;
                        });
                        $('#clientSelect').html(options);
                        $('#clientSelect').select2({
                            placeholder: 'Buscar cliente...',
                            allowClear: true,
                            width: '100%'
                        });
                    }
                }
            });
        }

        // Inicializar event handlers
        function initializeEventHandlers() {
            // Ao selecionar cliente
            $('#clientSelect').on('change', function() {
                const clientId = $(this).val();
                if (clientId) {
                    loadClientPrices(clientId);
                } else {
                    $('#clientInfo').addClass('d-none');
                    $('#productsList').html('<div class="text-center text-muted py-5"><p>Selecione um cliente</p></div>');
                }
            });

            // Busca de produtos
            $('#searchProduct').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                filterProducts(searchTerm);
            });

            // Salvar nota
            $('#btnSaveInvoice').on('click', saveInvoice);

            // Limpar tudo
            $('#btnClearInvoice').on('click', clearInvoice);

            // Nova nota
            $('#btnNewInvoice').on('click', function() {
                $('#successModal').modal('hide');
                clearInvoice();
            });
        }

        // Carregar preços do cliente
        function loadClientPrices(clientId) {
            $.ajax({
                url: '../ajax/handlers.php',
                method: 'GET',
                data: { action: 'get_client_prices', client_id: clientId },
                success: function(response) {
                    if (response.success) {
                        selectedClient = clientId;
                        availableProducts = response.data;
                        
                        // Organizar produtos com preços
                        productsWithPrices = {};
                        response.data.forEach(product => {
                            productsWithPrices[product.id] = product;
                        });
                        
                        displayProducts();
                        showClientInfo();
                    }
                },
                error: function() {
                    showAlert('Erro ao carregar preços do cliente', 'danger');
                }
            });
        }

        // Exibir informações do cliente
        function showClientInfo() {
            const selectedOption = $('#clientSelect option:selected');
            $('#clientDetails').html(`
                <strong>Nome:</strong> ${selectedOption.text()}<br>
                <strong>Produtos disponíveis:</strong> ${availableProducts.length}
            `);
            $('#clientInfo').removeClass('d-none');
        }

        // Exibir produtos
        function displayProducts() {
            if (availableProducts.length === 0) {
                $('#productsList').html('<div class="alert alert-warning">Nenhum produto disponível</div>');
                return;
            }

            let html = '';
            availableProducts.forEach(product => {
                const price = getProductPrice(product, 1);
                html += `
                    <div class="product-item" data-product-id="${product.id}">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h6 class="mb-1">${product.name}</h6>
                                <small class="text-muted">${product.size} | Código: ${product.code || 'N/A'}</small>
                            </div>
                            <div class="col-md-3 text-center">
                                <span class="price-badge">R$ ${price.toFixed(2)}</span>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control qty-input" 
                                           min="1" value="1" data-product-id="${product.id}">
                                    <button class="btn btn-primary btn-add-item" data-product-id="${product.id}">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });

            $('#productsList').html(html);

            // Event handlers para adicionar items
            $('.btn-add-item').on('click', function() {
                const productId = $(this).data('product-id');
                const quantity = parseInt($(`.qty-input[data-product-id="${productId}"]`).val());
                addItemToInvoice(productId, quantity);
            });
        }

        // Filtrar produtos
        function filterProducts(searchTerm) {
            $('.product-item').each(function() {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.includes(searchTerm));
            });
        }

        // Obter preço do produto baseado na quantidade
        function getProductPrice(product, quantity) {
            if (!product.prices || product.prices.length === 0) {
                return parseFloat(product.default_price);
            }

            // Encontrar o preço correto baseado na faixa de quantidade
            for (let priceRange of product.prices) {
                const min = priceRange.min_quantity;
                const max = priceRange.max_quantity;
                
                if (max === null && quantity >= min) {
                    return parseFloat(priceRange.price);
                } else if (quantity >= min && quantity <= max) {
                    return parseFloat(priceRange.price);
                }
            }

            return parseFloat(product.default_price);
        }

        // Adicionar item à nota
        function addItemToInvoice(productId, quantity) {
            const product = productsWithPrices[productId];
            if (!product) return;

            // Verificar se já existe
            const existingIndex = invoiceItems.findIndex(item => item.product_id === productId);
            
            if (existingIndex >= 0) {
                invoiceItems[existingIndex].quantity += quantity;
            } else {
                const unitPrice = getProductPrice(product, quantity);
                invoiceItems.push({
                    product_id: productId,
                    name: product.name,
                    size: product.size,
                    code: product.code,
                    unit: product.unit || 'UN',
                    quantity: quantity,
                    unit_price: unitPrice,
                    total: unitPrice * quantity
                });
            }

            displayInvoiceItems();
            showAlert('Produto adicionado à nota!', 'success');
        }

        // Exibir items da nota
        function displayInvoiceItems() {
            if (invoiceItems.length === 0) {
                $('#invoiceItems').html('<div class="text-center text-muted py-5"><i class="bi bi-cart-x" style="font-size: 3rem;"></i><p class="mt-3">Nenhum item adicionado</p></div>');
                $('#btnSaveInvoice').prop('disabled', true);
                updateTotal();
                return;
            }

            let html = '';
            invoiceItems.forEach((item, index) => {
                html += `
                    <div class="invoice-item">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">${item.name}</h6>
                                <small class="text-muted">${item.size}</small>
                            </div>
                            <button class="btn btn-sm btn-danger btn-remove-item" data-index="${index}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Quantidade:</small><br>
                                <input type="number" class="form-control form-control-sm qty-change" 
                                       min="1" value="${item.quantity}" data-index="${index}">
                            </div>
                            <div class="col-6 text-end">
                                <small class="text-muted">Preço Unit.:</small><br>
                                <strong>R$ ${item.unit_price.toFixed(2)}</strong>
                            </div>
                        </div>
                        <div class="mt-2 pt-2 border-top text-end">
                            <strong>Total: R$ ${item.total.toFixed(2)}</strong>
                        </div>
                    </div>
                `;
            });

            $('#invoiceItems').html(html);
            $('#btnSaveInvoice').prop('disabled', false);

            // Event handlers
            $('.btn-remove-item').on('click', function() {
                const index = $(this).data('index');
                removeItemFromInvoice(index);
            });

            $('.qty-change').on('change', function() {
                const index = $(this).data('index');
                const newQty = parseInt($(this).val());
                updateItemQuantity(index, newQty);
            });

            updateTotal();
        }

        // Remover item
        function removeItemFromInvoice(index) {
            invoiceItems.splice(index, 1);
            displayInvoiceItems();
        }

        // Atualizar quantidade
        function updateItemQuantity(index, quantity) {
            if (quantity < 1) quantity = 1;
            
            const item = invoiceItems[index];
            const product = productsWithPrices[item.product_id];
            const unitPrice = getProductPrice(product, quantity);
            
            item.quantity = quantity;
            item.unit_price = unitPrice;
            item.total = unitPrice * quantity;
            
            displayInvoiceItems();
        }

        // Atualizar total
        function updateTotal() {
            const total = invoiceItems.reduce((sum, item) => sum + item.total, 0);
            $('#totalAmount').text('R$ ' + total.toFixed(2).replace('.', ','));
        }

        // Salvar nota fiscal
        function saveInvoice() {
            if (!selectedClient || invoiceItems.length === 0) {
                showAlert('Selecione um cliente e adicione produtos', 'warning');
                return;
            }

            $('#btnSaveInvoice').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Gerando...');

            $.ajax({
                url: '../ajax/handlers.php',
                method: 'POST',
                data: {
                    action: 'save_invoice',
                    client_id: selectedClient,
                    items: JSON.stringify(invoiceItems),
                    observations: $('#observations').val()
                },
                success: function(response) {
                    if (response.success) {
                        $('#invoiceNumber').text(response.data.invoice_number);
                        $('#btnViewPDF').attr('href', `../pdf/generate.php?id=${response.data.invoice_id}`);
                        $('#successModal').modal('show');
                    } else {
                        showAlert(response.message, 'danger');
                        $('#btnSaveInvoice').prop('disabled', false).html('<i class="bi bi-check-circle"></i> Gerar Nota Fiscal');
                    }
                },
                error: function() {
                    showAlert('Erro ao gerar nota fiscal', 'danger');
                    $('#btnSaveInvoice').prop('disabled', false).html('<i class="bi bi-check-circle"></i> Gerar Nota Fiscal');
                }
            });
        }

        // Limpar nota
        function clearInvoice() {
            if (invoiceItems.length > 0) {
                if (!confirm('Deseja realmente limpar todos os itens?')) return;
            }
            
            invoiceItems = [];
            $('#observations').val('');
            $('#clientSelect').val('').trigger('change');
            displayInvoiceItems();
        }

        // Exibir alerta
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

        // Formatar CNPJ
        function formatCNPJ(cnpj) {
            return cnpj.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/, "$1.$2.$3/$4-$5");
        }
    </script>
</body>
</html>