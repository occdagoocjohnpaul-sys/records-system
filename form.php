<?php
require __DIR__ . '/config.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$fields = ['type','id_number','first_name','last_name','email','phone','department','role_or_course','date_joined','status','notes'];
$data = array_fill_keys($fields, '');
$data['type'] = 'student';
$data['status'] = 'active';
$errors = [];

if ($id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $st = db()->prepare('SELECT * FROM people WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('Record not found.'); }
    foreach ($fields as $f) { $data[$f] = $row[$f] ?? ''; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) { $data[$f] = trim($_POST[$f] ?? ''); }

    if (!in_array($data['type'], ['student','teacher'], true)) $errors[] = 'Choose a valid type.';
    if (!in_array($data['status'], ['active','inactive'], true)) $errors[] = 'Choose a valid status.';
    if ($data['id_number'] === '') $errors[] = 'ID number is required.';
    if ($data['first_name'] === '') $errors[] = 'First name is required.';
    if ($data['last_name'] === '') $errors[] = 'Last name is required.';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
    if ($data['date_joined'] !== '' && !DateTime::createFromFormat('Y-m-d', $data['date_joined'])) $errors[] = 'Date is not valid.';

    if (!$errors) {
        $vals = [];
        foreach ($fields as $f) { $vals[$f] = $data[$f] === '' ? null : $data[$f]; }
        try {
            if ($id) {
                $sql = 'UPDATE people SET ' . implode(', ', array_map(fn($f) => "$f = :$f", $fields)) . ' WHERE id = :id';
                $vals['id'] = $id;
            } else {
                $sql = 'INSERT INTO people (' . implode(',', $fields) . ') VALUES (' . implode(',', array_map(fn($f) => ":$f", $fields)) . ')';
            }
            db()->prepare($sql)->execute($vals);
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() === '23000' ? 'That ID number already exists.' : 'Database error: ' . $ex->getMessage();
        }
    }
}

page_header($id ? 'Edit record' : 'Add record');
?>
<div class="card">
  <h1><?= $id ? 'Edit record' : 'Add record' ?></h1>
  <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
  <form method="post" class="grid">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

    <label>Type
      <select name="type">
        <option value="student"  <?= $data['type'] === 'student' ? 'selected' : '' ?>>Student</option>
        <option value="teacher" <?= $data['type'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
      </select>
    </label>
    <label>ID number * <input name="id_number" value="<?= e($data['id_number']) ?>" required maxlength="30"></label>
    <label>First name * <input name="first_name" value="<?= e($data['first_name']) ?>" required maxlength="80"></label>
    <label>Last name * <input name="last_name" value="<?= e($data['last_name']) ?>" required maxlength="80"></label>
    <label>Email <input type="email" name="email" value="<?= e($data['email']) ?>" maxlength="150"></label>
    <label>Phone <input name="phone" value="<?= e($data['phone']) ?>" maxlength="40"></label>
    <label>Department <input name="department" value="<?= e($data['department']) ?>" maxlength="100"></label>
    <label>Course / Subject <input name="role_or_course" value="<?= e($data['role_or_course']) ?>" maxlength="100"></label>
    <label>Date joined <input type="date" name="date_joined" value="<?= e($data['date_joined']) ?>"></label>
    <label>Status
      <select name="status">
        <option value="active"   <?= $data['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </label>
    <label class="full">Notes <textarea name="notes" rows="4"><?= e($data['notes']) ?></textarea></label>

    <div class="full">
      <button class="btn primary" type="submit">Save</button>
      <a class="btn" href="index.php">Cancel</a>
    </div>
  </form>
</div>
<?php page_footer();
