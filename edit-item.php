<?php
// edit-item.php - the owner of a report can change its details, status or photo
require_once __DIR__ . "/php/functions.php";
requireLogin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: profile.php");
    exit;
}

// "AND user_id = ?" means: only the owner can open this page
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION["user_id"]]);
$item = $stmt->fetch();
if (!$item) {
    setFlash("error", "You cannot edit this report.");
    header("Location: profile.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $title = cleanSingleLine($_POST["title"] ?? "");
    $description = cleanMultiLine($_POST["description"] ?? "");
    $category = $_POST["category"] ?? "";
    $type = $_POST["item_type"] ?? "";
    $location = cleanSingleLine($_POST["location"] ?? "");
    $status = $_POST["status"] ?? "active";

    if (
        $title === "" || $description === "" || $location === "" ||
        !in_array($category, ITEM_CATEGORIES, true) ||
        !in_array($type, ["lost", "found"], true) ||
        !in_array($status, ["active", "returned"], true)
    ) {
        $error = "Please complete all fields correctly.";
    // A title/location longer than the database column (150) used to crash the page with a 500 error.
    } elseif (mb_strlen($title) > MAX_TITLE_LEN || mb_strlen($location) > MAX_LOCATION_LEN) {
        $error = "Title and location must be at most " . MAX_TITLE_LEN . " characters.";
    } elseif (mb_strlen($description) > MAX_DESCRIPTION_LEN) {
        $error = "The description must be at most " . MAX_DESCRIPTION_LEN . " characters.";
    } else {
        $imagePath = $item["image_path"];
        $oldImage = null;
        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE) {
            [$newImage, $uploadError] = saveUploadedImage($_FILES["item_image"], "images/uploads", 2 * 1024 * 1024);
            if ($uploadError) {
                $error = $uploadError;
            } else {
                $oldImage = $imagePath;      // deleted only after the database update worked
                $imagePath = $newImage;
            }
        }
        if ($error === "") {
            $stmt = $pdo->prepare(
                "UPDATE items SET title=?, description=?, category=?, item_type=?, location=?, status=?, image_path=? WHERE id=? AND user_id=?"
            );
            $stmt->execute([$title, $description, $category, $type, $location, $status, $imagePath, $id, $_SESSION["user_id"]]);
            if ($oldImage) deleteImageFile($oldImage);
            setFlash("success", "Report updated successfully!");
            header("Location: details.php?id=" . $id);
            exit;
        }
    }
    // keep what the user typed if there was an error
    $item = array_merge($item, [
        "title" => $title, "description" => $description, "category" => $category,
        "item_type" => $type, "location" => $location, "status" => $status
    ]);
}
$pageTitle = "Edit Report";
$extraScripts = ["items"];
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">UPDATE DETAILS</p>
    <h1>Edit your report</h1>
</section>
<div class="form-card">
    <?php if ($error): ?><div class="error" role="alert"><?= clean($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" id="reportForm" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">

        <label for="itemType">Report type</label>
        <select id="itemType" name="item_type" required data-label="Report type">
            <option value="lost" <?= $item["item_type"] === "lost" ? "selected" : "" ?>>Lost</option>
            <option value="found" <?= $item["item_type"] === "found" ? "selected" : "" ?>>Found</option>
        </select>

        <label for="itemStatus">Status</label>
        <select id="itemStatus" name="status" required data-label="Status">
            <option value="active" <?= $item["status"] === "active" ? "selected" : "" ?>>Active</option>
            <option value="returned" <?= $item["status"] === "returned" ? "selected" : "" ?>>Returned</option>
        </select>

        <label for="itemTitle">Item title</label>
        <input id="itemTitle" name="title" maxlength="150" required data-label="Item title" value="<?= clean($item["title"]) ?>">

        <label for="itemDescription">Description</label>
        <textarea id="itemDescription" name="description" rows="5" maxlength="2000" required data-counter data-label="Description"><?= clean($item["description"]) ?></textarea>

        <label for="itemCategory">Category</label>
        <select id="itemCategory" name="category" required data-label="Category">
            <?php foreach (ITEM_CATEGORIES as $c): ?>
                <option value="<?= clean($c) ?>" <?= $item["category"] === $c ? "selected" : "" ?>><?= clean($c) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="itemLocation">Location</label>
        <input id="itemLocation" name="location" maxlength="150" required data-label="Location" value="<?= clean($item["location"]) ?>">

        <label for="itemImage">Replace photo (optional, max 2 MB)</label>
        <input type="file" id="itemImage" name="item_image" accept="image/jpeg,image/png,image/webp" data-max-size="2097152" data-preview="#imagePreview" data-label="Photo">
        <img id="imagePreview" class="image-preview <?= $item["image_path"] ? "" : "is-hidden" ?>" alt="Photo preview" <?= $item["image_path"] ? 'src="' . clean($item["image_path"]) . '"' : "" ?>>

        <button class="btn" type="submit">Save changes</button>
    </form>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>
