<?php
require_once 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $name = trim($_POST['name'] ?? '');
    $status = $_POST['status'] ?? '';

    if (empty($name) || !in_array($status, ['ناجح', 'راسب'])) {
        $error = "يرجى إدخال اسم الطالب واختيار الحالة بشكل صحيح.";
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "يرجى اختيار صورة صالحة للطالب.";
    } else {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            $error = "صيغة الصورة غير مدعومة. الصيغ المسموحة: JPG, PNG, WEBP, GIF.";
        } else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_filename = uniqid('student_', true) . '.' . $ext;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $stmt = $conn->prepare("INSERT INTO students (name, status, image) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $status, $target_path);
                $stmt->execute();
                $stmt->close();

                header("Location: index.php");
                exit;
            } else {
                $error = "حدث خطأ أثناء رفع الصورة.";
            }
        }
    }
}

$result = $conn->query("SELECT * FROM students ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة بيانات الطلاب</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="wrapper">
        <section class="form-container">
            <h2>إضافة طالب جديد</h2>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form action="index.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="image">صورة الطالب</label>
                    <input type="file" id="image" name="image" accept="image/*" required>
                </div>

                <div class="form-group">
                    <label for="name">اسم الطالب</label>
                    <input type="text" id="name" name="name" placeholder="أدخل اسم الطالب الثلاثي..." required>
                </div>

                <div class="form-group">
                    <label for="status">حالة الطالب</label>
                    <select id="status" name="status" required>
                        <option value="" disabled selected>اختر الحالة...</option>
                        <option value="ناجح">ناجح</option>
                        <option value="راسب">راسب</option>
                    </select>
                </div>

                <button type="submit" name="add_student" class="btn-add">إضافة</button>
            </form>
        </section>

        <section class="students-section">
            <h3>قائمة الطلاب المسجلين (<?= $result->num_rows ?>)</h3>

            <?php if ($result->num_rows > 0): ?>
                <div class="cards-grid">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="student-card">
                            <div class="card-img">
                                <img src="<?= htmlspecialchars($row['image'], ENT_QUOTES, 'UTF-8') ?>" 
                                     alt="<?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="card-body">
                                <h4><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                <span class="badge <?= $row['status'] === 'ناجح' ? 'pass' : 'fail' ?>">
                                    <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="empty-msg">لا يوجد طلاب مضافون حالياً. قم بإضافة أول طالب من النموذج أعلاه.</p>
            <?php endif; ?>
        </section>
    </div>

</body>
</html>