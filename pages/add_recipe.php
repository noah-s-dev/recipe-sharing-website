<?php
$page_title = "Add Recipe";
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = '/pages/add_recipe.php';
    redirect('/pages/login.php');
}

$errors = [];
$form_data = [];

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
        $image_filename = null;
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
                $image_filename = uniqid('recipe_') . '.' . $file_extension;
                $upload_path = UPLOAD_DIR . $image_filename;
                
                if (!move_uploaded_file($upload_file['tmp_name'], $upload_path)) {
                    $errors[] = "Failed to upload image. Please try again.";
                    $image_filename = null;
                }
            }
        }

        // Save recipe if no errors
        if (empty($errors)) {
            try {
                $pdo = getDBConnection();
                
                $stmt = $pdo->prepare("
                    INSERT INTO recipes (user_id, title, description, ingredients, instructions, prep_time, cook_time, servings, difficulty, image_filename) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    getCurrentUserId(),
                    $form_data['title'],
                    $form_data['description'],
                    $form_data['ingredients'],
                    $form_data['instructions'],
                    $form_data['prep_time'] ?: null,
                    $form_data['cook_time'] ?: null,
                    $form_data['servings'] ?: null,
                    $form_data['difficulty'],
                    $image_filename
                ]);

                setFlashMessage('success', 'Recipe added successfully!');
                redirect('/pages/my_recipes.php');
                
            } catch (PDOException $e) {
                error_log("Database error during recipe creation: " . $e->getMessage());
                $errors[] = "An error occurred while saving the recipe. Please try again.";
                
                // Clean up uploaded image if database save failed
                if ($image_filename && file_exists(UPLOAD_DIR . $image_filename)) {
                    unlink(UPLOAD_DIR . $image_filename);
                }
            }
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Recipe</h4>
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
                               value="<?php echo sanitizeInput($form_data['title'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Brief description of your recipe..."><?php echo sanitizeInput($form_data['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="prep_time" class="form-label">Prep Time (minutes)</label>
                            <input type="number" class="form-control" id="prep_time" name="prep_time" min="0" 
                                   value="<?php echo $form_data['prep_time'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="cook_time" class="form-label">Cook Time (minutes)</label>
                            <input type="number" class="form-control" id="cook_time" name="cook_time" min="0" 
                                   value="<?php echo $form_data['cook_time'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="servings" class="form-label">Servings</label>
                            <input type="number" class="form-control" id="servings" name="servings" min="1" 
                                   value="<?php echo $form_data['servings'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="difficulty" class="form-label">Difficulty Level</label>
                        <select class="form-select" id="difficulty" name="difficulty">
                            <option value="Easy" <?php echo ($form_data['difficulty'] ?? 'Easy') === 'Easy' ? 'selected' : ''; ?>>Easy</option>
                            <option value="Medium" <?php echo ($form_data['difficulty'] ?? '') === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="Hard" <?php echo ($form_data['difficulty'] ?? '') === 'Hard' ? 'selected' : ''; ?>>Hard</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="ingredients" class="form-label">Ingredients *</label>
                        <textarea class="form-control" id="ingredients" name="ingredients" rows="6" required
                                  placeholder="List ingredients, one per line or separated by commas..."><?php echo sanitizeInput($form_data['ingredients'] ?? ''); ?></textarea>
                        <div class="form-text">List each ingredient on a new line or separate with commas</div>
                    </div>

                    <div class="mb-3">
                        <label for="instructions" class="form-label">Cooking Instructions *</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="8" required
                                  placeholder="Step-by-step cooking instructions..."><?php echo sanitizeInput($form_data['instructions'] ?? ''); ?></textarea>
                        <div class="form-text">Provide clear, step-by-step instructions</div>
                    </div>

                    <div class="mb-3">
                        <label for="recipe_image" class="form-label">Recipe Image</label>
                        <input type="file" class="form-control" id="recipe_image" name="recipe_image" accept="image/*">
                        <div class="form-text">Optional: Upload an image of your finished dish (max <?php echo MAX_FILE_SIZE / 1024 / 1024; ?>MB)</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Recipe
                        </button>
                        <a href="/recipe-sharing-website/pages/my_recipes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

