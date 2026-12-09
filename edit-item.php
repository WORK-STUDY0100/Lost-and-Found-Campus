<?php
require_once __DIR__ . "/php/functions.php";
requireLogin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: profile.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION["user_id"]]);
$item = $stmt->fetch();
if (!$item) {
    setFlash("error", "You cannot edit this report.");
    header("Location: profile.php");
    exit;
}

$error = "";
$categories = ["Electronics", "Books", "Accessories", "Clothing", "Keys", "Other"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = $_POST["category"] ?? "";
    $type = $_POST["item_type"] ?? "";
    $location = trim($_POST["location"] ?? "");
    $status = $_POST["status"] ?? "active";

    if (
        $title === "" || $description === "" || $location === "" ||
        !in_array($category, $categories, true) ||
        !in_array($type, ["lost", "found"], true) ||
        !in_array($status, ["active", "returned"], true)
    ) {
        $error = "Please complete all fields correctly.";
    } else {
        $imagePath = $item["image_path"];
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
                    if ($imagePath && is_file(__DIR__ . "/" . $imagePath)) unlink(__DIR__ . "/" . $imagePath);
                    $imagePath = "images/uploads/" . $fileName;
                }
            }
        }
        if ($error === "") {
            $stmt = $pdo->prepare(
                "UPDATE items SET title=?, description=?, category=?, item_type=?, location=?, status=?, image_path=? WHERE id=? AND user_id=?"
            );
            $stmt->execute([$title, $description, $category, $type, $location, $status, $imagePath, $id, $_SESSION["user_id"]]);
            setFlash("success", "Report updated successfully!");
            header("Location: details.php?id=" . $id);
            exit;
        }
    }
}
$pageTitle = "Edit Report";
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">UPDATE DETAILS</p>
    <h1>Edit your report</h1>
</section>
<div class="form-card">
    <?php if ($error): ?><div class="error"><?= clean($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" id="reportForm">
        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
        <label>Report type</label>
        <select name="item_type" required>
            <option value="lost" <?= $item["item_type"] === "lost" ? "selected" : "" ?>>Lost</option>
            <option value="found" <?= $item["item_type"] === "found" ? "selected" : "" ?>>Found</option>
        </select>
        <label>Status</label>
        <select name="status" required>
            <option value="active" <?= $item["status"] === "active" ? "selected" : "" ?>>Active</option>
            <option value="returned" <?= $item["status"] === "returned" ? "selected" : "" ?>>Returned</option>
        </select>
        <label>Item title</label><input name="title" maxlength="150" required value="<?= clean($item["title"]) ?>">
        <label>Description</label><textarea name="description" rows="5" required><?= clean($item["description"]) ?></textarea>
        <label>Category</label>
        <select name="category" required>
            <?php foreach ($categories as $c): ?><option value="<?= clean($c) ?>" <?= $item["category"] === $c ? "selected" : "" ?>><?= clean($c) ?></option><?php endforeach; ?>
        </select>
        <label>Location</label><input name="location" maxlength="150" required value="<?= clean($item["location"]) ?>">
        <label>Replace Photo (optional, max 2 MB)</label><input type="file" name="item_image" accept="image/jpeg,image/png,image/webp">
        <button class="btn" type="submit">Save changes</button>
    </form>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>