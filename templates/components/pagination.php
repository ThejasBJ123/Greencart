
<?php if ($totalPages > 1): ?>
<div class="pagination" style="margin: 20px 0; text-align:center;">

    <!-- Previous -->
    <?php if ($page > 1): ?>
        <a class="page-btn" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
            &laquo; Prev
        </a>
    <?php endif; ?>

    <!-- Page Numbers -->
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a class="page-btn <?= $i == $page ? 'active' : '' ?>"
           href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>

    <!-- Next -->
    <?php if ($page < $totalPages): ?>
        <a class="page-btn" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
            Next &raquo;
        </a>
    <?php endif; ?>

</div>
<?php endif; ?>
