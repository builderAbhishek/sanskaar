            <!-- Standardized School Footer -->
            <footer class="max-w-7xl mx-auto w-full mt-12 pt-6 pb-6 border-t border-slate-200/80 text-center text-xs text-slate-400 no-print flex flex-col sm:flex-row items-center justify-between gap-3">
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="font-bold text-slate-700">Kathmandu Valley Secondary School</span>
                <span>•</span>
                <span>NEB School Code: 27014</span>
              </div>
              <div class="flex items-center gap-4">
                <span>Sanskaar ERP Nepal Edition v2.4</span>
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
      lucide.createIcons();
    });

    if (!window.Sanskaar) {
      window.Sanskaar = {
        toggleMobileNav: function() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-backdrop');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        },
        closeMobileNav: function() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-backdrop');
            if(sidebar) sidebar.classList.add('-translate-x-full');
            if(backdrop) backdrop.classList.add('hidden');
        },
        togglePanelMenu: function() {
            const menu = document.getElementById('panel-switcher-menu');
            if (menu) menu.classList.toggle('hidden');
        },
        toggleQuickAdd: function() {
            const menu = document.getElementById('quick-add-menu');
            if (menu) menu.classList.toggle('hidden');
        },
        openCommandPalette: function() {
            if (window.SanskaarModal) {
                SanskaarModal.show({
                    title: 'Search ERP Records',
                    content: '<div class="p-4"><input type="text" placeholder="Type a student name, staff code, or invoice..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-[#E8752F]"></div>'
                });
            }
        }
      };
    }
  </script>
</body>
</html>
