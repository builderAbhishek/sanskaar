            <!-- Standardized School Footer -->
            <footer class="max-w-7xl mx-auto w-full mt-12 pt-6 pb-6 border-t border-slate-200/80 text-center text-xs text-slate-400 no-print flex flex-col sm:flex-row items-center justify-between gap-3">
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="font-bold text-slate-700" data-i18n="brand_name"><?php echo t('brand_name'); ?></span>
                <span>•</span>
                <span data-i18n="powered_by"><?php echo t('powered_by'); ?></span>
              </div>
              <div class="flex items-center gap-4">
                <a href="school-profile.php" class="hover:text-slate-600 transition-colors">School Operations</a>
              </div>
            </footer>
          </main>
        </div> <!-- End main-wrapper -->
      </div> <!-- End flex h-screen -->
    </div> <!-- End app-shell -->

  <!-- Central Scripts -->
  <script src="../assets/js/toast.js?v=<?php echo @filemtime(__DIR__ . '/../../assets/js/toast.js') ?: 1; ?>"></script>
  <script src="../assets/js/modal.js?v=<?php echo @filemtime(__DIR__ . '/../../assets/js/modal.js') ?: 1; ?>"></script>
  <script src="../assets/js/charts.js?v=<?php echo @filemtime(__DIR__ . '/../../assets/js/charts.js') ?: 1; ?>"></script>
  
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) {
        lucide.createIcons();
      }
    });

    if (!window.Sanskaar) {
      window.Sanskaar = {};
    }
    window.Sanskaar.toggleMobileNav = function() {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('mobile-backdrop');
        if (!sidebar || !backdrop) return;
        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    };
    window.Sanskaar.closeMobileNav = function() {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('mobile-backdrop');
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
    };
    window.Sanskaar.togglePanelMenu = function() {
        const menu = document.getElementById('panel-switcher-menu');
        if (menu) menu.classList.toggle('hidden');
    };
    window.Sanskaar.toggleNotifications = function() {
        const menu = document.getElementById('notifications-menu');
        if (menu) menu.classList.toggle('hidden');
    };
    window.Sanskaar.toggleUserMenu = function() {
        const menu = document.getElementById('user-profile-menu');
        if (menu) menu.classList.toggle('hidden');
    };
    window.Sanskaar.toggleQuickAdd = function() {
        const menu = document.getElementById('quick-add-menu');
        if (menu) menu.classList.toggle('hidden');
    };
    window.Sanskaar.openCommandPalette = function() {
        if (window.Toast) {
            Toast.info('Global Search', 'Quick search active across records (Ctrl + K)');
        }
    };

    document.addEventListener('click', (e) => {
      const pCont = document.getElementById('panel-switcher-dropdown-container') || document.getElementById('panel-switcher-container');
      const nCont = document.getElementById('notifications-container');
      const uCont = document.getElementById('user-profile-container');
      const qCont = document.getElementById('quick-add-container');
      if (pCont && !pCont.contains(e.target)) {
        const m = document.getElementById('panel-switcher-menu');
        if (m) m.classList.add('hidden');
      }
      if (nCont && !nCont.contains(e.target)) {
        const m = document.getElementById('notifications-menu');
        if (m) m.classList.add('hidden');
      }
      if (uCont && !uCont.contains(e.target)) {
        const m = document.getElementById('user-profile-menu');
        if (m) m.classList.add('hidden');
      }
      if (qCont && !qCont.contains(e.target)) {
        const m = document.getElementById('quick-add-menu');
        if (m) m.classList.add('hidden');
      }
    });
  </script>
</body>
</html>