<?php
$page_title = "My Profile";
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = '/pages/profile.php';
    redirect('/pages/login.php');
}

$current_user = getCurrentUser();

// Get user's recipe count
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) as recipe_count FROM recipes WHERE user_id = ?");
    $stmt->execute([getCurrentUserId()]);
    $recipe_stats = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Error fetching user stats: " . $e->getMessage());
    $recipe_stats = ['recipe_count' => 0];
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-person-circle"></i> My Profile</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Personal Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Username:</strong></td>
                                <td><?php echo sanitizeInput($current_user['username']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td><?php echo sanitizeInput($current_user['email']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>First Name:</strong></td>
                                <td><?php echo sanitizeInput($current_user['first_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Last Name:</strong></td>
                                <td><?php echo sanitizeInput($current_user['last_name']); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Recipe Statistics</h5>
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h2 class="text-primary"><?php echo $recipe_stats['recipe_count']; ?></h2>
                                <p class="mb-0">Recipes Shared</p>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <a href="/recipe-sharing-website/pages/my_recipes.php" class="btn btn-outline-primary">
                                <i class="bi bi-journal-bookmark"></i> View My Recipes
                            </a>
                        </div>
                        
                        <div class="mt-2">
                            <a href="/recipe-sharing-website/pages/add_recipe.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Add New Recipe
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

