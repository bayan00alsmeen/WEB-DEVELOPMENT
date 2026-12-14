<?php
$host = "localhost";
$dbname = "items_db";
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password);
$conn->set_charset("utf8mb4");

$conn->query("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);

$createTableSql = "CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    item_order INT NOT NULL,
    image_path VARCHAR(255) NOT NULL
)";
$conn->query($createTableSql);

if (!is_dir("uploads")) {
    mkdir("uploads");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $item_name  = $_POST["item_name"];
    $age        = $_POST["age"];
    $item_order = $_POST["item_order"];

    $image_name  = $_FILES["image"]["name"];
    $tmp_name    = $_FILES["image"]["tmp_name"];
    $target_path = "uploads/" . time() . "_" . $image_name;

    if ($item_name != "" && move_uploaded_file($tmp_name, $target_path)) {
        $insertSql = "INSERT INTO items (item_name, age, item_order, image_path) 
                      VALUES ('$item_name', $age, $item_order, '$target_path')";
        
        if ($conn->query($insertSql)) {
            header("Location: " . $_SERVER["PHP_SELF"]);
            exit;
        }
    }
}

$sql = "SELECT id, item_name, age, item_order, image_path FROM items ORDER BY item_order ASC";
$result = $conn->query($sql);
$items = $result->fetch_all(MYSQLI_ASSOC);
$count = count($items);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة وعرض العناصر</title>
    <style>
        body {
            font-family: Tahoma, Arial, sans-serif;
            background-color: #f5f7fa;
            margin: 30px;
        }
        .form-box {
            width: 400px;
            margin: 0 auto 30px auto;
            background: #ffffff;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        .form-box h3 {
            margin-top: 0;
            text-align: center;
            color: #2c3e50;
        }
        .form-box input {
            width: 100%;
            padding: 8px;
            margin: 8px 0 15px 0;
            box-sizing: border-box;
            border: 1px solid #bbb;
            border-radius: 4px;
        }
        .form-box button {
            width: 100%;
            padding: 10px;
            background-color: #2c3e50;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .form-box button:hover {
            background-color: #1a252f;
        }
        .cards-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }
        .card {
            width: 230px;
            background: #ffffff;
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
        }
        .card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 10px;
        }
        .card h4 {
            margin: 8px 0;
            color: #2c3e50;
        }
        .card p {
            margin: 5px 0;
            color: #555;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <div class="form-box">
        <h3>إضافة عنصر جديد</h3>
        <form method="POST" action="" enctype="multipart/form-data">
            <label>الاسم:</label>
            <input type="text" name="item_name" placeholder="أدخل الاسم" required>

            <label>العمر:</label>
            <input type="number" name="age" placeholder="أدخل العمر" required>

            <label>الترتيب:</label>
            <input type="number" name="item_order" placeholder="أدخل رقم الترتيب" required>

            <label>اختر صورة:</label>
            <input type="file" name="image" accept="image/*" required>

            <button type="submit">إضافة</button>
        </form>
    </div>

    <div class="cards-container">
        <?php 
        if ($count > 0) {
            for ($i = 0; $i < $count; $i++) {
                $name  = $items[$i]["item_name"];
                $age   = $items[$i]["age"];
                $order = $items[$i]["item_order"];
                $img   = $items[$i]["image_path"];
        ?>
                <div class="card">
                    <img src="<?php echo $img; ?>" alt="صورة العنصر">
                    <h4><?php echo $name; ?></h4>
                    <p><strong>العمر:</strong> <?php echo $age; ?></p>
                    <p><strong>الترتيب:</strong> <?php echo $order; ?></p>
                </div>
        <?php 
            }
        } else {
            echo "<p>لا توجد عناصر مضافة حالياً.</p>";
        }
        ?>
    </div>

</body>
</html>