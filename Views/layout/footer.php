  </div>
</main>
  </div><!-- /#page-content-wrapper -->
</div><!-- /#wrapper -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
  var root = document.documentElement;
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebarOverlay');
  var desktop = window.matchMedia('(min-width: 992px)');

  function openMobile()  { sidebar.classList.add('show');    overlay.classList.add('show'); }
  function closeMobile() { sidebar.classList.remove('show'); overlay.classList.remove('show'); }

  var openBtn = document.getElementById('sidebarToggle');
  var closeBtn = document.getElementById('sidebarClose');
  var deskBtn = document.getElementById('sidebarToggleDesktop');

  if (openBtn)  openBtn.addEventListener('click', openMobile);
  if (closeBtn) closeBtn.addEventListener('click', closeMobile);
  if (overlay)  overlay.addEventListener('click', closeMobile);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMobile(); });

  if (deskBtn) deskBtn.addEventListener('click', function () {
    var collapsed = root.classList.toggle('sidebar-collapsed');
    try { localStorage.setItem('inv.sidebar', collapsed ? 'collapsed' : 'open'); } catch (e) {}
  });

  // leaving mobile width: drop the off-canvas state so nothing is left dimmed
  desktop.addEventListener('change', function (m) { if (m.matches) closeMobile(); });
})();
</script>
</body>
</html>
