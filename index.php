<?php
session_start();

/*
  index.php
  Single-file PHP product manager for "Assignment - 2"
  - Uses $_SESSION['products'] to persist products during the browser session
  - Implements Add, Edit (via ?edit_id=...), and Delete (POST).
  - Uses Bootstrap CDN for styling and validation feedback.
*/

/* ----- Initialize products in session (if first load) ----- */
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'Wireless Mouse',
            'description' => 'Ergonomic wireless mouse with USB receiver.',
            'price' => 19.99,
            'category' => 'Electronics',
            'image' => ''
        ],
        [
            'id' => 2,
            'name' => 'Water Bottle',
            'description' => 'Insulated stainless steel bottle - 500ml.',
            'price' => 12.5,
            'category' => 'Home',
            'image' => ''
        ],
    ];
}

/* Helper: format price */
function fmt_price($p) {
    return number_format((float)$p, 2, '.', ',') . " $";
}

/* Prepare variables */
$errors = [];
$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
    'image' => ''
];
$isEdit = false;
$editId = null;

/* ----- Handle POST actions: add/update/delete ----- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Determine action: add or update or delete
    if (isset($_POST['delete_id'])) {
        // Delete product
        $delId = (int)$_POST['delete_id'];
        $found = false;
        foreach ($_SESSION['products'] as $idx => $prod) {
            if ($prod['id'] === $delId) {
                $found = true;
                array_splice($_SESSION['products'], $idx, 1);
                $_SESSION['success'] = "Product ID {$delId} deleted successfully.";
                break;
            }
        }
        if (!$found) {
            $_SESSION['error'] = "Product ID {$delId} not found.";
        }
        // Redirect to avoid resubmit
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // For add/update flow, collect & sanitize input
    $submittedData['name'] = trim((string)($_POST['name'] ?? ''));
    $submittedData['description'] = trim((string)($_POST['description'] ?? ''));
    $submittedData['price'] = trim((string)($_POST['price'] ?? ''));
    $submittedData['category'] = trim((string)($_POST['category'] ?? ''));
    $submittedData['image'] = trim((string)($_POST['image'] ?? ''));

    // Validation
    if ($submittedData['name'] === '') {
        $errors['name'] = "Name is required.";
    } elseif (mb_strlen($submittedData['name']) < 2) {
        $errors['name'] = "Name must be at least 2 characters.";
    }

    if ($submittedData['description'] === '') {
        $errors['description'] = "Description is required.";
    } elseif (mb_strlen($submittedData['description']) < 5) {
        $errors['description'] = "Description must be at least 5 characters.";
    }

    if ($submittedData['price'] === '') {
        $errors['price'] = "Price is required.";
    } else {
        // replace comma with dot for float parsing
        $priceNormalized = str_replace(',', '.', $submittedData['price']);
        if (!is_numeric($priceNormalized) || (float)$priceNormalized < 0) {
            $errors['price'] = "Price must be a positive number.";
        } else {
            // normalize format
            $submittedData['price'] = number_format((float)$priceNormalized, 2, '.', '');
        }
    }

    if ($submittedData['category'] === '') {
        $errors['category'] = "Please select a category.";
    }

    if ($submittedData['image'] !== '') {
        // basic URL validation
        if (!filter_var($submittedData['image'], FILTER_VALIDATE_URL)) {
            $errors['image'] = "Image must be a valid URL or leave empty.";
        }
    }

    // If update action (editing existing product)
    if (isset($_POST['action']) && $_POST['action'] === 'update' && isset($_POST['id'])) {
        $editId = (int)$_POST['id'];
        $isEdit = true;
    }

    if (empty($errors)) {
        if ($isEdit && $editId !== null) {
            // Find product and update
            $found = false;
            foreach ($_SESSION['products'] as $idx => $prod) {
                if ($prod['id'] === $editId) {
                    $_SESSION['products'][$idx]['name'] = $submittedData['name'];
                    $_SESSION['products'][$idx]['description'] = $submittedData['description'];
                    $_SESSION['products'][$idx]['price'] = (float)$submittedData['price'];
                    $_SESSION['products'][$idx]['category'] = $submittedData['category'];
                    $_SESSION['products'][$idx]['image'] = $submittedData['image'];
                    $found = true;
                    break;
                }
            }
            if ($found) {
                $_SESSION['success'] = "Product ID {$editId} updated successfully.";
            } else {
                $_SESSION['error'] = "Product to update not found.";
            }
            // Redirect after POST
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            // Add new product
            $maxId = 0;
            foreach ($_SESSION['products'] as $p) {
                if ($p['id'] > $maxId) $maxId = $p['id'];
            }
            $newId = $maxId + 1;
            $newProduct = [
                'id' => $newId,
                'name' => $submittedData['name'],
                'description' => $submittedData['description'],
                'price' => (float)$submittedData['price'],
                'category' => $submittedData['category'],
                'image' => $submittedData['image']
            ];
            array_unshift($_SESSION['products'], $newProduct); // add to front
            $_SESSION['success'] = "Product '{$submittedData['name']}' added successfully (ID: {$newId}).";
            // Clear submitted data for fresh form
            $submittedData = ['name' => '', 'description' => '', 'price' => '', 'category' => '', 'image' => ''];
            // Redirect to avoid resubmit and show flash
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    } else {
        // If there are errors, we keep $submittedData intact so form repopulates.
        $_SESSION['error'] = "Please fix the errors in the form.";
    }
}

/* ----- Handle Edit GET to pre-populate form ----- */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($_SESSION['products'] as $prod) {
        if ($prod['id'] === $editId) {
            $submittedData = [
                'name' => $prod['name'],
                'description' => $prod['description'],
                'price' => number_format((float)$prod['price'], 2, '.', ''),
                'category' => $prod['category'],
                'image' => $prod['image'] ?? ''
            ];
            $isEdit = true;
            break;
        }
    }
    if (!$isEdit) {
        $_SESSION['error'] = "Product ID {$editId} not found for editing.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

/* Categories list (for dropdown) */
$categories = ['Electronics', 'Home', 'Clothing', 'Sports', 'Books', 'Other'];

/* Grab flash messages from session (then clear them so they disappear on refresh) */
$flashSuccess = $_SESSION['success'] ?? null;
$flashError = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>PHP Product Inventory — Assignment 2</title>

  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="row mb-3">
      <div class="col">
        <h1 class="h3">Product Inventory — Assignment 2</h1>
        <p class="text-muted mb-0">Manage products (Add, Edit, Delete). Built with PHP arrays and Bootstrap.</p>
      </div>
    </div>

    <!-- Flash messages -->
    <?php if ($flashSuccess): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flashSuccess) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flashError) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <div class="row">
      <!-- Form column -->
      <div class="col-lg-5 mb-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="h5 mb-3"><?= $isEdit ? "Edit Product" : "Add Product" ?></h2>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger">
                Please fix the errors below and resubmit the form.
              </div>
            <?php endif; ?>

            <form method="post" novalidate>
              <!-- Hidden for edit -->
              <?php if ($isEdit && isset($editId)): ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= htmlspecialchars($editId) ?>">
              <?php endif; ?>

              <div class="mb-3">
                <label for="name" class="form-label">Product Name</label>
                <input
                  type="text" id="name" name="name"
                  class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                  value="<?= htmlspecialchars($submittedData['name']) ?>">
                <?php if (isset($errors['name'])): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea id="description" name="description"
                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                  rows="3"><?= htmlspecialchars($submittedData['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars($errors['description']) ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-3">
                <label for="price" class="form-label">Price</label>
                <input
                  type="text" id="price" name="price"
                  class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                  value="<?= htmlspecialchars($submittedData['price']) ?>"
                  placeholder="e.g., 19.99">
                <?php if (isset($errors['price'])): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars($errors['price']) ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-3">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category"
                  class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
                  <option value="">-- Select Category --</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"
                      <?= $submittedData['category'] === $cat ? 'selected' : '' ?>>
                      <?= htmlspecialchars($cat) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars($errors['category']) ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-3">
                <label for="image" class="form-label">Image URL (optional)</label>
                <input type="text" id="image" name="image"
                  class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                  value="<?= htmlspecialchars($submittedData['image']) ?>" placeholder="https://...">
                <?php if (isset($errors['image'])): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars($errors['image']) ?></div>
                <?php endif; ?>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                  <?= $isEdit ? "Update Product" : "Add Product" ?>
                </button>
                <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="btn btn-outline-secondary">Reset</a>
              </div>

            </form>
          </div>
        </div>
      </div>

      <!-- Table column -->
      <div class="col-lg-7">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="h5 mb-3">Product List (<?= count($_SESSION['products']) ?>)</h2>

            <div class="table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th class="text-end">Price</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($_SESSION['products'] as $prod): ?>
                    <tr>
                      <td><?= htmlspecialchars($prod['id']) ?></td>
                      <td style="width:70px">
                        <?php if (!empty($prod['image'])): ?>
                          <img src="<?= htmlspecialchars($prod['image']) ?>" alt="img" style="width:64px;height:40px;object-fit:cover;border-radius:4px">
                        <?php else: ?>
                          <span class="text-muted small">—</span>
                        <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($prod['name']) ?></td>
                      <td><?= htmlspecialchars($prod['category']) ?></td>
                      <td style="max-width:250px"><?= htmlspecialchars($prod['description']) ?></td>
                      <td class="text-end"><?= fmt_price($prod['price']) ?></td>
                      <td class="text-end">
                        <a href="?edit_id=<?= htmlspecialchars($prod['id']) ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>

                        <!-- Delete form with small modal trigger -->
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delModal<?= $prod['id'] ?>">
                          Delete
                        </button>

                        <!-- Modal -->
                        <div class="modal fade" id="delModal<?= $prod['id'] ?>" tabindex="-1" aria-labelledby="delLabel<?= $prod['id'] ?>" aria-hidden="true">
                          <div class="modal-dialog">
                            <div class="modal-content">
                              <div class="modal-header">
                                <h5 class="modal-title" id="delLabel<?= $prod['id'] ?>">Confirm Delete</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                Are you sure you want to delete "<strong><?= htmlspecialchars($prod['name']) ?></strong>" (ID <?= htmlspecialchars($prod['id']) ?>)?
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <form method="post" style="display:inline">
                                  <input type="hidden" name="delete_id" value="<?= htmlspecialchars($prod['id']) ?>">
                                  <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                </form>
                              </div>
                            </div>
                          </div>
                        </div>

                      </td>
                    </tr>
                  <?php endforeach; ?>

                </tbody>
              </table>
            </div>

          </div>
        </div>

      </div>
    </div>

    <footer class="mt-4 text-center text-muted small">
      Remember: Save this file as <code>index.php</code>. Use Git/GitHub to push to repository <strong>php-product-inventory</strong>
    </footer>
  </div>
</body>
</html>
