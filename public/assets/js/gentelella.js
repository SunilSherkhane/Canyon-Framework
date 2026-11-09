// Gentelella Admin JS — sidebar toggle, NProgress, utilities
(function() {
    'use strict';

    // Sidebar toggle
    var sidebar = document.getElementById('sidebar');
    var toggleBtn = document.getElementById('sidebarToggle');
    var shell = document.getElementById('adminShell');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            try { localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed')); } catch(e) {}
        });
        // Restore state
        try {
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                sidebar.classList.add('collapsed');
            }
        } catch(e) {}
    }

    // Mobile sidebar
    if (window.innerWidth <= 768) {
        sidebar && sidebar.classList.add('collapsed');
    }

    // NProgress (if loaded)
    if (typeof NProgress !== 'undefined') {
        NProgress.configure({ showSpinner: false });
        document.addEventListener('DOMContentLoaded', function() { NProgress.done(); });
    }

    // Auto-dismiss alerts after 5s
    document.querySelectorAll('.alert').forEach(function(el) {
        setTimeout(function() {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 500);
        }, 5000);
    });

    // Confirm delete dialogs
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });
})();
