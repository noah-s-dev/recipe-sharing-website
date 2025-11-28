<?php
require_once __DIR__ . '/../includes/header.php';

$recipe_id = (int)($_GET['id'] ?? 0);

if ($recipe_id <= 0) {
    setFlashMessage('error', 'Invalid recipe ID.');
    redirect('/pages/browse.php');
}

// Get recipe data with user information
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name, u.username 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$recipe_id]);
    $recipe = $stmt->fetch();
    
    if (!$recipe) {
        setFlashMessage('error', 'Recipe not found.');
        redirect('/pages/browse.php');
    }
} catch (PDOException $e) {
    error_log("Error fetching recipe details: " . $e->getMessage());
    setFlashMessage('error', 'An error occurred while loading the recipe.');
    redirect('/pages/browse.php');
}

$page_title = sanitizeInput($recipe['title']);
$is_owner = isLoggedIn() && getCurrentUserId() == $recipe['user_id'];

// Format ingredients and instructions for better display
$ingredients_list = array_filter(array_map('trim', explode("\n", $recipe['ingredients'])));
$instructions_list = array_filter(array_map('trim', explode("\n", $recipe['instructions'])));
?>

<div class="row">
    <div class="col-lg-8">
        <!-- Recipe Header -->
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h1><?php echo sanitizeInput($recipe['title']); ?></h1>
                <p class="text-muted mb-2">
                    By <strong><?php echo sanitizeInput($recipe['first_name'] . ' ' . $recipe['last_name']); ?></strong>
                    • Created <?php echo date('F j, Y', strtotime($recipe['created_at'])); ?>
                    <?php if ($recipe['updated_at'] !== $recipe['created_at']): ?>
                    • Updated <?php echo date('F j, Y', strtotime($recipe['updated_at'])); ?>
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if ($is_owner): ?>
            <div class="btn-group">
                <a href="/recipe-sharing-website/pages/edit_recipe.php?id=<?php echo $recipe['id']; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <button type="button" class="btn btn-outline-danger" 
                        onclick="confirmDelete(<?php echo $recipe['id']; ?>, '<?php echo addslashes($recipe['title']); ?>')">
                    <i class="bi bi-trash"></i> Delete
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recipe Image -->
        <?php if ($recipe['image_filename']): ?>
        <div class="mb-4">
            <img src="<?php echo UPLOAD_URL . sanitizeInput($recipe['image_filename']); ?>" 
                 class="img-fluid rounded shadow" alt="<?php echo sanitizeInput($recipe['title']); ?>"
                 style="width: 100%; max-height: 400px; object-fit: cover;">
        </div>
        <?php endif; ?>

        <!-- Recipe Description -->
        <?php if (!empty($recipe['description'])): ?>
        <div class="mb-4">
            <h3>Description</h3>
            <p class="lead"><?php echo nl2br(sanitizeInput($recipe['description'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Ingredients -->
        <div class="mb-4">
            <h3><i class="bi bi-list-ul"></i> Ingredients</h3>
            <div class="card">
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($ingredients_list as $ingredient): ?>
                        <li class="mb-2">
                            <i class="bi bi-check-circle text-success me-2"></i>
                            <?php echo sanitizeInput($ingredient); ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="mb-4">
            <h3><i class="bi bi-list-ol"></i> Instructions</h3>
            <div class="card">
                <div class="card-body">
                    <ol class="mb-0">
                        <?php foreach ($instructions_list as $instruction): ?>
                        <li class="mb-3"><?php echo nl2br(sanitizeInput($instruction)); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Recipe Info Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Recipe Info</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <?php if ($recipe['prep_time']): ?>
                    <div class="col-6 mb-3">
                        <div class="border-end">
                            <i class="bi bi-clock display-6 text-primary"></i>
                            <h6 class="mt-2 mb-1">Prep Time</h6>
                            <p class="text-muted mb-0"><?php echo $recipe['prep_time']; ?> min</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($recipe['cook_time']): ?>
                    <div class="col-6 mb-3">
                        <i class="bi bi-fire display-6 text-danger"></i>
                        <h6 class="mt-2 mb-1">Cook Time</h6>
                        <p class="text-muted mb-0"><?php echo $recipe['cook_time']; ?> min</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($recipe['prep_time'] && $recipe['cook_time']): ?>
                <div class="text-center border-top pt-3">
                    <i class="bi bi-stopwatch display-6 text-success"></i>
                    <h6 class="mt-2 mb-1">Total Time</h6>
                    <p class="text-muted mb-0"><?php echo ($recipe['prep_time'] + $recipe['cook_time']); ?> min</p>
                </div>
                <?php endif; ?>
                
                <hr>
                
                <div class="row text-center">
                    <?php if ($recipe['servings']): ?>
                    <div class="col-6">
                        <i class="bi bi-people display-6 text-info"></i>
                        <h6 class="mt-2 mb-1">Servings</h6>
                        <p class="text-muted mb-0"><?php echo $recipe['servings']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-6">
                        <i class="bi bi-speedometer2 display-6 text-warning"></i>
                        <h6 class="mt-2 mb-1">Difficulty</h6>
                        <p class="text-muted mb-0"><?php echo $recipe['difficulty']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center">
                <h6 class="card-title">Share this recipe</h6>
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" onclick="copyToClipboard()">
                        <i class="bi bi-link-45deg"></i> Copy Link
                    </button>
                    <a href="mailto:?subject=<?php echo urlencode('Check out this recipe: ' . $recipe['title']); ?>&body=<?php echo urlencode('I found this great recipe and thought you might like it: ' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       class="btn btn-outline-secondary">
                        <i class="bi bi-envelope"></i> Email Recipe
                    </a>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="d-grid gap-2">
                    <a href="/recipe-sharing-website/pages/browse.php" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left"></i> Back to Browse
                    </a>
                    <?php if (isLoggedIn()): ?>
                    <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Your Recipe
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($is_owner): ?>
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
                <form method="POST" action="/recipe-sharing-website/pages/delete_recipe.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="recipe_id" id="deleteRecipeId">
                    <button type="submit" class="btn btn-danger">Delete Recipe</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function confirmDelete(recipeId, recipeTitle) {
    document.getElementById('deleteRecipeId').value = recipeId;
    document.getElementById('recipeTitle').textContent = recipeTitle;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function copyToClipboard() {
    navigator.clipboard.writeText(window.location.href).then(function() {
        // Show success message
        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check"></i> Copied!';
        btn.classList.remove('btn-outline-primary');
        btn.classList.add('btn-success');
        
        setTimeout(function() {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-primary');
        }, 2000);
    }).catch(function(err) {
        console.error('Could not copy text: ', err);
        alert('Could not copy link to clipboard');
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

