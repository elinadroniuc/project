<?php
include 'config.php';

$message = '';
$errors = [];

$action = $_GET['action'] ?? '';
$toy_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$search_category = isset($_GET['search_category']) ? intval($_GET['search_category']) : '';
$search_brand = isset($_GET['search_brand']) ? intval($_GET['search_brand']) : '';
$search_name = isset($_GET['search_name']) ? trim($_GET['search_name']) : '';
$search_min_price = isset($_GET['search_min_price']) ? floatval($_GET['search_min_price']) : '';
$search_max_price = isset($_GET['search_max_price']) ? floatval($_GET['search_max_price']) : '';

$toy_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    
    $name = trim($_POST['name'] ?? '');
    $size = floatval($_POST['size'] ?? 0);
    $material = trim($_POST['material'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $image = trim($_POST['image'] ?? '');
    $category = intval($_POST['category'] ?? 0);
    $brand = intval($_POST['brand'] ?? 0);
    $id = intval($_POST['id'] ?? 0);

    if ($name === '') $errors[] = 'Название обязательно';
    if ($size <= 0) $errors[] = 'Размер должен быть больше 0';
    if ($material === '') $errors[] = 'Материал обязателен';
    if ($price <= 0) $errors[] = 'Цена должна быть больше 0';
    if ($image === '') $errors[] = 'Название изображения обязательно';
    if ($category <= 0) $errors[] = 'Выберите категорию';
    if ($brand <= 0) $errors[] = 'Выберите бренд';

    if (!$errors) {
        if ($id > 0) {
            $stmt = $conn->prepare("
                UPDATE toys SET
                    name=?, size=?, material=?, price=?, image=?, category_id=?, brand_id=?
                WHERE id=?
            ");
            $stmt->bind_param("sdsdsiii", $name, $size, $material, $price, $image, $category, $brand, $id);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Игрушка обновлена']);
        } else {
            $stmt = $conn->prepare("
                INSERT INTO toys (name, size, material, price, image, category_id, brand_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sdsdsii", $name, $size, $material, $price, $image, $category, $brand);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Игрушка добавлена']);
        }
    } else {
        echo json_encode(['success' => false, 'errors' => $errors]);
    }
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM toys WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = 'Игрушка удалена';
}

if (isset($_GET['get_toy']) && $_GET['get_toy'] > 0) {
    $id = intval($_GET['get_toy']);
    $stmt = $conn->prepare("SELECT * FROM toys WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $toy_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    echo json_encode($toy_data);
    exit;
}

$categories = [];
$res = $conn->query("SELECT id, title FROM categories ORDER BY title");
while ($row = $res->fetch_assoc()) $categories[] = $row;

$brands = [];
$res = $conn->query("SELECT id, name FROM brands ORDER BY name");
while ($row = $res->fetch_assoc()) $brands[] = $row;

$sql = "
    SELECT
        toys.id,
        toys.name,
        toys.size,
        toys.material,
        toys.price,
        toys.image,
        categories.title AS category,
        brands.name AS brand
    FROM toys
    JOIN categories ON toys.category_id = categories.id
    JOIN brands ON toys.brand_id = brands.id
    WHERE 1=1
";

$where_parts = [];
$params = [];
$types = '';

if ($search_category !== '' && $search_category > 0) {
    $where_parts[] = ' AND toys.category_id = ?';
    $params[] = $search_category;
    $types .= 'i';
}
if ($search_brand !== '' && $search_brand > 0) {
    $where_parts[] = ' AND toys.brand_id = ?';
    $params[] = $search_brand;
    $types .= 'i';
}
if ($search_name !== '') {
    $where_parts[] = ' AND toys.name LIKE ?';
    $params[] = '%' . $search_name . '%';
    $types .= 's';
}
if ($search_min_price !== '' && $search_min_price > 0) {
    $where_parts[] = ' AND toys.price >= ?';
    $params[] = $search_min_price;
    $types .= 'd';
}
if ($search_max_price !== '' && $search_max_price > 0) {
    $where_parts[] = ' AND toys.price <= ?';
    $params[] = $search_max_price;
    $types .= 'd';
}

$sql .= implode('', $where_parts);
$sql .= ' ORDER BY toys.name';

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result_toys = $stmt->get_result();

$avg_prices = $conn->query("
    SELECT categories.title, ROUND(AVG(toys.price),2) AS avg_price
    FROM toys
    JOIN categories ON toys.category_id = categories.id
    GROUP BY categories.id
    ORDER BY categories.title
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Toy Store Admin</title>
<style>
* { box-sizing: border-box; }
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
.container { max-width: 1400px; margin: 0 auto; }
h2 { color: #fff; text-align: center; margin-bottom: 30px; font-size: 2.5em; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
h3 { color: #333; margin-top: 30px; }

.message-success { padding: 15px; background: #d4edda; color: #155724; margin: 15px 0; border-radius: 8px; border-left: 4px solid #28a745; }
.message-error { padding: 15px; background: #f8d7da; color: #721c24; margin: 15px 0; border-radius: 8px; border-left: 4px solid #dc3545; }

.search-container { background: #fff; padding: 25px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
.search-container h3 { margin-top: 0; color: #667eea; }
.filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
.filter-group { display: flex; flex-direction: column; }
.filter-group label { margin-bottom: 5px; font-weight: 600; color: #555; font-size: 0.9em; }
.filter-group input, .filter-group select { padding: 10px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 1em; transition: all 0.3s; }
.filter-group input:focus, .filter-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
.filter-actions { display: flex; gap: 10px; justify-content: flex-end; }
.btn { padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-size: 1em; font-weight: 600; transition: all 0.3s; text-decoration: none; display: inline-block; }
.btn-primary { background: #667eea; color: #fff; }
.btn-primary:hover { background: #5568d3; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
.btn-secondary { background: #6c757d; color: #fff; }
.btn-secondary:hover { background: #5a6268; }
.btn-success { background: #28a745; color: #fff; }
.btn-success:hover { background: #218838; }
.btn-add { background: #28a745; color: #fff; margin-bottom: 20px; }
.btn-add:hover { background: #218838; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4); }

.table-container { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
table { width: 100%; border-collapse: collapse; }
th { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: left; font-weight: 600; }
td { padding: 15px; border-bottom: 1px solid #f0f0f0; }
tr:hover { background: #f8f9ff; }
tr:last-child td { border-bottom: none; }
img { border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.actions { display: flex; gap: 10px; }
.action-btn { text-decoration: none; font-size: 1.4em; transition: transform 0.2s; display: inline-block; }
.action-btn:hover { transform: scale(1.3); }

.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); animation: fadeIn 0.3s; overflow-y: auto; }
.modal-content { background: #fff; margin: 30px auto; padding: 0; border-radius: 12px; max-width: 500px; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3); animation: slideDown 0.3s; }
.modal-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 20px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center; }
.modal-header h3 { margin: 0; font-size: 1.3em; }
.close { color: white; font-size: 28px; font-weight: bold; cursor: pointer; line-height: 1; transition: transform 0.2s; }
.close:hover { transform: rotate(90deg); }
.modal-body { padding: 20px; max-height: calc(90vh - 180px); overflow-y: auto; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; font-size: 0.9em; }
.form-group input, .form-group select { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 0.95em; transition: all 0.3s; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
.modal-footer { padding: 15px 20px; background: #f8f9fa; border-radius: 0 0 12px 12px; display: flex; justify-content: flex-end; gap: 10px; }

.stats-container { background: #fff; padding: 25px; border-radius: 12px; margin-top: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
.stats-list { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
.stats-list li { padding: 15px; background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%); border-radius: 8px; border-left: 4px solid #667eea; display: flex; justify-content: space-between; align-items: center; font-weight: 500; }
.stats-list li span { color: #667eea; font-size: 1.2em; font-weight: 700; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

@media (max-width: 768px) {
    .filter-grid { grid-template-columns: 1fr; }
    table { font-size: 0.9em; }
    th, td { padding: 10px; }
}
</style>
</head>
<body>

<div class="container">
    <h2>🎮 Toy Store Admin</h2>

    <?php if ($message): ?>
    <div class="message-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="search-container">
        <h3>🔍 Фильтры</h3>
        <form method="GET" id="filterForm">
            <input type="hidden" name="page" value="toys">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>Название</label>
                    <input type="text" name="search_name" value="<?= htmlspecialchars($search_name) ?>" placeholder="Поиск по названию">
                </div>
                <div class="filter-group">
                    <label>Категория</label>
                    <select name="search_category">
                        <option value="">Все категории</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($search_category == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Бренд</label>
                    <select name="search_brand">
                        <option value="">Все бренды</option>
                        <?php foreach ($brands as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ($search_brand == $b['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Мин. цена</label>
                    <input type="number" name="search_min_price" step="0.01" value="<?= $search_min_price ?>" placeholder="От">
                </div>
                <div class="filter-group">
                    <label>Макс. цена</label>
                    <input type="number" name="search_max_price" step="0.01" value="<?= $search_max_price ?>" placeholder="До">
                </div>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="index.php?page=toys" class="btn btn-secondary">Сбросить</a>
            </div>
        </form>
    </div>

    <button onclick="openModal()" class="btn btn-add">➕ Добавить игрушку</button>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Фото</th>
                    <th>Название</th>
                    <th>Размер</th>
                    <th>Материал</th>
                    <th>Цена</th>
                    <th>Категория</th>
                    <th>Бренд</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_toys->fetch_assoc()): ?>
                <tr>
                    <td><img src="photos/<?= htmlspecialchars($row['image']) ?>" width="80" alt="" onerror="this.src='photos/no-image.jpg'"></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= $row['size'] ?></td>
                    <td><?= htmlspecialchars($row['material']) ?></td>
                    <td><strong><?= number_format($row['price'], 2) ?></strong></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td><?= htmlspecialchars($row['brand']) ?></td>
                    <td>
                        <div class="actions">
                            <a href="#" onclick="editToy(<?= $row['id'] ?>); return false;" class="action-btn" title="Редактировать">✏️</a>
                            <a href="index.php?page=toys&delete=<?= $row['id'] ?>" onclick="return confirm('Удалить игрушку?')" class="action-btn" title="Удалить">🗑️</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="stats-container">
        <h3>📊 Средняя цена по категориям</h3>
        <ul class="stats-list">
            <?php while ($row = $avg_prices->fetch_assoc()): ?>
            <li>
                <?= htmlspecialchars($row['title']) ?>
                <span><?= number_format($row['avg_price'], 2) ?></span>
            </li>
            <?php endwhile; ?>
        </ul>
    </div>
</div>

<div id="toyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Добавить игрушку</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="toyForm">
                <input type="hidden" id="toy_id" name="id" value="0">
                <input type="hidden" name="ajax" value="1">
                
                <div class="form-group">
                    <label>Название *</label>
                    <input type="text" id="toy_name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>Размер *</label>
                    <input type="number" id="toy_size" name="size" step="0.1" required>
                </div>
                
                <div class="form-group">
                    <label>Материал *</label>
                    <input type="text" id="toy_material" name="material" required>
                </div>
                
                <div class="form-group">
                    <label>Цена *</label>
                    <input type="number" id="toy_price" name="price" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label>Название файла изображения *</label>
                    <input type="text" id="toy_image" name="image" required placeholder="example.jpg">
                </div>
                
                <div class="form-group">
                    <label>Категория *</label>
                    <select id="toy_category" name="category" required>
                        <option value="">-- Выберите --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Бренд *</label>
                    <select id="toy_brand" name="brand" required>
                        <option value="">-- Выберите --</option>
                        <?php foreach ($brands as $br): ?>
                            <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
            <div id="formErrors" class="message-error" style="display:none;"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-success" onclick="saveToy()">💾 Сохранить</button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Отмена</button>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('toyModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Добавить игрушку';
    document.getElementById('toyForm').reset();
    document.getElementById('toy_id').value = '0';
    document.getElementById('formErrors').style.display = 'none';
}

function editToy(id) {
    fetch('index.php?page=toys&get_toy=' + id)
        .then(response => response.json())
        .then(data => {
            document.getElementById('toyModal').style.display = 'block';
            document.getElementById('modalTitle').textContent = 'Редактировать игрушку';
            document.getElementById('toy_id').value = data.id;
            document.getElementById('toy_name').value = data.name;
            document.getElementById('toy_size').value = data.size;
            document.getElementById('toy_material').value = data.material;
            document.getElementById('toy_price').value = data.price;
            document.getElementById('toy_image').value = data.image;
            document.getElementById('toy_category').value = data.category_id;
            document.getElementById('toy_brand').value = data.brand_id;
            document.getElementById('formErrors').style.display = 'none';
        });
}

function closeModal() {
    document.getElementById('toyModal').style.display = 'none';
}

function saveToy() {
    const formData = new FormData(document.getElementById('toyForm'));
    
    fetch('index.php?page=toys', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal();
            location.reload();
        } else {
            const errorsDiv = document.getElementById('formErrors');
            errorsDiv.innerHTML = data.errors.map(e => '<div>' + e + '</div>').join('');
            errorsDiv.style.display = 'block';
        }
    });
}

window.onclick = function(event) {
    const modal = document.getElementById('toyModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

</body>
</html>