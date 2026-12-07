<?php
require __DIR__ . '/config.php';
require_login();

$q      = trim($_GET['q'] ?? '');
$type   = in_array($_GET['type'] ?? '', ['student', 'teacher'], true) ? $_GET['type'] : '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 10;

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(first_name LIKE :q1 OR last_name LIKE :q2 OR id_number LIKE :q3 OR email LIKE :q4 OR department LIKE :q5)';
    foreach (['q1','q2','q3','q4','q5'] as $k) { $params[$k] = "%$q%"; }
}
if ($type !== '') {
    $where[] = 'type = :type';
    $params['type'] = $type;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pdo = db();
$cnt = $pdo->prepare("SELECT COUNT(*) FROM people $sqlWhere");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);

$st = $pdo->prepare("SELECT * FROM people $sqlWhere ORDER BY last_name, first_name LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) { $st->bindValue(":$k", $v); }
$st->bindValue(':lim', $per, PDO::PARAM_INT);
$st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

$stats = $pdo->query("SELECT
    SUM(type='student') AS students,
    SUM(type='teacher') AS teachers,
    SUM(status='active') AS active
    FROM people")->fetch();

function link_with(array $over): string {
    return '?' . http_build_query(array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== null));
}

page_header('Records');
?>
<div class="stats">
  <div><b><?= (int)$stats['students'] ?></b><span>Students</span></div>
  <div><b><?= (int)$stats['teachers'] ?></b><span>Teachers</span></div>
  <div><b><?= (int)$stats['active'] ?></b><span>Active</span></div>
</div>

<div class="card">
  <div class="bar">
    <form method="get" class="search">
      <input name="q" value="<?= e($q) ?>" placeholder="Search name, ID, email, department…">
      <select name="type">
        <option value="">All types</option>
        <option value="student"  <?= $type === 'student' ? 'selected' : '' ?>>Students</option>
        <option value="teacher" <?= $type === 'teacher' ? 'selected' : '' ?>>Teachers</option>
      </select>
      <button class="btn" type="submit">Search</button>
    </form>
    <a class="btn primary" href="form.php">+ Add record</a>
  </div>

  <?php if (!$rows): ?>
    <p class="hint">No records found.</p>
  <?php else: ?>
  <div class="scroll">
  <table>
    <thead><tr>
      <th>ID No.</th><th>Name</th><th>Type</th><th>Department</th><th>Course / Subject</th><th>Status</th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id_number']) ?></td>
        <td><?= e($r['last_name'] . ', ' . $r['first_name']) ?><br><small><?= e($r['email']) ?></small></td>
        <td><span class="tag <?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
        <td><?= e($r['department']) ?></td>
        <td><?= e($r['role_or_course']) ?></td>
        <td><span class="tag <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td class="actions">
          <a href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" action="delete.php" onsubmit="return confirm('Delete this record permanently?');">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="linkbtn" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>

  <div class="pager">
    <span><?= $total ?> record<?= $total === 1 ? '' : 's' ?></span>
    <span>
      <?php if ($page > 1): ?><a href="<?= e(link_with(['page' => $page - 1])) ?>">‹ Prev</a><?php endif; ?>
      Page <?= $page ?> of <?= $pages ?>
      <?php if ($page < $pages): ?><a href="<?= e(link_with(['page' => $page + 1])) ?>">Next ›</a><?php endif; ?>
    </span>
  </div>
  <?php endif; ?>
</div>
<?php page_footer();
