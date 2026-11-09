<!-- SAKA Sidebar Component -->
<aside id="saka-sidebar" class="sidebar-container" x-data="{ expanded: true, currentTheme: 'light' }">
    
    <!-- A. Rail Ringkas (Icon-Only Rail - Lebar 72px) -->
    <div class="sidebar-rail">
        <!-- Logo / Brand Icon -->
        <div class="sidebar-brand-icon" title="SAKA">
            !!
        </div>

        <!-- Menu Navigation Icons -->
        <nav class="sidebar-nav-icons">
            <a href="/dashboard" class="rail-icon-btn" title="Dashboard">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
            </a>
            <a href="/kanban" class="rail-icon-btn active" title="Kanban">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="5" height="18" rx="1.5"></rect><rect x="10" y="3" width="5" height="12" rx="1.5"></rect><rect x="17" y="3" width="4" height="8" rx="1.5"></rect></svg>
            </a>
            <a href="/master-data" class="rail-icon-btn" title="Data Master">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 4v16"></path></svg>
            </a>
        </nav>

        <div class="rail-divider"></div>

        <!-- Quick Action: Upload Lowongan (Fitur Utama SAKA) -->
        <button class="rail-action-btn" title="Upload Lowongan">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"></path></svg>
        </button>

        <!-- Bottom Options / Profile / Logout -->
        <div class="sidebar-rail-bottom">
            <a href="/profile" class="rail-icon-btn" title="Profil">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 4-6 8-6s8 2 8 6"></path></svg>
            </a>
            <a href="/logout" class="rail-icon-btn" title="Logout">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"></path></svg>
            </a>
        </div>
    </div>

    <!-- B. Panel Lengkap (Expanded Panel - Lebar 244px) -->
    <div class="sidebar-panel">
        <!-- User Info Header -->
        <div class="panel-header">
            <div>
                <b class="panel-title">SAKA</b>
                <div class="panel-subtitle">nadia@email.com</div>
            </div>
            <button @click="expanded = !expanded" class="toggle-sidebar-btn" title="Ubah Ukuran Sidebar">⇕</button>
        </div>

        <!-- Tombol Aksi Utama (Auto-Input / Upload Lowongan) -->
        <button class="saka-upload-btn">
            + Upload lowongan
        </button>

        <!-- Navigasi Menu Utama -->
        <div class="panel-nav-links">
            <a href="/dashboard" class="menu-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                <span>Dashboard</span>
            </a>
            <a href="/kanban" class="menu-item active">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="5" height="18" rx="1.5"></rect><rect x="10" y="3" width="5" height="12" rx="1.5"></rect><rect x="17" y="3" width="4" height="8" rx="1.5"></rect></svg>
                <span>Kanban</span>
            </a>
            <a href="/master-data" class="menu-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 4v16"></path></svg>
                <span>Data Master</span>
            </a>
        </div>

        <!-- Seksi Status Lamaran (Badge Counters) -->
        <div class="panel-section-title">Lamaran</div>
        <div class="status-counter-list">
            <a href="/kanban?status=belum-dilamar" class="status-counter-item">
                <span>Belum Dilamar</span>
                <span class="badge-count">10</span>
            </a>
            <a href="/kanban?status=dilamar" class="status-counter-item">
                <span>Dilamar</span>
                <span class="badge-count">31</span>
            </a>
            <a href="/kanban?status=screening" class="status-counter-item">
                <span>Screening</span>
                <span class="badge-count">13</span>
            </a>
            <a href="/kanban?status=interview" class="status-counter-item">
                <span>Interview</span>
                <span class="badge-count">9</span>
            </a>
        </div>

        <!-- Seksi Akun & Pengaturan -->
        <div class="panel-section-title">Akun</div>
        <div class="panel-nav-links">
            <a href="/options" class="menu-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"></path></svg>
                <span>Opsi</span>
            </a>
            <a href="/profile" class="menu-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 4-6 8-6s8 2 8 6"></path></svg>
                <span>Profil</span>
            </a>
        </div>

        <!-- Tombol Keluar (Logout di bagian bawah) -->
        <div class="panel-footer">
            <a href="/logout" class="menu-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"></path></svg>
                <span>Logout</span>
            </a>
        </div>
    </div>
</aside>