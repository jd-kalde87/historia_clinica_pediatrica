<footer class="main-footer">
    <div class="float-right d-none d-sm-inline">
      Versión 1.0
    </div>
    <strong>Copyright &copy; 2024-<?php echo date('Y'); ?> JORGE DANIEL CALDERON Q.</strong> Todos los derechos reservados.
  </footer>
</div>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/toastr/toastr.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/fullcalendar/main.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/adminlte/plugins/fullcalendar/locales/es.js"></script> 
<script src="<?php echo BASE_URL; ?>assets/adminlte/dist/js/adminlte.min.js"></script>
<script>
(function() {
    function updateSidebarToggleButton() {
        var btn = document.querySelector('.main-sidebar [data-widget="pushmenu"]');
        if (!btn) return;
        var textEl = btn.querySelector('.sidebar-toggle-text');
        var iconExp = btn.querySelector('.sidebar-toggle-icon-expanded');
        var iconColl = btn.querySelector('.sidebar-toggle-icon-collapsed');
        if (!textEl || !iconExp || !iconColl) return;
        if (document.body.classList.contains('sidebar-collapse')) {
            textEl.textContent = 'Expandir menú';
            iconExp.classList.add('d-none');
            iconColl.classList.remove('d-none');
        } else {
            textEl.textContent = 'Contraer menú';
            iconExp.classList.remove('d-none');
            iconColl.classList.add('d-none');
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        updateSidebarToggleButton();
        document.body.addEventListener('collapsed.lte.pushmenu', updateSidebarToggleButton);
        document.body.addEventListener('shown.lte.pushmenu', updateSidebarToggleButton);
    });
})();
</script>

</body>
</html>