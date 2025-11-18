<?php
/**
 * Página Principal do Sistema
 * Sistema de Emissão de Notas Fiscais
 */
require_once 'inc/db.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Emissão de Notas Fiscais</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --danger-color: #e74c3c;
        }
        
        body {
            background-color: #ecf0f1;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, #34495e 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .hero-title {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .feature-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
            background: white;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
        }
        
        .feature-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .btn-custom {
            padding: 12px 30px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .stats-label {
            color: #7f8c8d;
            font-size: 1rem;
            margin-top: 10px;
        }
        
        footer {
            background-color: var(--primary-color);
            color: white;
            padding: 30px 0;
            margin-top: 60px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-receipt"></i> Sistema de Notas
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="bi bi-house-door"></i> Início
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="views/nova_nota.php">
                            <i class="bi bi-file-earmark-plus"></i> Nova Nota
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="views/clientes.php">
                            <i class="bi bi-people"></i> Clientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="views/produtos.php">
                            <i class="bi bi-box-seam"></i> Produtos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="views/notas.php">
                            <i class="bi bi-journal-text"></i> Notas Emitidas
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="hero-title">
                <i class="bi bi-receipt-cutoff"></i> Sistema de Emissão de Notas Fiscais
            </h1>
            <p class="lead">Controle completo das vendas de sacos de lixo com emissão automatizada de notas fiscais</p>
            <a href="views/nova_nota.php" class="btn btn-light btn-lg btn-custom mt-3">
                <i class="bi bi-plus-circle"></i> Emitir Nova Nota
            </a>
        </div>
    </div>

    <!-- Estatísticas Rápidas -->
    <div class="container mb-5">
        <div class="row g-4">
            <?php
            // Buscar estatísticas
            $sql = "SELECT COUNT(*) as total FROM clients";
            $totalClients = query($sql)->fetch()['total'];
            
            $sql = "SELECT COUNT(*) as total FROM products WHERE active = 1";
            $totalProducts = query($sql)->fetch()['total'];
            
            $sql = "SELECT COUNT(*) as total FROM invoices";
            $totalInvoices = query($sql)->fetch()['total'];
            
            $sql = "SELECT SUM(total_amount) as total FROM invoices WHERE MONTH(issue_date) = MONTH(CURDATE())";
            $monthlyRevenue = query($sql)->fetch()['total'] ?? 0;
            ?>
            
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-people-fill" style="font-size: 2rem; color: var(--secondary-color);"></i>
                    <div class="stats-number"><?php echo $totalClients; ?></div>
                    <div class="stats-label">Clientes Cadastrados</div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-box-seam-fill" style="font-size: 2rem; color: var(--success-color);"></i>
                    <div class="stats-number"><?php echo $totalProducts; ?></div>
                    <div class="stats-label">Produtos Ativos</div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-receipt" style="font-size: 2rem; color: var(--danger-color);"></i>
                    <div class="stats-number"><?php echo $totalInvoices; ?></div>
                    <div class="stats-label">Notas Emitidas</div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="bi bi-currency-dollar" style="font-size: 2rem; color: #f39c12;"></i>
                    <div class="stats-number" style="font-size: 1.8rem;"><?php echo formatMoney($monthlyRevenue); ?></div>
                    <div class="stats-label">Faturamento do Mês</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Funcionalidades -->
    <div class="container mb-5">
        <h2 class="text-center mb-5" style="color: var(--primary-color); font-weight: bold;">
            Funcionalidades do Sistema
        </h2>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-file-earmark-plus"></i>
                        </div>
                        <h5 class="feature-title">Emissão de Notas</h5>
                        <p class="text-muted">Gere notas fiscais de forma rápida e intuitiva com cálculo automático de valores</p>
                        <a href="views/nova_nota.php" class="btn btn-primary btn-custom">
                            Acessar <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <h5 class="feature-title">Gestão de Clientes</h5>
                        <p class="text-muted">Cadastre clientes com preços personalizados para cada produto</p>
                        <a href="views/clientes.php" class="btn btn-success btn-custom">
                            Gerenciar <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <h5 class="feature-title">Controle de Produtos</h5>
                        <p class="text-muted">Mantenha seu catálogo de sacos de lixo sempre atualizado</p>
                        <a href="views/produtos.php" class="btn btn-warning btn-custom">
                            Ver Produtos <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-tag"></i>
                        </div>
                        <h5 class="feature-title">Preços Personalizados</h5>
                        <p class="text-muted">Configure preços diferentes por cliente e faixa de quantidade</p>
                        <a href="views/precos.php" class="btn btn-info btn-custom text-white">
                            Configurar <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-file-pdf"></i>
                        </div>
                        <h5 class="feature-title">Geração de PDF</h5>
                        <p class="text-muted">Crie PDFs profissionais com logo e layout personalizado</p>
                        <a href="views/notas.php" class="btn btn-danger btn-custom">
                            Ver Notas <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card feature-card">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <h5 class="feature-title">Relatórios</h5>
                        <p class="text-muted">Acompanhe o histórico de vendas e faturamento</p>
                        <a href="views/relatorios.php" class="btn btn-secondary btn-custom">
                            Visualizar <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <p class="mb-0">
                <i class="bi bi-receipt"></i> Sistema de Emissão de Notas Fiscais &copy; 2025
            </p>
            <p class="mb-0 mt-2">
                <small>Desenvolvido para otimizar a gestão de vendas de sacos de lixo</small>
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>