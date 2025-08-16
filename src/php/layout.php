<?php
function renderLayout($title, $content, $role = null, $activeMenu = '') {
    $user_name = $_SESSION['user_name'] ?? 'User';
    $user_role = $_SESSION['user_role'] ?? 'user';
    
    // Define menu items based on role
    $menuItems = [];
    switch ($user_role) {
        case 'admin':
            $menuItems = [
                ['icon' => 'home', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'key' => 'dashboard'],
                ['icon' => 'users', 'label' => 'Interns', 'url' => 'interns.php', 'key' => 'interns'],
                ['icon' => 'user-group', 'label' => 'Supervisors', 'url' => 'supervisors.php', 'key' => 'supervisors'],
                ['icon' => 'building-office', 'label' => 'Departments', 'url' => 'departments.php', 'key' => 'departments'],
                // ['icon' => 'document-text', 'label' => 'Reports', 'url' => 'reports.php', 'key' => 'reports'],
                // ['icon' => 'cog-6-tooth', 'label' => 'Settings', 'url' => 'settings.php', 'key' => 'settings'],
            ];
            break;
        case 'supervisor':
            $menuItems = [
                ['icon' => 'home', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'key' => 'dashboard'],
                ['icon' => 'users', 'label' => 'My Interns', 'url' => 'interns.php', 'key' => 'interns'],
                ['icon' => 'clipboard-document-list', 'label' => 'Tasks', 'url' => 'tasks.php', 'key' => 'tasks'],
                ['icon' => 'calendar-days', 'label' => 'Attendance', 'url' => 'attendance.php', 'key' => 'attendance'],
                ['icon' => 'document-text', 'label' => 'Reports', 'url' => 'reports.php', 'key' => 'reports'],
            ];
            break;
        case 'intern':
            $menuItems = [
                ['icon' => 'home', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'key' => 'dashboard'],
                ['icon' => 'clipboard-document-list', 'label' => 'My Tasks', 'url' => 'tasks.php', 'key' => 'tasks'],
                ['icon' => 'calendar-days', 'label' => 'Attendance', 'url' => 'attendance.php', 'key' => 'attendance'],
                ['icon' => 'document-text', 'label' => 'Reports', 'url' => 'reports.php', 'key' => 'reports'],
                ['icon' => 'user', 'label' => 'Profile', 'url' => 'profile.php', 'key' => 'profile'],
            ];
            break;
    }
    
    $iconMap = [
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"></path>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"></path>',
        'user-group' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"></path>',
        'building-office' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 21h16.5M4.5 3h15l-.75 18h-13.5L4.5 3ZM7.5 6v3m0 3v3m6-9v3m0 3v3m3-9v3m0 3v3"></path>',
        'document-text' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"></path>',
        'clipboard-document-list' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5c.414 0 .75-.336.75-.75 0-.231-.035-.454-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"></path>',
        'calendar-days' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"></path>',
        'cog-6-tooth' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a6.759 6.759 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"></path>',
        'user' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"></path>'
    ];
    
    ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - IMS</title>
    <script src="../../tailwind-cdn.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        
        /* Enhanced sidebar transitions */
        .sidebar-transition { 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Mobile sidebar styles */
        @media (max-width: 1024px) {
            .sidebar-hidden { 
                transform: translateX(-100%); 
            }
            .sidebar-overlay {
                backdrop-filter: blur(4px);
                background: rgba(0, 0, 0, 0.5);
            }
        }
        
        /* Desktop sidebar hover effect */
        @media (min-width: 1025px) {
            .sidebar-collapsed {
                width: 4rem;
            }
            .sidebar-collapsed .sidebar-text {
                opacity: 0;
                visibility: hidden;
            }
            .sidebar-collapsed .logo-text {
                opacity: 0;
                visibility: hidden;
            }
            .sidebar-expanded {
                width: 16rem;
            }
        }
        
        /* Smooth scrolling */
        * {
            scroll-behavior: smooth;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Notification badge animation */
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        /* Mobile bottom navigation */
        @media (max-width: 768px) {
            .mobile-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                border-top: 1px solid #e5e7eb;
                z-index: 50;
                display: flex;
                justify-content: space-around;
                padding: 0.75rem 0;
                box-shadow: 0 -4px 6px -1px rgba(0, 0, 0, 0.1);
            }
            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                padding: 0.5rem;
                min-width: 0;
                flex: 1;
                text-decoration: none;
                color: #6b7280;
                transition: color 0.2s;
            }
            .mobile-nav-item.active {
                color: #3b82f6;
            }
            .mobile-nav-text {
                font-size: 0.75rem;
                margin-top: 0.25rem;
                text-align: center;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }
            .main-content {
                padding-bottom: 5rem;
            }
        }
        
        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #0f172a;
                color: #e2e8f0;
            }
        }
        
        /* Focus styles for accessibility */
        button:focus, a:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }
        
        /* Loading animation */
        .loading-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar - Desktop & Tablet -->
        <div id="sidebar" class="bg-white lg:w-64 w-64 min-h-screen shadow-lg sidebar-transition lg:translate-x-0 sidebar-hidden hidden lg:flex flex-col fixed lg:relative z-50">
            <!-- Logo Section -->
            <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 bg-white">
                <div class="flex items-center space-x-3">
                    <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-2.5 rounded-xl shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <div class="sidebar-text">
                        <span class="text-xl font-bold text-gray-900 logo-text">IMS</span>
                        <p class="text-xs text-gray-500 font-medium">Intern Management</p>
                    </div>
                </div>
                <!-- Close button for mobile -->
                <button id="sidebar-close" class="lg:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-6 space-y-1 overflow-y-auto">
                <?php foreach ($menuItems as $item): ?>
                    <a href="<?php echo $item['url']; ?>" 
                       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 <?php echo $activeMenu === $item['key'] ? 'bg-gradient-to-r from-blue-50 to-blue-100 text-blue-700 shadow-sm border border-blue-200' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900'; ?>"
                       aria-label="<?php echo $item['label']; ?>">
                        <div class="flex items-center justify-center w-5 h-5 mr-3 flex-shrink-0">
                            <svg class="w-5 h-5 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <?php echo $iconMap[$item['icon']] ?? ''; ?>
                            </svg>
                        </div>
                        <span class="sidebar-text truncate"><?php echo $item['label']; ?></span>
                        <?php if ($activeMenu === $item['key']): ?>
                            <div class="ml-auto w-2 h-2 bg-blue-600 rounded-full sidebar-text"></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- User Profile Section -->
            <div class="p-4 border-t border-gray-200 bg-gray-50">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-blue-700 rounded-full flex items-center justify-center shadow-md">
                        <span class="text-white text-sm font-semibold"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
                    </div>
                    <div class="flex-1 min-w-0 sidebar-text">
                        <p class="text-sm font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($user_name); ?></p>
                        <p class="text-xs text-gray-500 capitalize bg-gray-200 px-2 py-0.5 rounded-full inline-block"><?php echo htmlspecialchars($user_role); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <!-- Top Navigation Bar -->
            <header class="bg-white shadow-sm border-b border-gray-200 z-40 sticky top-0">
                <div class="flex items-center justify-between px-4 sm:px-6 py-4">
                    <div class="flex items-center space-x-4">
                        <!-- Mobile menu button -->
                        <button id="sidebar-toggle" class="lg:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                            <span class="sr-only">Open sidebar</span>
                        </button>
                        
                        <!-- Page title -->
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($title); ?></h1>
                            <p class="text-sm text-gray-500 hidden sm:block">Welcome back, <?php echo htmlspecialchars($user_name); ?></p>
                        </div>
                    </div>

                    <!-- Right side controls -->
                    <div class="flex items-center space-x-2 sm:space-x-4">
                       

                        <!-- User menu -->
                        <div class="relative">
                            <button id="user-menu-button" class="flex items-center space-x-2 p-2 text-gray-600 hover:bg-gray-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-blue-700 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
                                </div>
                                <svg class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            
                            <!-- Dropdown menu -->
                            <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-200 z-50 py-2">
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user_name); ?></p>
                                    <p class="text-sm text-gray-500 capitalize"><?php echo htmlspecialchars($user_role); ?></p>
                                </div>
                                <a href="../logout.php" class="flex items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                    </svg>
                                    <span>Sign Out</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 bg-gray-50 main-content">
                <?php echo $content; ?>
            </main>
        </div>
    </div>

    

    <!-- Mobile Sidebar Overlay -->
    <div id="sidebar-overlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden sidebar-overlay"></div>

    <script>
        // Enhanced sidebar toggle functionality
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const sidebarClose = document.getElementById('sidebar-close');
        const mobileMoreMenu = document.getElementById('mobile-more-menu');

        // Toggle sidebar function
        function toggleSidebar() {
            sidebar.classList.toggle('sidebar-hidden');
            sidebar.classList.toggle('hidden');
            sidebarOverlay.classList.toggle('hidden');
            
            // Add smooth animation
            if (!sidebar.classList.contains('sidebar-hidden')) {
                sidebar.style.display = 'flex';
            }
            
            // Prevent body scroll when sidebar is open on mobile
            if (window.innerWidth < 1024) {
                document.body.style.overflow = sidebar.classList.contains('sidebar-hidden') ? 'auto' : 'hidden';
            }
        }

        // Close sidebar function
        function closeSidebar() {
            sidebar.classList.add('sidebar-hidden');
            sidebar.classList.add('hidden');
            sidebarOverlay.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Event listeners
        sidebarToggle?.addEventListener('click', toggleSidebar);
        sidebarClose?.addEventListener('click', closeSidebar);
        sidebarOverlay?.addEventListener('click', closeSidebar);
        mobileMoreMenu?.addEventListener('click', toggleSidebar);

        // User menu toggle functionality
        const userMenuButton = document.getElementById('user-menu-button');
        const userMenu = document.getElementById('user-menu');

        function toggleUserMenu() {
            userMenu.classList.toggle('hidden');
        }

        userMenuButton?.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleUserMenu();
        });

        // Close user menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!userMenuButton?.contains(e.target) && !userMenu?.contains(e.target)) {
                userMenu?.classList.add('hidden');
            }
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                // Desktop view
                sidebar.classList.remove('sidebar-hidden', 'hidden');
                sidebarOverlay.classList.add('hidden');
                document.body.style.overflow = 'auto';
            } else {
                // Mobile view
                if (!sidebar.classList.contains('sidebar-hidden')) {
                    closeSidebar();
                }
            }
        });

        // Enhanced keyboard navigation
        document.addEventListener('keydown', (e) => {
            // ESC key closes sidebar and user menu
            if (e.key === 'Escape') {
                if (!sidebar.classList.contains('sidebar-hidden')) {
                    closeSidebar();
                }
                if (!userMenu?.classList.contains('hidden')) {
                    userMenu.classList.add('hidden');
                }
            }
            
            // Alt + M opens/closes sidebar
            if (e.altKey && e.key === 'm') {
                e.preventDefault();
                toggleSidebar();
            }
        });

        // Touch gesture support for mobile sidebar
        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        });

        document.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipeGesture();
        });

        function handleSwipeGesture() {
            const swipeThreshold = 100;
            const swipeDistance = touchEndX - touchStartX;
            
            // Swipe right to open sidebar (only from left edge)
            if (swipeDistance > swipeThreshold && touchStartX < 50 && window.innerWidth < 1024) {
                if (sidebar.classList.contains('sidebar-hidden')) {
                    toggleSidebar();
                }
            }
            
            // Swipe left to close sidebar
            if (swipeDistance < -swipeThreshold && !sidebar.classList.contains('sidebar-hidden') && window.innerWidth < 1024) {
                closeSidebar();
            }
        }

        // Smooth scroll to top functionality
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Add scroll to top button dynamically
        const scrollToTopBtn = document.createElement('button');
        scrollToTopBtn.innerHTML = `
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
            </svg>
        `;
        scrollToTopBtn.className = 'fixed bottom-20 right-4 bg-blue-600 text-white p-3 rounded-full shadow-lg hover:bg-blue-700 transition-all duration-200 z-40 opacity-0 invisible';
        scrollToTopBtn.setAttribute('aria-label', 'Scroll to top');
        scrollToTopBtn.onclick = scrollToTop;
        document.body.appendChild(scrollToTopBtn);

        // Show/hide scroll to top button
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.remove('opacity-0', 'invisible');
                scrollToTopBtn.classList.add('opacity-100', 'visible');
            } else {
                scrollToTopBtn.classList.add('opacity-0', 'invisible');
                scrollToTopBtn.classList.remove('opacity-100', 'visible');
            }
        });

        // Enhanced focus management
        function trapFocus(element) {
            const focusableElements = element.querySelectorAll(
                'a[href], button, textarea, input[type="text"], input[type="radio"], input[type="checkbox"], select'
            );
            const firstFocusableElement = focusableElements[0];
            const lastFocusableElement = focusableElements[focusableElements.length - 1];

            element.addEventListener('keydown', (e) => {
                if (e.key === 'Tab') {
                    if (e.shiftKey) {
                        if (document.activeElement === firstFocusableElement) {
                            lastFocusableElement.focus();
                            e.preventDefault();
                        }
                    } else {
                        if (document.activeElement === lastFocusableElement) {
                            firstFocusableElement.focus();
                            e.preventDefault();
                        }
                    }
                }
            });
        }

        // Apply focus trapping to sidebar when open
        sidebar?.addEventListener('transitionend', () => {
            if (!sidebar.classList.contains('sidebar-hidden')) {
                trapFocus(sidebar);
            }
        });

        // Loading state management
        function showLoading() {
            const loadingOverlay = document.createElement('div');
            loadingOverlay.id = 'loading-overlay';
            loadingOverlay.className = 'fixed inset-0 bg-white bg-opacity-75 flex items-center justify-center z-50';
            loadingOverlay.innerHTML = `
                <div class="text-center">
                    <div class="loading-spinner w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full mx-auto mb-4"></div>
                    <p class="text-gray-600">Loading...</p>
                </div>
            `;
            document.body.appendChild(loadingOverlay);
        }

        function hideLoading() {
            const loadingOverlay = document.getElementById('loading-overlay');
            if (loadingOverlay) {
                loadingOverlay.remove();
            }
        }

        // Add loading states to navigation links
        document.querySelectorAll('a[href]').forEach(link => {
            link.addEventListener('click', (e) => {
                // Don't show loading for external links or anchors
                if (link.hostname !== window.location.hostname || link.getAttribute('href').startsWith('#')) {
                    return;
                }
                showLoading();
                
                // Hide loading after a timeout in case the page doesn't load
                setTimeout(() => {
                    hideLoading();
                }, 5000);
            });
        });

        // Hide loading when page loads
        window.addEventListener('load', hideLoading);

        // Enhanced accessibility announcements
        function announceToScreenReader(message) {
            const announcement = document.createElement('div');
            announcement.setAttribute('aria-live', 'polite');
            announcement.setAttribute('aria-atomic', 'true');
            announcement.className = 'sr-only';
            announcement.textContent = message;
            document.body.appendChild(announcement);
            
            setTimeout(() => {
                document.body.removeChild(announcement);
            }, 1000);
        }

        // Announce sidebar state changes
        sidebarToggle?.addEventListener('click', () => {
            setTimeout(() => {
                const isOpen = !sidebar.classList.contains('sidebar-hidden');
                announceToScreenReader(isOpen ? 'Sidebar opened' : 'Sidebar closed');
            }, 100);
        });

        // Initialize responsive behavior
        function initializeResponsiveBehavior() {
            // Set initial sidebar state based on screen size
            if (window.innerWidth < 1024) {
                sidebar?.classList.add('sidebar-hidden', 'hidden');
            }
            
            // Initialize any tooltips or interactive elements
            document.querySelectorAll('[data-tooltip]').forEach(element => {
                element.addEventListener('mouseenter', showTooltip);
                element.addEventListener('mouseleave', hideTooltip);
            });
        }

        // Tooltip functionality
        function showTooltip(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'absolute bg-gray-800 text-white text-sm px-2 py-1 rounded z-50 tooltip';
            tooltip.textContent = e.target.dataset.tooltip;
            document.body.appendChild(tooltip);
            
            const rect = e.target.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
        }

        function hideTooltip() {
            document.querySelectorAll('.tooltip').forEach(tooltip => {
                tooltip.remove();
            });
        }

        // Initialize on DOM content loaded
        document.addEventListener('DOMContentLoaded', initializeResponsiveBehavior);

        // Service Worker registration for PWA capabilities (optional)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(registration => {
                        console.log('SW registered: ', registration);
                    })
                    .catch(registrationError => {
                        console.log('SW registration failed: ', registrationError);
                    });
            });
        }

        // Theme toggle functionality (optional)
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }

        // Initialize theme
        function initializeTheme() {
            const savedTheme = localStorage.getItem('theme');
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            const theme = savedTheme || systemTheme;
            
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        }

        // Performance monitoring
        function logPerformanceMetrics() {
            if ('performance' in window) {
                window.addEventListener('load', () => {
                    setTimeout(() => {
                        const perfData = performance.getEntriesByType('navigation')[0];
                        console.log('Page load time:', perfData.loadEventEnd - perfData.loadEventStart, 'ms');
                    }, 0);
                });
            }
        }

        // Initialize all features
        initializeTheme();
        logPerformanceMetrics();
    </script>
</body>
</html>
<?php
    return ob_get_clean();
}
?>