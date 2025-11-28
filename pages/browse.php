<?php
$page_title = "Browse Recipes";
require_once __DIR__ . '/../includes/header.php';

// Get search parameters
$search = sanitizeInput($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * RECIPES_PER_PAGE;

// Build search query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "MATCH(r.title, r.ingredients, r.description) AGAINST (? IN NATURAL LANGUAGE MODE)";
    $params[] = $search;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    $pdo = getDBConnection();
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) as total 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        $where_clause
    ";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_recipes = $count_stmt->fetch()['total'];
    
    // Get recipes for current page
    $sql = "
        SELECT r.*, u.first_name, u.last_name, u.username 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        $where_clause
        ORDER BY r.created_at DESC 
        LIMIT " . RECIPES_PER_PAGE . " OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recipes = $stmt->fetchAll();
    
    // Calculate pagination
    $total_pages = ceil($total_recipes / RECIPES_PER_PAGE);
    
} catch (PDOException $e) {
    error_log("Error fetching recipes: " . $e->getMessage());
    $recipes = [];
    $total_recipes = 0;
    $total_pages = 0;
}
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-search"></i> Browse Recipes</h2>
        <?php if (!empty($search)): ?>
        <p class="text-muted">
            Showing results for "<strong><?php echo sanitizeInput($search); ?></strong>" 
            (<?php echo $total_recipes; ?> recipe<?php echo $total_recipes !== 1 ? 's' : ''; ?> found)
        </p>
        <?php else: ?>
        <p class="text-muted"><?php echo $total_recipes; ?> recipe<?php echo $total_recipes !== 1 ? 's' : ''; ?> available</p>
        <?php endif; ?>
    </div>
    <div class="col-md-4">
        <?php if (isLoggedIn()): ?>
        <div class="text-end">
            <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Recipe
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Search Form -->
<div class="row mb-4">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" 
                           placeholder="Search recipes by title, ingredients, or description..." 
                           value="<?php echo sanitizeInput($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Search
                    </button>
                    <?php if (!empty($search)): ?>
                    <a href="/recipe-sharing-website/pages/browse.php" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Recipes Grid -->
<?php if (empty($recipes)): ?>
<div class="text-center py-5">
    <i class="bi bi-search display-1 text-muted"></i>
    <h4 class="text-muted mt-3">
        <?php echo !empty($search) ? 'No recipes found' : 'No recipes available'; ?>
    </h4>
    <p class="text-muted">
        <?php if (!empty($search)): ?>
            Try searching with different keywords or browse all recipes.
        <?php else: ?>
            Be the first to share a delicious recipe with our community!
        <?php endif; ?>
    </p>
    <?php if (empty($search)): ?>
    <a href="/recipe-sharing-website/pages/browse.php" class="btn btn-outline-primary me-2">Browse All</a>
    <?php endif; ?>
    <?php if (isLoggedIn()): ?>
    <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Recipe
    </a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="row">
    <?php foreach ($recipes as $recipe): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100 shadow-sm recipe-card">
            <?php if ($recipe['image_filename']): ?>
            <img src="<?php echo UPLOAD_URL . sanitizeInput($recipe['image_filename']); ?>" 
                 class="card-img-top recipe-image" alt="<?php echo sanitizeInput($recipe['title']); ?>">
            <?php else: ?>
            <div class="card-img-top recipe-image-placeholder d-flex align-items-center justify-content-center bg-light">
                <i class="bi bi-image display-4 text-muted"></i>
            </div>
            <?php endif; ?>
            
            <div class="card-body d-flex flex-column">
                <h5 class="card-title"><?php echo sanitizeInput($recipe['title']); ?></h5>
                <p class="card-text text-muted flex-grow-1">
                    <?php echo sanitizeInput(substr($recipe['description'], 0, 100)) . (strlen($recipe['description']) > 100 ? '...' : ''); ?>
                </p>
                
                <div class="recipe-meta mb-3">
                    <?php if ($recipe['prep_time'] || $recipe['cook_time']): ?>
                    <small class="text-muted">
                        <i class="bi bi-clock"></i>
                        <?php 
                        $total_time = ($recipe['prep_time'] ?? 0) + ($recipe['cook_time'] ?? 0);
                        echo $total_time . ' min';
                        ?>
                    </small>
                    <?php endif; ?>
                    
                    <?php if ($recipe['servings']): ?>
                    <small class="text-muted ms-3">
                        <i class="bi bi-people"></i> <?php echo $recipe['servings']; ?> servings
                    </small>
                    <?php endif; ?>
                    
                    <small class="text-muted ms-3">
                        <i class="bi bi-speedometer2"></i> <?php echo $recipe['difficulty']; ?>
                    </small>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        By <?php echo sanitizeInput($recipe['first_name'] . ' ' . $recipe['last_name']); ?>
                    </small>
                    <a href="/recipe-sharing-website/pages/recipe_detail.php?id=<?php echo $recipe['id']; ?>" class="btn btn-primary btn-sm">
                        View Recipe
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<nav aria-label="Recipe pagination" class="mt-4">
    <ul class="pagination justify-content-center">
        <!-- Previous page -->
        <?php if ($page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                <i class="bi bi-chevron-left"></i> Previous
            </a>
        </li>
        <?php else: ?>
        <li class="page-item disabled">
            <span class="page-link"><i class="bi bi-chevron-left"></i> Previous</span>
        </li>
        <?php endif; ?>
        
        <!-- Page numbers -->
        <?php
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
        </li>
        <?php if ($start_page > 2): ?>
        <li class="page-item disabled"><span class="page-link">...</span></li>
        <?php endif; ?>
        <?php endif; ?>
        
        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($end_page < $total_pages): ?>
        <?php if ($end_page < $total_pages - 1): ?>
        <li class="page-item disabled"><span class="page-link">...</span></li>
        <?php endif; ?>
        <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>"><?php echo $total_pages; ?></a>
        </li>
        <?php endif; ?>
        
        <!-- Next page -->
        <?php if ($page < $total_pages): ?>
        <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
        <?php else: ?>
        <li class="page-item disabled">
            <span class="page-link">Next <i class="bi bi-chevron-right"></i></span>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

