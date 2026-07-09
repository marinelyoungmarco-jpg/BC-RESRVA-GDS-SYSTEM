<?php
/**
 * Student layout footer – closes main and page.
 * Matches admin footer structure.
 */
?>
        </main>
    </div>
    <script>
    (function() {
        function lsGet(k) {
            try { return localStorage.getItem(k); } catch (e) { return null; }
        }
        function lsSet(k, v) {
            try { localStorage.setItem(k, v); } catch (e) {}
        }
        function setSidebarCollapsed(sidebar, collapsed) {
            if (!sidebar) return;
            if (collapsed) {
                sidebar.classList.add('student-sidebar-hidden');
            } else {
                sidebar.classList.remove('student-sidebar-hidden');
            }
        }
        function setIconsForCollapsed(collapsed) {
            var iconOpen = document.getElementById('student-sidebar-icon-open');
            var iconClose = document.getElementById('student-sidebar-icon-close');
            if (iconOpen) {
                if (collapsed) iconOpen.classList.add('hidden');
                else iconOpen.classList.remove('hidden');
            }
            if (iconClose) {
                if (collapsed) iconClose.classList.remove('hidden');
                else iconClose.classList.add('hidden');
            }
        }
        var btn = document.getElementById('student-user-menu-btn');
        var menu = document.getElementById('student-user-menu');
        if (btn && menu) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                menu.classList.toggle('hidden');
            });
            document.addEventListener('click', function() {
                menu.classList.add('hidden');
            });
        }
        var STORAGE_KEY = 'studentSidebarHidden';
        var sidebar = document.getElementById('student-sidebar');
        var toggleBtn = document.getElementById('student-sidebar-toggle');
        function applyStoredSidebarState() {
            var collapsed = lsGet(STORAGE_KEY) === 'true';
            setSidebarCollapsed(sidebar, collapsed);
            setIconsForCollapsed(collapsed);
        }
        if (sidebar && toggleBtn) {
            applyStoredSidebarState();
            toggleBtn.addEventListener('click', function() {
                var nextCollapsed = !sidebar.classList.contains('student-sidebar-hidden');
                setSidebarCollapsed(sidebar, nextCollapsed);
                lsSet(STORAGE_KEY, nextCollapsed ? 'true' : 'false');
                setIconsForCollapsed(nextCollapsed);
            });
        }
        var main = document.querySelector('.student-main');
        if (main && sidebar) {
            var links = sidebar.querySelectorAll('a.student-sidebar-link');
            var j = 0;
            for (; j < links.length; j++) {
                links[j].addEventListener('click', function(ev) {
                    var href = this.getAttribute('href');
                    if (!href || href === '#' || this.getAttribute('target') === '_blank') return;
                    if (href.indexOf('http') === 0 || href.indexOf('//') === 0) return;
                    if (href.indexOf('../') === 0) return;
                    if (this.classList.contains('student-sidebar-book-link')) {
                        setSidebarCollapsed(sidebar, true);
                        lsSet(STORAGE_KEY, 'true');
                        setIconsForCollapsed(true);
                    }
                    ev.preventDefault();
                    main.classList.add('page-transition-out');
                    setTimeout(function() {
                        window.location.href = href;
                    }, 280);
                });
            }
        }
        window.addEventListener('pageshow', function() {
            var m = document.querySelector('.student-main');
            if (!m) return;
            m.classList.remove('page-transition-out');
            m.style.opacity = '';
            m.style.transform = '';
        });
    })();
    </script>
</body>
</html>
