<?php
/**
 * Gerador de PDF para Notas Fiscais
 * Utiliza Dompdf
 * 
 * Instalação: composer require dompdf/dompdf
 */

require_once '../inc/db.php';
require_once '../vendor/autoload.php'; // Autoload do Composer

use Dompdf\Dompdf;
use Dompdf\Options;

$invoiceId = $_GET['id'] ?? 0;

if (!$invoiceId) {
    die('ID da nota não fornecido');
}

// Buscar dados da nota fiscal
$sql = "SELECT 
            i.*,
            c.name as client_name,
            c.cnpj as client_cnpj,
            c.address as client_address,
            c.city as client_city,
            c.state as client_state,
            c.zip_code as client_zip_code,
            c.phone as client_phone
        FROM invoices i
        JOIN clients c ON i.client_id = c.id
        WHERE i.id = ?";

$stmt = query($sql, [$invoiceId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die('Nota fiscal não encontrada');
}

// Buscar itens da nota
$sql = "SELECT 
            ii.*,
            p.name as product_name,
            p.code as product_code,
            p.size as product_size,
            p.unit as product_unit
        FROM invoice_items ii
        JOIN products p ON ii.product_id = p.id
        WHERE ii.invoice_id = ?
        ORDER BY ii.id";

$stmt = query($sql, [$invoiceId]);
$items = $stmt->fetchAll();

// Buscar dados da empresa
$sql = "SELECT * FROM company_settings LIMIT 1";
$stmt = query($sql);
$company = $stmt->fetch();

// Gerar HTML para o PDF
$html = generateInvoiceHTML($invoice, $items, $company);

// Configurar Dompdf
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Salvar PDF no servidor
$pdfOutput = $dompdf->output();
$pdfFileName = "nota_" . $invoice['invoice_number'] . ".pdf";
$pdfPath = PDF_PATH . $pdfFileName;
file_put_contents($pdfPath, $pdfOutput);

// Atualizar caminho do PDF na nota
$sql = "UPDATE invoices SET pdf_path = ? WHERE id = ?";
query($sql, [$pdfFileName, $invoiceId]);

// Exibir PDF no navegador
$dompdf->stream($pdfFileName, ['Attachment' => false]);

/**
 * Gerar HTML da nota fiscal
 */
function generateInvoiceHTML($invoice, $items, $company) {
    $html = '
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Nota Fiscal - ' . htmlspecialchars($invoice['invoice_number']) . '</title>
        <style>
            @page {
                margin: 20mm;
            }
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: "DejaVu Sans", Arial, sans-serif;
                font-size: 11pt;
                color: #333;
                line-height: 1.4;
            }
            
            .container {
                width: 100%;
                max-width: 800px;
                margin: 0 auto;
            }
            
            .header {
                border: 2px solid #000;
                padding: 15px;
                margin-bottom: 20px;
                background-color: #f8f9fa;
            }
            
            .header-content {
                display: table;
                width: 100%;
            }
            
            .logo-section {
                display: table-cell;
                width: 25%;
                vertical-align: middle;
                text-align: center;
            }
            
            .logo {
                max-width: 120px;
                max-height: 80px;
            }
            
            .company-info {
                display: table-cell;
                width: 75%;
                vertical-align: middle;
                padding-left: 20px;
            }
            
            .company-name {
                font-size: 18pt;
                font-weight: bold;
                color: #2c3e50;
                margin-bottom: 5px;
            }
            
            .company-details {
                font-size: 9pt;
                color: #555;
                line-height: 1.6;
            }
            
            .invoice-title {
                text-align: center;
                font-size: 16pt;
                font-weight: bold;
                background-color: #2c3e50;
                color: white;
                padding: 10px;
                margin-bottom: 20px;
            }
            
            .info-section {
                border: 1px solid #ddd;
                padding: 15px;
                margin-bottom: 20px;
                background-color: #f8f9fa;
            }
            
            .info-row {
                margin-bottom: 8px;
            }
            
            .info-label {
                font-weight: bold;
                color: #2c3e50;
                display: inline-block;
                width: 150px;
            }
            
            .info-value {
                color: #555;
            }
            
            .items-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            
            .items-table th {
                background-color: #2c3e50;
                color: white;
                padding: 10px;
                text-align: left;
                font-weight: bold;
                border: 1px solid #000;
            }
            
            .items-table td {
                padding: 8px 10px;
                border: 1px solid #ddd;
            }
            
            .items-table tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            
            .text-right {
                text-align: right;
            }
            
            .text-center {
                text-align: center;
            }
            
            .total-section {
                margin-top: 20px;
                text-align: right;
            }
            
            .total-row {
                margin-bottom: 10px;
                font-size: 12pt;
            }
            
            .total-label {
                font-weight: bold;
                display: inline-block;
                width: 200px;
            }
            
            .total-value {
                display: inline-block;
                width: 150px;
                text-align: right;
            }
            
            .grand-total {
                background-color: #2c3e50;
                color: white;
                padding: 12px;
                font-size: 14pt;
                font-weight: bold;
                margin-top: 10px;
            }
            
            .observations {
                border: 1px solid #ddd;
                padding: 15px;
                margin-top: 20px;
                background-color: #fffbf0;
            }
            
            .observations-title {
                font-weight: bold;
                color: #2c3e50;
                margin-bottom: 8px;
            }
            
            .footer {
                margin-top: 40px;
                padding-top: 20px;
                border-top: 2px solid #ddd;
                text-align: center;
                font-size: 9pt;
                color: #777;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <!-- Cabeçalho -->
            <div class="header">
                <div class="header-content">
                    <div class="logo-section">';
    
    if (!empty($company['logo_path']) && file_exists(UPLOAD_PATH . $company['logo_path'])) {
        $logoData = base64_encode(file_get_contents(UPLOAD_PATH . $company['logo_path']));
        $logoSrc = 'data:image/png;base64,' . $logoData;
        $html .= '<img src="' . $logoSrc . '" alt="Logo" class="logo">';
    } else {
        $html .= '<div style="width:120px;height:80px;border:2px dashed #ccc;display:flex;align-items:center;justify-content:center;font-size:10pt;color:#999;">LOGO</div>';
    }
    
    $html .= '
                    </div>
                    <div class="company-info">
                        <div class="company-name">' . htmlspecialchars($company['company_name']) . '</div>
                        <div class="company-details">
                            CNPJ: ' . formatCNPJ($company['cnpj']) . '<br>
                            ' . htmlspecialchars($company['address']) . '<br>
                            ' . htmlspecialchars($company['city']) . ' - ' . htmlspecialchars($company['state']) . ' - CEP: ' . $company['zip_code'] . '<br>
                            Tel: ' . htmlspecialchars($company['phone']) . ' | Email: ' . htmlspecialchars($company['email']) . '
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Título -->
            <div class="invoice-title">
                NOTA FISCAL DE SAÍDA Nº ' . htmlspecialchars($invoice['invoice_number']) . '
            </div>
            
            <!-- Informações do Cliente -->
            <div class="info-section">
                <h3 style="margin-bottom:10px;color:#2c3e50;">DADOS DO CLIENTE</h3>
                <div class="info-row">
                    <span class="info-label">Cliente:</span>
                    <span class="info-value">' . htmlspecialchars($invoice['client_name']) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">CNPJ:</span>
                    <span class="info-value">' . formatCNPJ($invoice['client_cnpj']) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Endereço:</span>
                    <span class="info-value">' . htmlspecialchars($invoice['client_address']) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cidade/UF:</span>
                    <span class="info-value">' . htmlspecialchars($invoice['client_city']) . ' - ' . htmlspecialchars($invoice['client_state']) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Telefone:</span>
                    <span class="info-value">' . htmlspecialchars($invoice['client_phone']) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Data de Emissão:</span>
                    <span class="info-value">' . date('d/m/Y', strtotime($invoice['issue_date'])) . '</span>
                </div>
            </div>
            
            <!-- Tabela de Itens -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width:10%">Código</th>
                        <th style="width:35%">Produto</th>
                        <th style="width:15%">Tamanho</th>
                        <th style="width:10%" class="text-center">Qtd</th>
                        <th style="width:15%" class="text-right">Preço Unit.</th>
                        <th style="width:15%" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>';
    
    $subtotal = 0;
    foreach ($items as $item) {
        $itemTotal = floatval($item['total_price']);
        $subtotal += $itemTotal;
        
        $html .= '
                    <tr>
                        <td>' . htmlspecialchars($item['product_code']) . '</td>
                        <td>' . htmlspecialchars($item['product_name']) . '</td>
                        <td>' . htmlspecialchars($item['product_size']) . '</td>
                        <td class="text-center">' . number_format($item['quantity'], 0, ',', '.') . ' ' . $item['product_unit'] . '</td>
                        <td class="text-right">' . formatMoney($item['unit_price']) . '</td>
                        <td class="text-right"><strong>' . formatMoney($itemTotal) . '</strong></td>
                    </tr>';
    }
    
    $html .= '
                </tbody>
            </table>
            
            <!-- Totais -->
            <div class="total-section">
                <div class="total-row">
                    <span class="total-label">Subtotal:</span>
                    <span class="total-value">' . formatMoney($subtotal) . '</span>
                </div>
                <div class="grand-total">
                    <span class="total-label">TOTAL DA NOTA:</span>
                    <span class="total-value">' . formatMoney($invoice['total_amount']) . '</span>
                </div>
            </div>';
    
    // Observações
    if (!empty($invoice['observations'])) {
        $html .= '
            <div class="observations">
                <div class="observations-title">OBSERVAÇÕES:</div>
                <div>' . nl2br(htmlspecialchars($invoice['observations'])) . '</div>
            </div>';
    }
    
    $html .= '
            <!-- Rodapé -->
            <div class="footer">
                Este documento é uma nota fiscal simplificada gerada pelo Sistema de Emissão de Notas<br>
                Emitido em ' . date('d/m/Y H:i:s') . '
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}