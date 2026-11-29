</div> <!-- End of Content -->

      <footer class="sticky-footer bg-white py-3 mt-auto border-top">
        <div class="container my-auto">
          <div class="copyright text-center my-auto small text-muted">
            <span>Copyright &copy; <?= date('Y'); ?> <b>SIPEKA — Universitas Bakti Tunas Husada</b></span>
          </div>
        </div>
      </footer>

    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="../assets/js/checkout_booking.js"></script>

  <script>
    // Fungsi Buka / Tutup Sidebar saat Ikon Garis 3 (#sidebarToggleTop) diklik
    document.addEventListener('DOMContentLoaded', function() {
      const btnToggle = document.getElementById('sidebarToggleTop');
      const sidebar = document.getElementById('accordionSidebar');

      if (btnToggle && sidebar) {
        btnToggle.addEventListener('click', function(e) {
          e.preventDefault();
          document.body.classList.toggle('sidebar-toggled');
          sidebar.classList.toggle('toggled');
        });
      }
    });
  </script>
</body>
</html>