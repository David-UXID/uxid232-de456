<?php
session_start();
// Load environment-specific database settings and shared HTML helpers.
require_once __DIR__ . '/helpers.php';
$config = loadDatabaseConfig();

$slug = trim((string) ($_GET['slug'] ?? ''));
$recipe = null;
$error = '';

if ($slug !== '') {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
        $conn->set_charset('utf8mb4');
        $stmt = $conn->prepare('SELECT recipes.title, recipes.subtitle, COALESCE(categories.name, \'\') AS category, recipes.servings, recipes.description, recipes.image, recipes.ingredients, recipes.steps FROM recipes LEFT JOIN categories ON categories.id = recipes.category_id WHERE recipes.slug = ? LIMIT 1');
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $recipe = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conn->close();
    } catch (mysqli_sql_exception $e) {
        error_log('Recipe detail database error: ' . $e->getMessage());
        $error = 'Could not load this recipe.';
    }
}

if ($recipe === null && $error === '') {
    http_response_code(404);
}

// Image folders are named "Recipe_<Title>_with_...", so compare only the letters and digits of the title.
function recipe_image_folder(string $title): ?string {
    $key = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $title));
    foreach (glob(__DIR__ . '/images/Recipe_*', GLOB_ONLYDIR) ?: [] as $dir) {
        $name = substr(basename($dir), strlen('Recipe_'));
        $folderKey = strtolower(preg_replace('/[^A-Za-z0-9]/', '', explode('_with_', $name)[0]));
        if ($folderKey === $key) {
            return 'images/' . basename($dir) . '/';
        }
    }
    return null;
}

// Read the extra photos for this recipe from the tab-separated manifest, skipping website graphics.
function load_recipe_extras(string $title): array {
    $groups = [];
    $folder = recipe_image_folder($title);
    $handle = $folder !== null && is_file(__DIR__ . '/recipe_extras.tsv') ? fopen(__DIR__ . '/recipe_extras.tsv', 'r') : false;
    if ($handle === false) {
        return $groups;
    }
    $header = fgetcsv($handle, 0, "\t");
    if ($header !== false) {
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        while (($row = fgetcsv($handle, 0, "\t")) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }
            $item = array_combine($header, $row);
            if ($item['type'] === 'other' || $item['recipe_title'] !== $title || $item['file_name'] === '') {
                continue;
            }
            $item['path'] = $folder . rawurlencode($item['file_name']);
            if (!is_file(__DIR__ . '/' . $item['path'])) {
                continue;
            }
            $groups[$item['type']][] = $item;
        }
    }
    fclose($handle);
    return $groups;
}

// Map each step number to the photo in this recipe's image folder, using recipe_step_images.csv.
function load_step_images(string $slug, string $title): array {
    $images = [];
    $folder = recipe_image_folder($title);
    $handle = $folder !== null && is_file(__DIR__ . '/recipe_step_images.csv') ? fopen(__DIR__ . '/recipe_step_images.csv', 'r') : false;
    if ($handle === false) {
        return $images;
    }
    fgetcsv($handle);
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) !== 3 || $row[0] !== $slug) {
            continue;
        }
        $path = $folder . rawurlencode($row[2]);
        if (is_file(__DIR__ . '/' . $path)) {
            $images[(int) $row[1]] = $path;
        }
    }
    fclose($handle);
    return $images;
}

$ingredients = [];
$steps = [];
$stepImages = [];
$extras = [];
if ($recipe !== null) {
    $stepImages = load_step_images($slug, $recipe['title']);
    $extras = load_recipe_extras($recipe['title']);
    $ingredients = array_filter(array_map('trim', explode("\n", (string) $recipe['ingredients'])));
    $steps = json_decode((string) ($recipe['steps'] ?? '[]'), true);
    if (!is_array($steps)) {
        $steps = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Set up character encoding, mobile-friendly sizing, and the browser tab title. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($recipe['title'] ?? 'Recipe'); ?> | My Cookbook</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="cookbook">
        <p class="user-bar">
            <a href="index.php">&larr; Back to recipes</a>
        </p>
        <?php if ($error !== ''): ?>
            <p class="notice"><?php echo e($error); ?></p>
        <?php elseif ($recipe === null): ?>
            <p class="notice">Recipe not found.</p>
        <?php else: ?>
            <article class="recipe-detail">
                <header class="recipe-detail-header">
                    <?php if ($recipe['category'] !== ''): ?>
                        <p class="category"><?php echo e($recipe['category']); ?></p>
                    <?php endif; ?>
                    <h1><?php echo e($recipe['title']); ?></h1>
                    <?php if ($recipe['subtitle'] !== ''): ?>
                        <p class="subtitle"><?php echo e($recipe['subtitle']); ?></p>
                    <?php endif; ?>
                    <?php if ($recipe['image'] !== ''): ?>
                        <img class="recipe-detail-image" src="<?php echo e($recipe['image']); ?>" alt="<?php echo e($recipe['title']); ?>">
                    <?php endif; ?>
                    <p class="description"><?php echo e($recipe['description']); ?></p>
                    <p class="recipe-details"><strong><?php echo (int) $recipe['servings']; ?></strong> servings</p>
                </header>

                <?php if ($ingredients): ?>
                    <section class="recipe-section" aria-labelledby="ingredients-heading">
                        <h2 id="ingredients-heading">Ingredients</h2>
                        <ul class="ingredient-list">
                            <?php foreach ($ingredients as $item): ?>
                                <li><?php echo e($item); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <?php if ($steps): ?>
                    <section class="recipe-section" aria-labelledby="steps-heading">
                        <h2 id="steps-heading">Instructions</h2>
                        <ol class="step-list">
                            <?php foreach ($steps as $step): ?>
                                <li class="step">
                                    <h3><?php echo e((string) ($step['title'] ?? '')); ?></h3>
                                    <?php $stepImage = $stepImages[(int) ($step['step'] ?? 0)] ?? null; ?>
                                    <?php if ($stepImage !== null): ?>
                                        <img class="step-image" src="<?php echo e($stepImage); ?>" alt="<?php echo e('Step ' . (int) ($step['step'] ?? 0) . ': ' . (string) ($step['title'] ?? '')); ?>" loading="lazy">
                                    <?php endif; ?>
                                    <p><?php echo e((string) ($step['instruction'] ?? '')); ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endif; ?>

                <?php
                $extraHeadings = ['ingredient' => 'Ingredients', 'tool' => 'Tools', 'howto' => 'How-to tips', 'wine' => 'Wine pairings'];
                ?>
                <?php if ($extras): ?>
                    <section class="recipe-section" aria-labelledby="extras-heading">
                        <h2 id="extras-heading">Extras</h2>
                        <?php foreach ($extraHeadings as $type => $heading): ?>
                            <?php if (!empty($extras[$type])): ?>
                                <h3 class="extras-subheading"><?php echo e($heading); ?></h3>
                                <ul class="extras-grid">
                                    <?php foreach ($extras[$type] as $item): ?>
                                        <li class="extra">
                                            <img src="<?php echo e($item['path']); ?>" alt="<?php echo e($item['label']); ?>" loading="lazy">
                                            <span><?php echo e($item['label']); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </main>
</body>
</html>
