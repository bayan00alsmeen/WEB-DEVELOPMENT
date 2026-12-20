<?php
session_start();
$pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
$pdo->exec("CREATE DATABASE IF NOT EXISTS shop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE shop_db");
$pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) UNIQUE, password VARCHAR(100), role VARCHAR(20))");
$pdo->exec("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), price DECIMAL(10,2), discount DECIMAL(10,2), remaining DECIMAL(10,2), img VARCHAR(255))");
if (!$pdo->query("SELECT id FROM users WHERE username='admin'")->fetch()) {
    $pdo->exec("INSERT INTO users (username, password, role) VALUES ('admin', '1234', 'admin')");
}

$self = basename($_SERVER["PHP_SELF"]);
if (isset($_GET["logout"])) {
    session_unset();
    session_destroy();
    header("Location: $self");
    exit;
}

$msg = "";
if (isset($_POST["login"])) {
    $u = $_POST["username"];
    $p = $_POST["password"];
    $row = $pdo->query("SELECT * FROM users WHERE username='$u' AND password='$p'")->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $_SESSION["user"] = $row["username"];
        $_SESSION["role"] = $row["role"];
        header("Location: $self?page=" . ($row["role"] == "admin" ? "dashboard" : "shop"));
        exit;
    }
    $msg = "اسم المستخدم أو كلمة السر غير صحيحة";
}

$is_admin = isset($_SESSION["role"]) && $_SESSION["role"] == "admin";
$page = isset($_SESSION["user"]) ? ($is_admin ? ($_GET["page"] ?? "dashboard") : "shop") : "login";

if ($is_admin) {
    if (isset($_GET["del"])) {
        $pdo->exec("DELETE FROM products WHERE id=" . (int)$_GET["del"]);
        header("Location: $self?page=products");
        exit;
    }
    if (isset($_POST["save_user"])) {
        $u = $_POST["username"];
        $p = $_POST["password"];
        $r = $_POST["role"];
        if ($pdo->query("SELECT id FROM users WHERE username='$u'")->fetch()) {
            $msg = "اسم المستخدم موجود مسبقاً";
        } else {
            $pdo->exec("INSERT INTO users (username, password, role) VALUES ('$u', '$p', '$r')");
            $msg = "تم حفظ المستخدم بنجاح";
        }
    }
    if (isset($_POST["save_product"])) {
        $id = $_POST["id"];
        $n = $_POST["name"];
        $pr = $_POST["price"];
        $d = $_POST["discount"];
        $rem = $_POST["remaining"];
        $img = $_POST["old_img"] ?? "";
        if (!empty($_FILES["img"]["name"])) {
            if (!is_dir("uploads")) mkdir("uploads");
            $img = "uploads/" . time() . "_" . basename($_FILES["img"]["name"]);
            move_uploaded_file($_FILES["img"]["tmp_name"], $img);
        }
        if ($id != "") {
            $pdo->exec("UPDATE products SET name='$n', price='$pr', discount='$d', remaining='$rem', img='$img' WHERE id=" . (int)$id);
        } else {
            $pdo->exec("INSERT INTO products (name, price, discount, remaining, img) VALUES ('$n', '$pr', '$d', '$rem', '$img')");
        }
        header("Location: $self?page=products");
        exit;
    }
}

$edit = ["id" => "", "name" => "", "price" => "", "discount" => "", "remaining" => "", "img" => ""];
if ($is_admin && $page == "edit" && isset($_GET["id"])) {
    $row = $pdo->query("SELECT * FROM products WHERE id=" . (int)$_GET["id"])->fetch(PDO::FETCH_ASSOC);
    if ($row) $edit = $row;
}
$products = in_array($page, ["products", "shop"]) ? $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة المحل</title>
    <style>
        body { background: #f5f7fa; font-family: Arial, sans-serif; margin: 25px; text-align: center; }
        .box { width: 400px; margin: auto; background: #fff; padding: 20px; border: 1px solid #ccc; }
        .box h3 { background: #4472c4; color: #fff; padding: 8px; margin-top: 0; }
        .box input, .box select { width: 92%; padding: 7px; margin: 5px 0; }
        .box label { display: block; text-align: right; color: #c5221f; font-weight: bold; margin-top: 8px; }
        .btn { display: inline-block; padding: 8px 18px; margin: 8px 3px; background: #2c3e50; color: #fff; border: none; text-decoration: none; cursor: pointer; font-weight: bold; }
        .block { display: block; margin: 10px 0; }
        .green { background: #137333; }
        .yellow { background: #ffeb3b; color: #000; border: 1px solid #333; }
        .red { background: #e53935; }
        .grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; margin-top: 15px; }
        .card { width: 230px; background: #fff; border: 1px solid #333; padding: 12px; }
        .card img { width: 130px; height: 130px; object-fit: cover; border: 1px solid #ccc; }
        .field { background: #4472c4; color: #fff; padding: 6px; margin: 4px 0; }
        table { width: 85%; margin: 15px auto; border-collapse: collapse; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background: #2c3e50; color: #fff; }
        td img { width: 70px; height: 70px; object-fit: cover; }
        .msg { color: #c5221f; font-weight: bold; margin-top: 10px; }
    </style>
</head>
<body>

<?php if ($page == "login") { ?>
    <div class="box">
        <h3>تسجيل الدخول</h3>
        <form method="POST">
            <input type="text" name="username" placeholder="اسم المستخدم" required>
            <input type="password" name="password" placeholder="كلمة السر" required>
            <button type="submit" name="login" class="btn">دخول</button>
        </form>
        <?php if ($msg != "") { ?><div class="msg"><?= $msg ?></div><?php } ?>
    </div>

<?php } elseif ($page == "dashboard") { ?>
    <div class="box">
        <h3>لوحة التحكم</h3>
        <p>مرحباً: <strong><?= $_SESSION["user"] ?></strong></p>
        <a class="btn block" href="?page=add">انقر لإضافة منتج</a>
        <a class="btn block" href="?page=users">انقر لإدارة المستخدمين</a>
        <a class="btn block" href="?page=products">انقر لعرض المنتجات</a>
        <a class="btn block red" href="?logout=1">تسجيل خروج</a>
    </div>

<?php } elseif ($page == "add" || $page == "edit") { ?>
    <div class="box">
        <h3><?= $page == "edit" ? "واجهة تعديل المنتجات" : "واجهة إضافة منتج" ?></h3>
        <form method="POST" action="?page=<?= $page ?>" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $edit["id"] ?>">
            <input type="hidden" name="old_img" value="<?= $edit["img"] ?>">
            <label>اسم المنتج</label>
            <input type="text" name="name" value="<?= $edit["name"] ?>" required>
            <label>سعر المنتج</label>
            <input type="number" step="0.01" name="price" value="<?= $edit["price"] ?>" required>
            <label>كوبون الخصم</label>
            <input type="number" step="0.01" name="discount" value="<?= $edit["discount"] ?>" required>
            <label>المبلغ المتبقي</label>
            <input type="number" step="0.01" name="remaining" value="<?= $edit["remaining"] ?>" required>
            <label>صورة المنتج</label>
            <input type="file" name="img" accept="image/*" <?= $page == "edit" ? "" : "required" ?>>
            <button type="submit" name="save_product" class="btn green"><?= $page == "edit" ? "تحديث" : "حفظ" ?></button>
            <a class="btn" href="?page=<?= $page == "edit" ? "products" : "dashboard" ?>">رجوع</a>
        </form>
    </div>

<?php } elseif ($page == "users") { ?>
    <div class="box">
        <h3>إدارة المستخدمين</h3>
        <form method="POST" action="?page=users">
            <label>اسم المستخدم</label>
            <input type="text" name="username" required>
            <label>كلمة السر</label>
            <input type="password" name="password" required>
            <label>نوع الحساب</label>
            <select name="role" size="2" required>
                <option value="admin">admin</option>
                <option value="enduser" selected>enduser</option>
            </select>
            <button type="submit" name="save_user" class="btn green">حفظ</button>
            <a class="btn" href="?page=dashboard">رجوع</a>
        </form>
        <?php if ($msg != "") { ?><div class="msg"><?= $msg ?></div><?php } ?>
    </div>

<?php } elseif ($page == "products") { ?>
    <h2>واجهة المنتجات</h2>
    <a class="btn green" href="?page=add">إضافة منتج</a>
    <a class="btn" href="?page=dashboard">لوحة التحكم</a>
    <div class="grid">
        <?php foreach ($products as $p) { ?>
            <div class="card">
                <img src="<?= $p["img"] ?>" alt="">
                <div class="field">الاسم: <?= $p["name"] ?></div>
                <div class="field">السعر: <?= $p["price"] ?></div>
                <div class="field">الخصم: <?= $p["discount"] ?></div>
                <div class="field">المتبقي: <?= $p["remaining"] ?></div>
                <a class="btn yellow" href="?page=edit&id=<?= $p["id"] ?>">تعديل</a>
                <a class="btn red" href="?del=<?= $p["id"] ?>">حذف</a>
            </div>
        <?php } ?>
        <?php if (!$products) echo "<p>لا توجد منتجات حالياً</p>"; ?>
    </div>

<?php } elseif ($page == "shop") { ?>
    <p>مرحباً: <strong><?= $_SESSION["user"] ?></strong> | <a href="?logout=1">تسجيل خروج</a></p>
    <h2>واجهة عرض منتجات المحل</h2>
    <table>
        <tr>
            <th>اسم المنتج</th>
            <th>سعر المنتج</th>
            <th>كوبون الخصم</th>
            <th>المبلغ المتبقي</th>
            <th>صورة المنتج</th>
        </tr>
        <?php foreach ($products as $p) { ?>
            <tr>
                <td><?= $p["name"] ?></td>
                <td><?= $p["price"] ?></td>
                <td><?= $p["discount"] ?></td>
                <td><?= $p["remaining"] ?></td>
                <td><img src="<?= $p["img"] ?>" alt=""></td>
            </tr>
        <?php } ?>
        <?php if (!$products) echo "<tr><td colspan='5'>لا توجد منتجات حالياً</td></tr>"; ?>
    </table>
<?php } ?>

</body>
</html>