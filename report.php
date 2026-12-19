<?php
// report.php - create a new lost/found report (with an optional photo)
require_once __DIR__ . "/php/functions.php";
requireLogin();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $title = cleanSingleLine($_POST["title"] ?? "");
    $description = cleanMultiLine($_POST["description"] ?? "");
    $category = $_POST["category"] ?? "";
    $type = $_POST["item_type"] ?? "";
    $location = cleanSingleLine($_POST["location"] ?? "");

    if (
        $title === "" || $description === "" || $location === "" ||
        !in_array($category, ITEM_CATEGORIES, true) ||
        !in_array($type, ["lost", "found"], true)
    ) {
        $error = "Please complete all fields correctly.";
    } elseif (mb_strlen($title) > MAX_TITLE_LEN || mb_strlen($location) > MAX_LOCATION_LEN) {
        $error = "Title and location must be at most " . MAX_TITLE_LEN . " characters.";
    } elseif (mb_strlen($description) > MAX_DESCRIPTION_LEN) {
        $error = "The description must be at most " . MAX_DESCRIPTION_LEN . " characters.";
    } else {
        $imagePath = null;
        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE) {
            [$imagePath, $error] = saveUploadedImage($_FILES["item_image"], "images/uploads", 2 * 1024 * 1024);
            $error = $error ?? "";
        }
        if ($error === "") {
            $stmt = $pdo->prepare(
                "INSERT INTO items (user_id, title, description, category, item_type, location, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$_SESSION["user_id"], $title, $description, $category, $type, $location, $imagePath]);
            setFlash("success", "Your report was published.");
            header("Location: details.php?id=" . $pdo->lastInsertId());
            exit;
        }
    }
}
$pageTitle = "Report an Item";
$extraScripts = ["items"];
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">MAKE A REPORT</p>
    <h1>Report a lost or found item</h1>
    <p>Give enough details to help the owner recognize the item.</p>
</section>
<div class="form-card">
    <?php if ($error): ?><div class="error" role="alert"><?= clean($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" id="reportForm" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">

        <label for="itemType">Report type</label>
        <select id="itemType" name="item_type" required data-label="Report type">
            <option value="">Choose type</option>
            <option value="lost" <?= ($_POST["item_type"] ?? "") === "lost" ? "selected" : "" ?>>I lost something</option>
            <option value="found" <?= ($_POST["item_type"] ?? "") === "found" ? "selected" : "" ?>>I found something</option>
        </select>

        <label for="itemTitle">Item title</label>
        <input id="itemTitle" name="title" maxlength="150" required data-label="Item title" placeholder="Example: Black wallet" value="<?= clean($_POST["title"] ?? "") ?>">

        <label for="itemDescription">Description</label>
        <textarea id="itemDescription" name="description" rows="5" maxlength="2000" required data-counter data-label="Description" placeholder="Describe the item..."><?= clean($_POST["description"] ?? "") ?></textarea>

        <label for="itemCategory">Category</label>
        <select id="itemCategory" name="category" required data-label="Category">
            <option value="">Choose category</option>
            <?php foreach (ITEM_CATEGORIES as $c): ?>
                <option value="<?= clean($c) ?>" <?= ($_POST["category"] ?? "") === $c ? "selected" : "" ?>><?= clean($c) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="itemLocation">Location</label>
        <input id="itemLocation" name="location" maxlength="150" required data-label="Location" placeholder="Where was it lost or found?" value="<?= clean($_POST["location"] ?? "") ?>">

        <label for="itemImage">Photo (optional, maximum 2 MB)</label>
        <input type="file" id="itemImage" name="item_image" accept="image/jpeg,image/png,image/webp" data-max-size="2097152" data-preview="#imagePreview" data-label="Photo">
        <img id="imagePreview" class="image-preview is-hidden" alt="Selected photo preview">

        <button class="btn" type="submit">Publish report</button>
    </form>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>
