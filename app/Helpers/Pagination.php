<?php
// app/Helpers/Pagination.php

namespace App\Helpers;

class Pagination {
    public static function getLimitAndOffset(string $entity, int $defaultLimit = 15) {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : Session::get('per_page_' . $entity, $defaultLimit);
        
        // Restrict limit to standard positive values
        if (!in_array($limit, [5, 10, 15, 25, 50, 100])) {
            $limit = $defaultLimit;
        }
        Session::set('per_page_' . $entity, $limit);

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }

        $offset = ($page - 1) * $limit;

        return [
            'limit' => $limit,
            'offset' => $offset,
            'page' => $page
        ];
    }

    public static function render(int $total, int $limit, int $currentPage) {
        $totalPages = (int)ceil($total / $limit);
        if ($totalPages <= 1) {
            return self::renderSelectorOnly($limit, $total);
        }

        ob_start();
        ?>
        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 px-4 py-3 border-top border-opacity-10 bg-transparent">
            <!-- Items per page selector -->
            <?php echo self::renderSelectorMarkup($limit); ?>

            <div class="text-secondary small">
                Showing <?php echo min($total, ($currentPage - 1) * $limit + 1); ?>-<?php echo min($total, $currentPage * $limit); ?> of <?php echo $total; ?> entries
            </div>

            <!-- Pagination links -->
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0 justify-content-center">
                    <!-- Previous page link -->
                    <li class="page-item <?php echo ($currentPage <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo self::buildUrl($currentPage - 1); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>

                    <?php
                    // Display up to 5 page numbers around the current page
                    $start = max(1, $currentPage - 2);
                    $end = min($totalPages, $currentPage + 2);

                    if ($start > 1) {
                        ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo self::buildUrl(1); ?>">1</a>
                        </li>
                        <?php if ($start > 2): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                        <?php
                    }

                    for ($i = $start; $i <= $end; $i++) {
                        ?>
                        <li class="page-item <?php echo ($i === $currentPage) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo self::buildUrl($i); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php
                    }

                    if ($end < $totalPages) {
                        if ($end < $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo self::buildUrl($totalPages); ?>"><?php echo $totalPages; ?></a>
                        </li>
                        <?php
                    }
                    ?>

                    <!-- Next page link -->
                    <li class="page-item <?php echo ($currentPage >= $totalPages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo self::buildUrl($currentPage + 1); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function renderSelectorOnly(int $limit, int $total) {
        ob_start();
        ?>
        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 px-4 py-3 border-top border-opacity-10 bg-transparent">
            <?php echo self::renderSelectorMarkup($limit); ?>
            <div class="text-secondary small">Showing all <?php echo $total; ?> entries</div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function renderSelectorMarkup(int $limit) {
        ob_start();
        ?>
        <div class="d-flex align-items-center gap-2">
            <span class="text-secondary small">Show:</span>
            <select class="form-select form-select-sm form-select-custom" style="width: auto; background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff;" onchange="location = this.value;">
                <?php foreach ([5, 10, 15, 25, 50, 100] as $opt): ?>
                    <option value="<?php echo self::buildUrl(1, $opt); ?>" <?php echo ($limit === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                <?php endforeach; ?>
            </select>
            <span class="text-secondary small">per page</span>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function buildUrl(int $page, $newLimit = null) {
        $queryParams = $_GET;
        $queryParams['page'] = $page;
        if ($newLimit !== null) {
            $queryParams['limit'] = $newLimit;
        }
        
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        return $path . '?' . http_build_query($queryParams);
    }
}
