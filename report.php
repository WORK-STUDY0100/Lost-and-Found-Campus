<?php
require_once __DIR__ . "/php/functions.php";
requireLogin();
$error = "";
$categories = ["Electronics", "Books", "Accessories", "Clothing", "Keys", "Other"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = $_POST["category"] ?? "";
    $type = $_POST["item_type"] ?? "";
    $location = trim($_POST["location"] ?? "");

    if (
        $title === "" || $description === "" || $location === "" ||
        !in_array($category, $categories, true) ||
        !in_array($type, ["lost", "found"], true)
    ) {
        $error = "Please complete all fields correctly.";
    } elseif (mb_strlen($title) > 150 || mb_strlen($location) > 150) {
        $error = "Title or location is too long.";
    } else {
        $imagePath = null;
        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES["item_image"];
            $mime = ($file["error"] === UPLOAD_ERR_OK) ? mime_content_type($file["tmp_name"]) : "";
            $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
            if ($file["error"] !== UPLOAD_ERR_OK || !isset($allowed[$mime]) || $file["size"] > 2 * 1024 * 1024) {
                $error = "Upload a JPG, PNG or WEBP image up to 2 MB.";
            } else {
                $folder = __DIR__ . "/images/uploads/";
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
                if (move_uploaded_file($file["tmp_name"], $folder . $fileName)) {
                    $imagePath = "images/uploads/" . $fileName;
                } else {
                    $error = "Could not save the image.";
                }
            }
        }
        if ($error === "") {
            $stmt = $pdo->prepare(
                "INSERT INTO items (user_id, title, description, category, item_type, location, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$_SESSION["user_id"], $title, $description, $category, $type, $location, $imagePath]);
            header("Location: details.php?id=" . $pdo->lastInsertId());
            exit;
        }
    }
}
$pageTitle = "Report an Item";
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">MAKE A REPORT</p>
    <h1>Report a lost or found item</h1>
    <p>Give enough details to help the owner recognize the item.</p>
</section>
<div class="form-card">
    <?php if ($error): ?><div class="error"><?= clean($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" id="reportForm">
        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
        <label>Report type</label>
        <select name="item_type" required>
            <option value="">Choose type</option>
            <option value="lost">I lost something</option>
            <option value="found">I found something</option>
        </select>
        <label>Item title</label><input name="title" maxlength="150" required placeholder="Example: Black wallet">
        <label>Description</label><textarea name="description" rows="5" required placeholder="Describe the item..."></textarea>
        <label>Category</label><select name="category" required>
            <option value="">Choose category</option><?php foreach ($categories as $c): ?><option value="<?= clean($c) ?>"><?= clean($c) ?></option><?php endforeach; ?>
        </select>
        <label>Location</label><input name="location" maxlength="150" required placeholder="Where was it lost or found?">
        <label>Photo (optional, maximum 2 MB)</label><input type="file" name="item_image" accept="image/jpeg,image/png,image/webp">
        <button class="btn" type="submit">Publish report</button>
    </form>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>