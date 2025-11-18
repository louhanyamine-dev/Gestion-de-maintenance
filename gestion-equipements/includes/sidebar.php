<?php
// Sidebar.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

try {
  $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
  $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
  $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
  $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
  $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
  $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
} catch (PDOException $e) {
  $total_unites = $total_familles = $total_equipements = 0;
  $total_pieces = $total_interventions = $total_besoins = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
/* OCP Premium Green Sidebar Theme - Matching Index Page */
:root {
    --primary-green: #00C851;
    --dark-green: #00A644;
    --light-green: #4CAF50;
    --accent-green: #2E7D32;
    --emerald: #00BFA5;
    --mint: #00E676;
    --forest: #1B5E20;
    --sage: #81C784;
    
    --gradient-primary: linear-gradient(135deg, #00C851 0%, #00A644 50%, #2E7D32 100%);
    --gradient-secondary: linear-gradient(135deg, #00BFA5 0%, #00E676 100%);
    --gradient-accent: linear-gradient(135deg, #4CAF50 0%, #81C784 100%);
    --gradient-dark: linear-gradient(135deg, #1B5E20 0%, #2E7D32 100%);
    
    --sidebar-bg: #1a1a1a;
    --sidebar-header-bg: #111111;
    --sidebar-nav-bg: #1f1f1f;
    --sidebar-text: #e5e7eb;
    --sidebar-text-secondary: #9ca3af;
    --sidebar-border: #374151;
    --sidebar-shadow: 0 10px 40px rgba(0, 200, 81, 0.15);
}

/* Premium Sidebar Container */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 280px;
    background: var(--sidebar-bg);
    color: var(--sidebar-text);
    display: flex;
    flex-direction: column;
    box-shadow: var(--sidebar-shadow);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    z-index: 9999;
    overflow-y: auto;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border-right: 3px solid transparent;
    border-image: var(--gradient-primary) 1;
}

.sidebar.collapsed {
    width: 80px;
}

/* Premium Header Section */
.sidebar-header {
    padding: 2rem 1.5rem;
    text-align: center;
    border-bottom: 2px solid var(--sidebar-border);
    background: var(--sidebar-header-bg);
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    overflow: hidden;
}

.sidebar-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--gradient-primary);
}

.sidebar-header img {
    max-width: 140px;
    margin-bottom: 1rem;
    filter: drop-shadow(0 0 8px var(--primary-green));
    transition: all 0.4s ease;
    border-radius: 12px;
}

.sidebar.collapsed .sidebar-header img {
    max-width: 50px;
    margin-bottom: 0.5rem;
}

.sidebar-header img:hover {
    transform: scale(1.08) rotate(2deg);
    filter: drop-shadow(0 0 15px var(--primary-green));
}

.sidebar-header h2 {
    margin: 0;
    font-size: 1.8rem;
    font-weight: 800;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 0 10px rgba(0, 200, 81, 0.3);
    transition: all 0.4s ease;
    letter-spacing: -0.02em;
}

.sidebar.collapsed .sidebar-header h2 {
    opacity: 0;
    height: 0;
    overflow: hidden;
    margin: 0;
}

.sidebar-header p {
    margin: 0.5rem 0 0;
    font-size: 0.9rem;
    color: var(--sidebar-text-secondary);
    font-weight: 500;
    transition: all 0.4s ease;
    opacity: 0.9;
}

.sidebar.collapsed .sidebar-header p {
    opacity: 0;
    height: 0;
    overflow: hidden;
    margin: 0;
}

/* Premium User Info Section */
.user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.5rem;
    background: var(--gradient-dark);
    border-radius: 16px;
    margin: 1rem 1.5rem;
    user-select: none;
    transition: all 0.4s ease;
    box-shadow: 0 4px 15px rgba(0, 200, 81, 0.2);
    border: 1px solid rgba(0, 200, 81, 0.1);
}

.sidebar.collapsed .user-info {
    margin: 1rem 0.5rem;
    padding: 1rem 0.5rem;
    justify-content: center;
}

.user-avatar {
    width: 45px;
    height: 45px;
    background: var(--gradient-primary);
    border-radius: 50%;
    color: white;
    font-weight: 800;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 1.3rem;
    text-transform: uppercase;
    box-shadow: 0 0 15px rgba(0, 200, 81, 0.6);
    transition: all 0.3s ease;
    border: 3px solid rgba(255, 255, 255, 0.1);
}

.user-avatar:hover {
    transform: scale(1.1);
    box-shadow: 0 0 25px rgba(0, 200, 81, 0.8);
}

.user-name {
    flex-grow: 1;
    font-weight: 700;
    font-size: 1.1rem;
    color: white;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: all 0.4s ease;
}

.sidebar.collapsed .user-name {
    opacity: 0;
    width: 0;
    overflow: hidden;
    margin: 0;
}

/* Premium Navigation */
.sidebar-nav {
    flex-grow: 1;
    padding: 1.5rem 0;
    background: var(--sidebar-nav-bg);
    transition: all 0.4s ease;
}

.nav-section {
    margin-bottom: 2.5rem;
}

.nav-section-title {
    padding: 0 2rem 0.8rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--primary-green);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    transition: all 0.4s ease;
    position: relative;
}

.nav-section-title::after {
    content: '';
    position: absolute;
    bottom: 0.3rem;
    left: 2rem;
    width: 30px;
    height: 2px;
    background: var(--gradient-primary);
    border-radius: 1px;
}

.sidebar.collapsed .nav-section-title {
    opacity: 0;
    height: 0;
    overflow: hidden;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin: 0.3rem 1.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 1rem 1.2rem;
    color: var(--sidebar-text);
    border-radius: 16px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    border: 1px solid transparent;
}

.nav-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: var(--gradient-primary);
    transition: all 0.4s ease;
    z-index: -1;
}

.nav-link:hover {
    color: white;
    transform: translateX(8px) scale(1.02);
    box-shadow: 0 8px 25px rgba(0, 200, 81, 0.4);
    border-color: var(--primary-green);
}

.nav-link:hover::before {
    left: 0;
}

.nav-link.active {
    background: var(--gradient-primary);
    color: white;
    transform: translateX(6px);
    box-shadow: 0 10px 30px rgba(0, 200, 81, 0.6);
    border-color: var(--light-green);
}

.nav-link.active::before {
    left: 0;
}

.nav-icon {
    width: 28px;
    font-size: 1.3rem;
    margin-right: 1.2rem;
    text-align: center;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.sidebar.collapsed .nav-icon {
    margin-right: 0;
    font-size: 1.6rem;
}

.nav-link:hover .nav-icon,
.nav-link.active .nav-icon {
    transform: scale(1.2);
    text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
}

.nav-badge {
    margin-left: auto;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 0.8rem;
    font-weight: 700;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    min-width: 28px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(239, 68, 68, 0.4);
    transition: all 0.4s ease;
    border: 2px solid rgba(255, 255, 255, 0.1);
}

.nav-badge:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.6);
}

.sidebar.collapsed .nav-badge {
    opacity: 0;
    width: 0;
    padding: 0;
    margin-left: 0;
    overflow: hidden;
}

/* Premium Footer */
.sidebar-footer {
    padding: 1.5rem;
    border-top: 2px solid var(--sidebar-border);
    background: var(--sidebar-header-bg);
    text-align: center;
    font-size: 0.9rem;
    color: var(--sidebar-text-secondary);
    font-weight: 500;
    transition: all 0.4s ease;
    position: relative;
}

.sidebar-footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--gradient-secondary);
}

.sidebar.collapsed .sidebar-footer {
    opacity: 0;
    height: 0;
    overflow: hidden;
    padding: 0;
}

/* Premium Scrollbar */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: var(--sidebar-bg);
}

.sidebar::-webkit-scrollbar-thumb {
    background: var(--gradient-primary);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: var(--gradient-secondary);
}

/* Premium Toggle Button */
#sidebarToggle {
    position: fixed;
    top: 20px;
    left: 292px;
    background: var(--gradient-primary);
    border: none;
    color: white;
    font-size: 1.3rem;
    padding: 12px 15px;
    border-radius: 12px;
    cursor: pointer;
    box-shadow: 0 4px 20px rgba(0, 200, 81, 0.4);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    z-index: 10000;
    border: 2px solid rgba(255, 255, 255, 0.1);
}

#sidebarToggle:hover {
    transform: scale(1.1) rotate(90deg);
    box-shadow: 0 6px 30px rgba(0, 200, 81, 0.6);
}

.sidebar.collapsed + #sidebarToggle {
    left: 92px;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .sidebar {
        width: 260px;
    }
    
    #sidebarToggle {
        left: 272px;
    }
    
    .sidebar.collapsed + #sidebarToggle {
        left: 92px;
    }
}

@media (max-width: 768px) {
    .sidebar {
        left: -280px;
        transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        width: 280px;
    }
    
    .sidebar.active {
        left: 0;
        box-shadow: 0 0 50px rgba(0, 0, 0, 0.5);
    }
    
    #sidebarToggle {
        left: 20px !important;
        top: 20px;
        background: var(--gradient-primary);
        z-index: 10001;
    }
    
    .sidebar.collapsed {
        width: 280px;
    }
}

@media (max-width: 480px) {
    .sidebar {
        width: 100vw;
        left: -100vw;
    }
    
    .sidebar.active {
        left: 0;
    }
}

/* Premium Animations */
@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.nav-item {
    animation: slideInRight 0.6s ease-out forwards;
}

.nav-item:nth-child(1) { animation-delay: 0.1s; }
.nav-item:nth-child(2) { animation-delay: 0.2s; }
.nav-item:nth-child(3) { animation-delay: 0.3s; }
.nav-item:nth-child(4) { animation-delay: 0.4s; }
.nav-item:nth-child(5) { animation-delay: 0.5s; }
.nav-item:nth-child(6) { animation-delay: 0.6s; }

/* Hover Effects for Icons */
.nav-link:hover .fa-home { color: #fbbf24; }
.nav-link:hover .fa-building { color: #8b5cf6; }
.nav-link:hover .fa-cogs { color: #f472b6; }
.nav-link:hover .fa-puzzle-piece { color: #06b6d4; }
.nav-link:hover .fa-tools { color: #10b981; }
.nav-link:hover .fa-clipboard-list { color: #f59e0b; }
.nav-link:hover .fa-sign-out-alt { color: #ef4444; }

/* Active state icon colors */
.nav-link.active .fa-home,
.nav-link.active .fa-building,
.nav-link.active .fa-cogs,
.nav-link.active .fa-puzzle-piece,
.nav-link.active .fa-tools,
.nav-link.active .fa-clipboard-list,
.nav-link.active .fa-sign-out-alt {
    color: white;
    text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
}
</style>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="/Projetstage2/gestion-equipements/image/image.png" alt="Logo OCP" class="sidebar-logo">
        
      
    </div>
    
    <div class="user-info">
        <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
        <div class="user-name" title="<?= htmlspecialchars($user_name) ?>"><?= htmlspecialchars($user_name) ?></div>
    </div>
    
    <nav class="sidebar-nav" role="navigation" aria-label="Navigation Principale">
        <div class="nav-section">
            <div class="nav-section-title">Navigation Principale</div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/index.php" class="nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-home"></i></span>
                    <span>Tableau de bord</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/unites/list.php" class="nav-link <?= ($current_dir == 'unites') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-building"></i></span>
                    <span>Unités</span>
                    <span class="nav-badge"><?= $total_unites ?></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/equipements/list.php" class="nav-link <?= ($current_dir == 'equipements') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-cogs"></i></span>
                    <span>Équipements</span>
                    <span class="nav-badge"><?= $total_equipements ?></span>
                </a>
            </div>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Maintenance</div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/pieces/list.php" class="nav-link <?= ($current_dir == 'pieces') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-puzzle-piece"></i></span>
                    <span>Pièces de rechange</span>
                    <span class="nav-badge"><?= $total_pieces ?></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/interventions/list.php" class="nav-link <?= ($current_dir == 'interventions') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-tools"></i></span>
                    <span>Interventions</span>
                    <span class="nav-badge"><?= $total_interventions ?></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="/Projetstage2/gestion-equipements/besoins/list.php" class="nav-link <?= ($current_dir == 'besoins') ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-clipboard-list"></i></span>
                    <span>Besoins</span>
                    <span class="nav-badge"><?= $total_besoins ?></span>
                </a>
            </div>

            <div class="nav-item">
    <a href="/Projetstage2/gestion-equipements/utilisateur/list.php" class="nav-link <?= ($current_dir == 'utilisateur') ? 'active' : '' ?>">
        <span class="nav-icon"><i class="fas fa-users"></i></span>
        <span>Utilisateurs</span>
        <?php if (isset($total_utilisateurs)) : ?>
            <span class="nav-badge"><?= $total_utilisateurs ?></span>
        <?php endif; ?>
    </a>
</div>

        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Utilisateur</div>
            <div class="nav-item">
                <a href="/Projetstage2/logout.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                    <span>Déconnexion</span>
                </a>
            </div>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        &copy; <?= date('Y') ?> GestionMaint OCP
    </div>
</div>

<button id="sidebarToggle" aria-label="Toggle Sidebar" title="Basculer le menu">
    <i class="fas fa-bars"></i>
</button>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    // Load state from localStorage
    if(localStorage.getItem('sidebar-collapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
    
    // Toggle functionality
    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const collapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('sidebar-collapsed', collapsed);
        
        // Add rotation animation to toggle button
        toggleBtn.style.transform = collapsed ? 'scale(1.1) rotate(90deg)' : 'scale(1.1) rotate(0deg)';
        setTimeout(() => {
            toggleBtn.style.transform = '';
        }, 300);
    });
    
    // Mobile responsive toggle
    function handleResize() {
        if(window.innerWidth <= 768) {
            sidebar.classList.remove('collapsed');
            toggleBtn.addEventListener('click', handleMobileToggle);
        } else {
            sidebar.classList.remove('active');
            toggleBtn.removeEventListener('click', handleMobileToggle);
        }
    }
    
    function handleMobileToggle(e) {
        e.stopPropagation();
        sidebar.classList.toggle('active');
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if(window.innerWidth <= 768 && 
           !sidebar.contains(e.target) && 
           !toggleBtn.contains(e.target) && 
           sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', handleResize);
    handleResize(); // Initial call
    
    // Add smooth hover effects to nav links
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(8px) scale(1.02)';
        });
        
        link.addEventListener('mouseleave', function() {
            if(!this.classList.contains('active')) {
                this.style.transform = '';
            }
        });
    });
    
    // Add pulse animation to badges
    const badges = document.querySelectorAll('.nav-badge');
    badges.forEach(badge => {
        setInterval(() => {
            badge.style.transform = 'scale(1.1)';
            setTimeout(() => {
                badge.style.transform = 'scale(1)';
            }, 200);
        }, 3000);
    });
});
</script>
