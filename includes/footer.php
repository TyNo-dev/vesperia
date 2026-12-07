<?php
/**
 * Bas de chaque page : ferme ce qu'a ouvert header.php et charge les scripts.
 */
$scripts = isset($scripts) ? $scripts : [];

if (!empty($pageSimple)): ?>
</main>

</body>
</html>
<?php else: ?>
        </main>
    </div>
</div>

<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($scripts as $script): ?>
    <script src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php endif;
