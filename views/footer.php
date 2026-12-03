<?php /** Penutup kerangka halaman. Variabel opsional: $skrip (nama file JS di assets/js). */ ?>
    </section>
  </div>
</div>
<?php if (!empty($skrip)): ?>
<script src="assets/js/<?= e($skrip) ?>"></script>
<?php endif; ?>
</body>
</html>
