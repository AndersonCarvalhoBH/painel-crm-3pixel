/**
 * Admin Sidebar Fix for SPA Navigation
 * Handles hash changes to support links from partials/admin_sidebar.php
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // Handle hash on load and change
    const handleHash = () => {
         // Get hash without #
         const hash = window.location.hash.substring(1);
         if(hash) {
             // Check if showSection or loadSection exists (admin.php functions)
             if (typeof showSection === 'function') {
                  showSection(hash);
             } else if (typeof loadSection === 'function') {
                  loadSection(hash);
             }
         }
    };

    // Initial check
    handleHash();

    // Listen for changes
    window.addEventListener('hashchange', handleHash);
    
    // Intercept clicks on sidebar links to prevent default reload if it's just a hash change
    // effectively making it SPA-like
    const sidebar = document.getElementById('sidebar');
    if(sidebar) {
        sidebar.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if(link && link.getAttribute('href') && link.getAttribute('href').includes('#')) {
                const parts = link.getAttribute('href').split('#');
                if(parts.length === 2) {
                    const section = parts[1];
                    // If we are on the same page base (e.g. admin.php)
                    // partials/admin_sidebar.php uses "admin.php#section"
                    const currentPath = window.location.pathname.split('/').pop();
                    if(parts[0] === '' || parts[0] === 'admin.php' || currentPath === parts[0]) {
                        // It is a local navigation
                        // We let the default hash change happen, which triggers handleHash
                        // But we might want to ensure mobile menu closes
                        if (window.innerWidth <= 1024) {
                           if(typeof toggleSidebar === 'function') toggleSidebar();
                        }
                    }
                }
            }
        });
    }
});
