</main>
<footer class="foot">
  <span>KRYA Admin Portal — Sistem Manajemen Komisi Karya Visual Digital Indonesia © <?= date('Y') ?></span>
  <span><i class="dot"></i>Server Status: Optimal <span class="sep">·</span> <code><?= e(APP_VERSION) ?></code></span>
</footer>
<script>window.ICONS = <?= json_encode(ic_map(['log-out','circle-check','trash-2','triangle-alert','x','eye','eye-off','user-cog','ban','qr-code','file-text','clock','circle-x','info','check','lock','plus','calendar','user'])) ?>;</script>
<script src="assets/js/app.js"></script>
<?php if (!empty($PAGE['js'])) echo $PAGE['js']; ?>
</body>
</html>
