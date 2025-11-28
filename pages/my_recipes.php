<?php
$page_title = "My Recipes";
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = '/pages/my_recipes.php';
    redirect('/pages/login.php');
}

$user_id = getCurrentUserId();

// Get user's recipes
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT * FROM recipes 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user_id]);
    $user_recipes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching user recipes: " . $e->getMessage());
    $user_recipes = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-journal-bookmark"></i> My Recipes</h2>
    <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add New Recipe
    </a>
</div>

<?php if (empty($user_recipes)): ?>
<div class="text-center py-5">
    <i class="bi bi-journal-x display-1 text-muted"></i>
    <h4 class="text-muted mt-3">No recipes yet!</h4>
    <p class="text-muted">Start sharing your favorite recipes with the community.</p>
    <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Your First Recipe
    </a>
</div>
<?php else: ?>
<div class="row">
    <?php foreach ($user_recipes as $recipe): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100 shadow-sm">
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
                        Created <?php echo date('M j, Y', strtotime($recipe['created_at'])); ?>
                    </small>
                    <div class="btn-group btn-group-sm">
                        <a href="/recipe-sharing-website/pages/recipe_detail.php?id=<?php echo $recipe['id']; ?>" 
                           class="btn btn-outline-primary" title="View Recipe">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="/recipe-sharing-website/pages/edit_recipe.php?id=<?php echo $recipe['id']; ?>" 
                           class="btn btn-outline-secondary" title="Edit Recipe">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button type="button" class="btn btn-outline-danger" 
                                onclick="confirmDelete(<?php echo $recipe['id']; ?>, '<?php echo addslashes($recipe['title']); ?>')"
                                title="Delete Recipe">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the recipe "<span id="recipeTitle"></span>"?</p>
                <p class="text-danger"><strong>This action cannot be undone.</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="/pages/delete_recipe.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="recipe_id" id="deleteRecipeId">
                    <button type="submit" class="btn btn-danger">Delete Recipe</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(recipeId, recipeTitle) {
    document.getElementById('deleteRecipeId').value = recipeId;
    document.getElementById('recipeTitle').textContent = recipeTitle;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

