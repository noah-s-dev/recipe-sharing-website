<?php
require_once __DIR__ . '/../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('/pages/login.php');
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/my_recipes.php');
}

// Verify CSRF token
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('error', 'Invalid security token. Please try again.');
    redirect('/pages/my_recipes.php');
}

$recipe_id = (int)($_POST['recipe_id'] ?? 0);
$user_id = getCurrentUserId();

if ($recipe_id <= 0) {
    setFlashMessage('error', 'Invalid recipe ID.');
    redirect('/pages/my_recipes.php');
}

try {
    $pdo = getDBConnection();
    
    // Get recipe data to check ownership and get image filename
    $stmt = $pdo->prepare("SELECT image_filename FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $user_id]);
    $recipe = $stmt->fetch();
    
    if (!$recipe) {
        setFlashMessage('error', 'Recipe not found or you do not have permission to delete it.');
        redirect('/pages/my_recipes.php');
    }
    
    // Delete the recipe from database
    $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $user_id]);
    
    if ($stmt->rowCount() > 0) {
        // Delete associated image file if it exists
        if ($recipe['image_filename'] && file_exists(UPLOAD_DIR . $recipe['image_filename'])) {
            unlink(UPLOAD_DIR . $recipe['image_filename']);
        }
        
        setFlashMessage('success', 'Recipe deleted successfully.');
    } else {
        setFlashMessage('error', 'Failed to delete recipe.');
    }
    
} catch (PDOException $e) {
    error_log("Database error during recipe deletion: " . $e->getMessage());
    setFlashMessage('error', 'An error occurred while deleting the recipe.');
}

redirect('/pages/my_recipes.php');
?>

