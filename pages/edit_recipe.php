<?php
$page_title = "Edit Recipe";
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect('/pages/login.php');
}

$recipe_id = (int)($_GET['id'] ?? 0);
$user_id = getCurrentUserId();

// Get recipe data
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $user_id]);
    $recipe = $stmt->fetch();
    
    if (!$recipe) {
        setFlashMessage('error', 'Recipe not found or you do not have permission to edit it.');
        redirect('/pages/my_recipes.php');
    }
} catch (PDOException $e) {
    error_log("Error fetching recipe for edit: " . $e->getMessage());
    setFlashMessage('error', 'An error occurred while loading the recipe.');
    redirect('/pages/my_recipes.php');
}

$errors = [];
$form_data = $recipe; // Initialize with existing data

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        // Sanitize and validate input
        $form_data = [
            'title' => sanitizeInput($_POST['title'] ?? ''),
            'description' => sanitizeInput($_POST['description'] ?? ''),
            'ingredients' => sanitizeInput($_POST['ingredients'] ?? ''),
            'instructions' => sanitizeInput($_POST['instructions'] ?? ''),
            'prep_time' => (int)($_POST['prep_time'] ?? 0),
            'cook_time' => (int)($_POST['cook_time'] ?? 0),
            'servings' => (int)($_POST['servings'] ?? 0),
            'difficulty' => sanitizeInput($_POST['difficulty'] ?? 'Easy')
        ];

        // Validation
        if (empty($form_data['title'])) {
            $errors[] = "Recipe title is required.";
        }

        if (empty($form_data['ingredients'])) {
            $errors[] = "Ingredients list is required.";
        }

        if (empty($form_data['instructions'])) {
            $errors[] = "Cooking instructions are required.";
        }

        if (!in_array($form_data['difficulty'], ['Easy', 'Medium', 'Hard'])) {
            $form_data['difficulty'] = 'Easy';
        }

        // Handle image upload
        $image_filename = $recipe['image_filename']; // Keep existing image by default
        if (isset($_FILES['recipe_image']) && $_FILES['recipe_image']['error'] === UPLOAD_ERR_OK) {
            $upload_file = $_FILES['recipe_image'];
            
            // Validate file type
            if (!in_array($upload_file['type'], ALLOWED_IMAGE_TYPES)) {
                $errors[] = "Invalid image type. Please upload a JPEG, PNG, or GIF image.";
            }
            
            // Validate file size
            if ($upload_file['size'] > MAX_FILE_SIZE) {
                $errors[] = "Image file is too large. Maximum size is " . (MAX_FILE_SIZE / 1024 / 1024) . "MB.";
            }
            
            if (empty($errors)) {
                // Create upload directory if it doesn't exist
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }
                
                // Generate unique filename
                $file_extension = pathinfo($upload_file['name'], PATHINFO_EXTENSION);
                $new_image_filename = uniqid('recipe_') . '.' . $file_extension;
                $upload_path = UPLOAD_DIR . $new_image_filename;
                
                if (move_uploaded_file($upload_file['tmp_name'], $upload_path)) {
                    // Delete old image if it exists
                    if ($image_filename && file_exists(UPLOAD_DIR . $image_filename)) {
                        unlink(UPLOAD_DIR . $image_filename);
                    }
                    $image_filename = $new_image_filename;
                } else {
                    $errors[] = "Failed to upload image. Please try again.";
                }
            }
        }

        // Handle image removal
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            if ($image_filename && file_exists(UPLOAD_DIR . $image_filename)) {
                unlink(UPLOAD_DIR . $image_filename);
            }
            $image_filename = null;
        }

        // Update recipe if no errors
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE recipes 
                    SET title = ?, description = ?, ingredients = ?, instructions = ?, 
                        prep_time = ?, cook_time = ?, servings = ?, difficulty = ?, image_filename = ?, 
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?
                ");
                
                $stmt->execute([
                    $form_data['title'],
                    $form_data['description'],
                    $form_data['ingredients'],
                    $form_data['instructions'],
                    $form_data['prep_time'] ?: null,
                    $form_data['cook_time'] ?: null,
                    $form_data['servings'] ?: null,
                    $form_data['difficulty'],
                    $image_filename,
                    $recipe_id,
                    $user_id
                ]);

                setFlashMessage('success', 'Recipe updated successfully!');
                redirect('/pages/recipe_detail.php?id=' . $recipe_id);
                
            } catch (PDOException $e) {
                error_log("Database error during recipe update: " . $e->getMessage());
                $errors[] = "An error occurred while updating the recipe. Please try again.";
            }
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-pencil"></i> Edit Recipe</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitizeInput($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Recipe Title *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo sanitizeInput($form_data['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Brief description of your recipe..."><?php echo sanitizeInput($form_data['description']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="prep_time" class="form-label">Prep Time (minutes)</label>
                            <input type="number" class="form-control" id="prep_time" name="prep_time" min="0" 
                                   value="<?php echo $form_data['prep_time']; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="cook_time" class="form-label">Cook Time (minutes)</label>
                            <input type="number" class="form-control" id="cook_time" name="cook_time" min="0" 
                                   value="<?php echo $form_data['cook_time']; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="servings" class="form-label">Servings</label>
                            <input type="number" class="form-control" id="servings" name="servings" min="1" 
                                   value="<?php echo $form_data['servings']; ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="difficulty" class="form-label">Difficulty Level</label>
                        <select class="form-select" id="difficulty" name="difficulty">
                            <option value="Easy" <?php echo $form_data['difficulty'] === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                            <option value="Medium" <?php echo $form_data['difficulty'] === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="Hard" <?php echo $form_data['difficulty'] === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="ingredients" class="form-label">Ingredients *</label>
                        <textarea class="form-control" id="ingredients" name="ingredients" rows="6" required
                                  placeholder="List ingredients, one per line or separated by commas..."><?php echo sanitizeInput($form_data['ingredients']); ?></textarea>
                        <div class="form-text">List each ingredient on a new line or separate with commas</div>
                    </div>

                    <div class="mb-3">
                        <label for="instructions" class="form-label">Cooking Instructions *</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="8" required
                                  placeholder="Step-by-step cooking instructions..."><?php echo sanitizeInput($form_data['instructions']); ?></textarea>
                        <div class="form-text">Provide clear, step-by-step instructions</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Recipe Image</label>
                        
                        <?php if ($recipe['image_filename']): ?>
                        <div class="current-image mb-3">
                            <p class="mb-2">Current image:</p>
                            <img src="<?php echo UPLOAD_URL . sanitizeInput($recipe['image_filename']); ?>" 
                                 class="img-thumbnail" style="max-width: 200px;" alt="Current recipe image">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                                <label class="form-check-label text-danger" for="remove_image">
                                    Remove current image
                                </label>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <input type="file" class="form-control" id="recipe_image" name="recipe_image" accept="image/*">
                        <div class="form-text">Upload a new image to replace the current one (max <?php echo MAX_FILE_SIZE / 1024 / 1024; ?>MB)</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Update Recipe
                        </button>
                        <a href="/recipe-sharing-website/pages/recipe_detail.php?id=<?php echo $recipe_id; ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

