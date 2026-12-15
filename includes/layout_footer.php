    </main>
<?php if (!empty($appSidebarNav ?? false)): ?>
    </div>
</div>
<?php else: ?>
</div>
<?php endif; ?>
<script src="<?= h($themeAssetsRoot ?? '') ?>assets/js/theme.js" defer></script>
<script src="<?= h($themeAssetsRoot ?? '') ?>assets/js/app-dialog.js" defer></script>
<?php if (!empty($appSidebarNav ?? false)): ?>
<script src="<?= h($themeAssetsRoot ?? '') ?>assets/js/sidebar-toggle.js" defer></script>
<?php endif; ?>
</body>
</html>
