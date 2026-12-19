<?php
/**
 * Shared Page Footer
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}
?>
        </main>

        <footer class="app-footer">
            <span><?= e(APP_NAME) ?></span>
            <span>Academic Administration Portal</span>
        </footer>
    </div>
</div>
<script src="<?= e(asset_url('js/script.js')) ?>"></script>
</body>
</html>
