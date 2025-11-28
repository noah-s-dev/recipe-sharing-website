<?php
$page_title = "Home";
require_once __DIR__ . '/includes/header.php';

// Get latest recipes for homepage
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name, u.username 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC 
        LIMIT 6
    ");
    $stmt->execute();
    $latest_recipes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching latest recipes: " . $e->getMessage());
    $latest_recipes = [];
}
?>

<!-- Hero Section -->
<div class="hero-section bg-primary text-white py-5 mb-5 rounded">
    <div class="container text-center">
        <h1 class="display-4 mb-3">
            <i class="bi bi-egg-fried"></i>
            Welcome to <?php echo SITE_NAME; ?>
        </h1>
        <p class="lead mb-4">Discover, share, and enjoy amazing recipes from our community of food lovers!</p>
        
        <?php if (!isLoggedIn()): ?>
        <div class="d-flex justify-content-center gap-3">
            <a href="./pages/register.php" class="btn btn-light btn-lg">
                <i class="bi bi-person-plus"></i> Join Our Community
            </a>
            <a href="./pages/browse.php" class="btn btn-outline-light btn-lg">
                <i class="bi bi-search"></i> Browse Recipes
            </a>
        </div>
        <?php else: ?>
        <div class="d-flex justify-content-center gap-3">
            <a href="./pages/add_recipe.php" class="btn btn-light btn-lg">
                <i class="bi bi-plus-circle"></i> Share Your Recipe
            </a>
            <a href="./pages/browse.php" class="btn btn-outline-light btn-lg">
                <i class="bi bi-search"></i> Browse Recipes
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Search Section -->
<div class="row mb-5">
    <div class="col-md-8 mx-auto">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="./pages/browse.php" method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" 
                           placeholder="Search recipes by title or ingredients..." 
                           value="<?php echo sanitizeInput($_GET['search'] ?? ''); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Search
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Latest Recipes Section -->
<div class="row mb-5">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-clock-history"></i> Latest Recipes</h2>
            <a href="./pages/browse.php" class="btn btn-outline-primary">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        
        <?php if (empty($latest_recipes)): ?>
        <div class="text-center py-5">
            <i class="bi bi-journal-x display-1 text-muted"></i>
            <h4 class="text-muted mt-3">No recipes yet!</h4>
            <p class="text-muted">Be the first to share a delicious recipe with our community.</p>
            <?php if (isLoggedIn()): ?>
            <a href="./pages/add_recipe.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add First Recipe
            </a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="row">
            <?php foreach ($latest_recipes as $recipe): ?>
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
        <?php endif; ?>
    </div>
</div>

<!-- Features Section -->
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-5">Why Choose Recipe Sharing Hub?</h2>
        <div class="row">
            <div class="col-md-4 text-center mb-4">
                <div class="feature-icon mb-3">
                    <i class="bi bi-people-fill display-4 text-primary"></i>
                </div>
                <h4>Community Driven</h4>
                <p class="text-muted">Join a community of passionate home cooks sharing their favorite recipes.</p>
            </div>
            <div class="col-md-4 text-center mb-4">
                <div class="feature-icon mb-3">
                    <i class="bi bi-search display-4 text-primary"></i>
                </div>
                <h4>Easy to Find</h4>
                <p class="text-muted">Search recipes by ingredients, cooking time, or dietary preferences.</p>
            </div>
            <div class="col-md-4 text-center mb-4">
                <div class="feature-icon mb-3">
                    <i class="bi bi-phone display-4 text-primary"></i>
                </div>
                <h4>Mobile Friendly</h4>
                <p class="text-muted">Access your favorite recipes anywhere, anytime on any device.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

