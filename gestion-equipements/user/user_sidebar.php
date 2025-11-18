<?php
// Get current page to highlight active menu item
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Get counts for sidebar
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

<!-- Modern OCP Sidebar with Beautiful Icons -->
<div class="modern-sidebar" id="modernSidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="logo-container">
            <div class="logo-icon">
                <svg viewBox="0 0 100 100" class="logo-svg">
                    <defs>
                        <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#16a085"/>
                            <stop offset="50%" style="stop-color:#2980b9"/>
                            <stop offset="100%" style="stop-color:#27ae60"/>
                        </linearGradient>
                    </defs>
                    <circle cx="50" cy="50" r="45" fill="url(#logoGradient)"/>
                    <text x="50" y="60" text-anchor="middle" fill="white" font-size="28" font-weight="bold">OCP</text>
                </svg>
            </div>
            <div class="logo-text">
                <h2>GestionMaint</h2>
                <p>Système OCP</p>
            </div>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <svg viewBox="0 0 24 24" class="toggle-icon">
                <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>
            </svg>
        </button>
    </div>

    <!-- User Profile Section -->
    <div class="user-profile-section">
        <div class="profile-card">
            <div class="profile-avatar">
                <div class="avatar-ring">
                    <div class="avatar-inner">
                        <?= strtoupper(substr($user_name, 0, 1)) ?>
                    </div>
                </div>
                <div class="status-dot"></div>
            </div>
            <div class="profile-details">
                <h3 class="profile-name"><?= htmlspecialchars($user_name) ?></h3>
                <p class="profile-role">
                    <svg viewBox="0 0 24 24" class="role-icon">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    Utilisateur
                </p>
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-navigation">
        <!-- Main Section -->
        <div class="nav-section">
            <div class="section-header">
                <svg viewBox="0 0 24 24" class="section-icon">
                    <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                </svg>
                <span class="section-title">Navigation Principale</span>
            </div>
            
            <div class="nav-items">
                <!-- Dashboard -->
                <a href="/Projetstage2/gestion-equipements/user/index.php" 
                   class="nav-item <?= ($current_page == 'index.php') ? 'active' : '' ?>">
                    <div class="nav-icon dashboard-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Tableau de bord</span>
                    <div class="nav-glow"></div>
                </a>

                <!-- Units -->
                <a href="/Projetstage2/gestion-equipements/user/unite/list.php" 
                   class="nav-item <?= ($current_page == 'list.php' && $current_dir == 'unite') ? 'active' : '' ?>">
                    <div class="nav-icon units-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Unités</span>
                    <div class="nav-badge units-badge"><?= $total_unites ?></div>
                    <div class="nav-glow"></div>
                </a>

                <!-- Equipment -->
                <a href="/Projetstage2/gestion-equipements/user/equipement/list.php" 
                   class="nav-item <?= ($current_dir == 'equipement') ? 'active' : '' ?>">
                    <div class="nav-icon equipment-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Équipements</span>
                    <div class="nav-badge equipment-badge"><?= $total_equipements ?></div>
                    <div class="nav-glow"></div>
                </a>
            </div>
        </div>

        <!-- Consultation Section -->
        <div class="nav-section">
            <div class="section-header">
                <svg viewBox="0 0 24 24" class="section-icon">
                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                </svg>
                <span class="section-title">Consultation</span>
            </div>
            
            <div class="nav-items">
                <!-- Interventions -->
                <a href="/Projetstage2/gestion-equipements/user/intervention/list.php" 
                   class="nav-item <?= ($current_dir == 'intervention') ? 'active' : '' ?>">
                    <div class="nav-icon intervention-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Interventions</span>
                    <div class="nav-badge intervention-badge"><?= $total_interventions ?></div>
                    <div class="nav-glow"></div>
                </a>

                <!-- Spare Parts -->
                <a href="/Projetstage2/gestion-equipements/user/piece/list.php" 
                   class="nav-item <?= ($current_dir == 'piece') ? 'active' : '' ?>">
                    <div class="nav-icon parts-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M20,5H4V19L13.5,9.5V19H20V5M20,3A2,2 0 0,1 22,5V19A2,2 0 0,1 20,21H4A2,2 0 0,1 2,19V5A2,2 0 0,1 4,3H20Z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Pièces de rechange</span>
                    <div class="nav-badge parts-badge"><?= $total_pieces ?></div>
                    <div class="nav-glow"></div>
                </a>

                <!-- Needs -->
                <a href="/Projetstage2/gestion-equipements/user/besoin/list.php" 
                   class="nav-item <?= ($current_dir == 'besoin') ? 'active' : '' ?>">
                    <div class="nav-icon needs-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M19,3H5C3.9,3 3,3.9 3,5V19C3,20.1 3.9,21 5,21H19C20.1,21 21,20.1 21,19V5C21,3.9 20.1,3 19,3M9,17H7V10H9V17M13,17H11V7H13V17M17,17H15V13H17V17Z"/>
                        </svg>
                    </div>
                    <span class="nav-text">Besoins</span>
                    <div class="nav-badge needs-badge"><?= $total_besoins ?></div>
                    <div class="nav-glow"></div>
                </a>
            </div>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="/Projetstage2/logout.php" class="logout-button">
            <div class="logout-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.59L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                </svg>
            </div>
            <span class="logout-text">Déconnexion</span>
        </a>
        
        <div class="footer-info">
            <p>&copy; <?= date('Y') ?> OCP GestionMaint</p>
        </div>
    </div>
</div>

<style>
/* Modern OCP Sidebar Styles */
.modern-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 300px;
    background: linear-gradient(180deg, 
        #0f172a 0%, 
        #1e293b 25%, 
        #334155 50%, 
        #475569 75%, 
        #64748b 100%);
    color: white;
    display: flex;
    flex-direction: column;
    box-shadow: 0 0 50px rgba(15, 23, 42, 0.5);
    z-index: 1000;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    border-right: 1px solid rgba(255, 255, 255, 0.1);
}

.modern-sidebar.collapsed {
    width: 80px;
}

/* Animated Background */
.modern-sidebar::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 20%, rgba(22, 160, 133, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(41, 128, 185, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 40% 60%, rgba(39, 174, 96, 0.1) 0%, transparent 50%);
    animation: backgroundShift 20s ease-in-out infinite;
    z-index: -1;
}

@keyframes backgroundShift {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

/* Sidebar Header */
.sidebar-header {
    padding: 2rem 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(10px);
}

.logo-container {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
}

.logo-icon {
    width: 50px;
    height: 50px;
    position: relative;
}

.logo-svg {
    width: 100%;
    height: 100%;
    filter: drop-shadow(0 4px 15px rgba(22, 160, 133, 0.4));
    transition: all 0.3s ease;
}

.logo-svg:hover {
    transform: scale(1.1) rotate(5deg);
    filter: drop-shadow(0 6px 20px rgba(22, 160, 133, 0.6));
}

.logo-text h2 {
    font-size: 1.5rem;
    font-weight: 800;
    margin: 0;
    background: linear-gradient(135deg, #16a085, #2980b9, #27ae60);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.02em;
}

.logo-text p {
    font-size: 0.85rem;
    margin: 0;
    opacity: 0.8;
    color: #cbd5e1;
    font-weight: 500;
}

.sidebar-toggle {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    cursor: pointer;
    padding: 0.75rem;
    border-radius: 12px;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.toggle-icon {
    width: 20px;
    height: 20px;
    fill: currentColor;
    transition: all 0.3s ease;
}

.sidebar-toggle:hover {
    background: rgba(22, 160, 133, 0.3);
    border-color: #16a085;
    transform: scale(1.1);
}

.sidebar-toggle:hover .toggle-icon {
    transform: rotate(90deg);
}

/* User Profile Section */
.user-profile-section {
    padding: 2rem 1.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.profile-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
}

.profile-card:hover {
    background: rgba(255, 255, 255, 0.08);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
}

.profile-avatar {
    position: relative;
}

.avatar-ring {
    width: 60px;
    height: 60px;
    background: conic-gradient(from 0deg, #16a085, #2980b9, #27ae60, #16a085);
    border-radius: 50%;
    padding: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: rotate 10s linear infinite;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.avatar-inner {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #1e293b, #334155);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1.5rem;
    color: white;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.status-dot {
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 16px;
    height: 16px;
    background: #10b981;
    border-radius: 50%;
    border: 3px solid #1e293b;
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { 
        transform: scale(1);
        box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
    }
    50% { 
        transform: scale(1.1);
        box-shadow: 0 0 20px rgba(16, 185, 129, 0.8);
    }
}

.profile-details {
    flex: 1;
}

.profile-name {
    font-weight: 700;
    font-size: 1.1rem;
    margin: 0 0 0.5rem 0;
    color: white;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.profile-role {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #cbd5e1;
    font-weight: 500;
    margin: 0;
}

.role-icon {
    width: 16px;
    height: 16px;
    fill: #16a085;
}

/* Navigation */
.sidebar-navigation {
    flex: 1;
    padding: 1.5rem 0;
    overflow-y: auto;
}

.nav-section {
    margin-bottom: 2rem;
}

.section-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0 1.5rem 1rem;
    margin-bottom: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.section-icon {
    width: 18px;
    height: 18px;
    fill: #16a085;
}

.section-title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #cbd5e1;
}

.nav-items {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0 1rem;
}

.nav-item {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: white;
    text-decoration: none;
    border-radius: 12px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    border: 1px solid transparent;
}

.nav-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(22, 160, 133, 0.2), rgba(41, 128, 185, 0.2));
    transition: all 0.4s ease;
    z-index: -1;
}

.nav-item:hover::before {
    left: 0;
}

.nav-item:hover {
    background: rgba(255, 255, 255, 0.05);
    transform: translateX(8px) scale(1.02);
    border-color: rgba(22, 160, 133, 0.3);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.nav-item.active {
    background: linear-gradient(135deg, #16a085, #2980b9);
    transform: translateX(6px);
    box-shadow: 0 6px 20px rgba(22, 160, 133, 0.4);
    border-color: #27ae60;
}

.nav-item.active::before {
    left: 0;
}

.nav-icon {
    width: 24px;
    height: 24px;
    margin-right: 1rem;
    position: relative;
    flex-shrink: 0;
}

.nav-icon svg {
    width: 100%;
    height: 100%;
    fill: currentColor;
    transition: all 0.3s ease;
}

.nav-item:hover .nav-icon svg,
.nav-item.active .nav-icon svg {
    transform: scale(1.2);
    filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.5));
}

.nav-text {
    flex: 1;
    font-weight: 600;
    font-size: 0.95rem;
}

.nav-badge {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.25rem 0.6rem;
    border-radius: 20px;
    min-width: 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.nav-badge:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.6);
}

.nav-glow {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    opacity: 0;
    transition: all 0.3s ease;
    pointer-events: none;
}

.nav-item:hover .nav-glow {
    opacity: 1;
    animation: shimmer 1.5s ease-in-out infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 2rem 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(10px);
}

.logout-button {
    display: flex;
    align-items: center;
    gap: 1rem;
    color: white;
    text-decoration: none;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    transition: all 0.3s ease;
    margin-bottom: 1rem;
    border: 1px solid transparent;
    font-weight: 600;
    background: rgba(239, 68, 68, 0.1);
}

.logout-button:hover {
    background: rgba(239, 68, 68, 0.2);
    color: #fca5a5;
    border-color: rgba(239, 68, 68, 0.4);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.logout-icon {
    width: 20px;
    height: 20px;
}

.logout-icon svg {
    width: 100%;
    height: 100%;
    fill: currentColor;
    transition: all 0.3s ease;
}

.logout-button:hover .logout-icon svg {
    transform: scale(1.1);
}

.footer-info {
    text-align: center;
}

.footer-info p {
    font-size: 0.75rem;
    color: #94a3b8;
    margin: 0;
    font-weight: 500;
}

/* Collapsed State */
.modern-sidebar.collapsed .logo-text,
.modern-sidebar.collapsed .profile-details,
.modern-sidebar.collapsed .nav-text,
.modern-sidebar.collapsed .nav-badge,
.modern-sidebar.collapsed .section-title,
.modern-sidebar.collapsed .logout-text,
.modern-sidebar.collapsed .footer-info {
    display: none;
}

.modern-sidebar.collapsed .nav-item {
    justify-content: center;
    padding: 1rem;
}

.modern-sidebar.collapsed .nav-icon {
    margin-right: 0;
}

.modern-sidebar.collapsed .profile-card {
    justify-content: center;
    padding: 1rem;
}

.modern-sidebar.collapsed .logout-button {
    justify-content: center;
    padding: 1rem;
}

.modern-sidebar.collapsed .section-header {
    justify-content: center;
    padding: 0 1rem 1rem;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .modern-sidebar {
        transform: translateX(-100%);
        z-index: 9999;
    }
    
    .modern-sidebar.active {
        transform: translateX(0);
        box-shadow: 0 0 50px rgba(15, 23, 42, 0.8);
    }
}

@media (max-width: 768px) {
    .modern-sidebar {
        width: 100%;
        max-width: 350px;
    }
}

/* Scrollbar Styling */
.sidebar-navigation::-webkit-scrollbar {
    width: 6px;
}

.sidebar-navigation::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 3px;
}

.sidebar-navigation::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #16a085, #2980b9);
    border-radius: 3px;
}

.sidebar-navigation::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #27ae60, #3498db);
}

/* Icon Color Variations */
.dashboard-icon svg { fill: #fbbf24; }
.units-icon svg { fill: #8b5cf6; }
.equipment-icon svg { fill: #f472b6; }
.intervention-icon svg { fill: #10b981; }
.parts-icon svg { fill: #06b6d4; }
.needs-icon svg { fill: #f59e0b; }

.nav-item.active .nav-icon svg {
    fill: white !important;
}

/* Badge Color Variations */
.units-badge { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
.equipment-badge { background: linear-gradient(135deg, #f472b6, #ec4899); }
.intervention-badge { background: linear-gradient(135deg, #10b981, #059669); }
.parts-badge { background: linear-gradient(135deg, #06b6d4, #0891b2); }
.needs-badge { background: linear-gradient(135deg, #f59e0b, #d97706); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('modernSidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    // Load state from localStorage
    if(localStorage.getItem('modern-sidebar-collapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
    
    // Toggle functionality
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            const collapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('modern-sidebar-collapsed', collapsed);
            
            // Add rotation animation to toggle button
            const icon = toggleBtn.querySelector('.toggle-icon');
            icon.style.transform = collapsed ? 'rotate(180deg)' : 'rotate(0deg)';
        });
    }
    
    // Mobile responsive toggle
    function handleResize() {
        if(window.innerWidth <= 1024) {
            sidebar.classList.remove('collapsed');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', handleMobileToggle);
            }
        } else {
            sidebar.classList.remove('active');
            if (toggleBtn) {
                toggleBtn.removeEventListener('click', handleMobileToggle);
            }
        }
    }
    
    function handleMobileToggle(e) {
        e.stopPropagation();
        sidebar.classList.toggle('active');
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if(window.innerWidth <= 1024 && 
           !sidebar.contains(e.target) && 
           !toggleBtn?.contains(e.target) && 
           sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', handleResize);
    handleResize(); // Initial call
    
    // Add smooth hover effects to nav links
    const navLinks = document.querySelectorAll('.nav-item');
    navLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            if (!this.classList.contains('active')) {
                this.style.transform = 'translateX(8px) scale(1.02)';
            }
        });
        
        link.addEventListener('mouseleave', function() {
            if (!this.classList.contains('active')) {
                this.style.transform = '';
            }
        });
    });
    
    // Add floating animation to badges
    const badges = document.querySelectorAll('.nav-badge');
    badges.forEach((badge, index) => {
        setInterval(() => {
            badge.style.transform = 'scale(1.1) translateY(-2px)';
            setTimeout(() => {
                badge.style.transform = 'scale(1) translateY(0)';
            }, 300);
        }, 3000 + (index * 500));
    });
    
    // Add parallax effect to background
    let ticking = false;
    function updateBackground() {
        const scrolled = window.pageYOffset;
        const rate = scrolled * -0.5;
        const bgElement = sidebar.querySelector('::before');
        if (bgElement) {
            bgElement.style.transform = `translateY(${rate}px)`;
        }
        ticking = false;
    }
    
    function requestTick() {
        if (!ticking) {
            requestAnimationFrame(updateBackground);
            ticking = true;
        }
    }
    
    window.addEventListener('scroll', requestTick);
});
</script>
