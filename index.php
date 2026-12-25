<?php
require __DIR__ . '/../includes/app.php';
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', get('month')) ? get('month') : date('Y-m');
$cat = (int)get('category');
$start = "$month-01";

$where = "e.user_id = ? AND e.expense_date >= ? AND e.expense_date < CAST(? AS date) + INTERVAL '1 month'";
$args = [uid(), $start, $start];
if ($cat) { $where .= ' AND e.category_id = ?'; $args[] = $cat; }

$rows = query("SELECT e.*, c.name AS category, m.name AS payer FROM expenses e
    JOIN categories c ON c.id = e.category_id LEFT JOIN members m ON m.id = e.paid_by_member_id
    WHERE $where ORDER BY e.expense_date DESC, e.id DESC", $args)->fetchAll();
$summary = query("SELECT c.name, SUM(" . MY_SHARE . ") AS total FROM expenses e
    JOIN categories c ON c.id = e.category_id WHERE $where GROUP BY c.name ORDER BY total DESC", $args)->fetchAll();
$week = query('SELECT COALESCE(SUM(' . MY_SHARE . '), 0) FROM expenses e WHERE e.user_id = ? AND e.expense_date BETWEEN ? AND ?',
    [uid(), date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))])->fetchColumn();
$addedToday = query('SELECT COUNT(*) FROM expenses WHERE user_id = ? AND expense_date = ?', [uid(), date('Y-m-d')])->fetchColumn();
$due = query('SELECT title, amount, due_date FROM planned_payments
    WHERE user_id = ? AND is_active AND due_date - remind_days_before <= CAST(? AS date) ORDER BY due_date', [uid(), date('Y-m-d')])->fetchAll();

require __DIR__ . '/../includes/header.php';
if (!$addedToday): ?>
<div class="alert alert-info">No expense added for today. <a href="add.php">Add one</a></div>
<?php endif; foreach ($due as $d): ?>
<div class="alert alert-warning">Payment reminder: <?= h($d['title']) ?>, <?= money($d['amount']) ?>, due <?= h($d['due_date']) ?>. <a href="planned.php">View</a></div>
<?php endforeach; ?>

<form class="row g-2 mb-3">
  <div class="col-auto"><input type="month" name="month" class="form-control" value="<?= h($month) ?>"></div>
  <div class="col-auto"><select name="category" class="form-select"><option value="">All categories</option><?php options(categories(), $cat) ?></select></div>
  <div class="col-auto"><button class="btn btn-success">Filter</button></div>
</form>

<div class="row g-3 mb-3">
  <div class="col-sm-6"><div class="card card-body">This week (all categories)<h3><?= money($week) ?></h3></div></div>
  <div class="col-sm-6"><div class="card card-body">Selected month and category<h3><?= money(array_sum(array_column($summary, 'total'))) ?></h3></div></div>
</div>

<h5>By category</h5>
<ul class="list-group mb-4">
<?php foreach ($summary as $s): ?>
  <li class="list-group-item d-flex justify-content-between"><?= h($s['name']) ?><span><?= money($s['total']) ?></span></li>
<?php endforeach; ?>
</ul>

<h5>Transactions</h5>
<div class="table-responsive"><table class="table table-striped bg-white">
<tr><th>Date</th><th>Category</th><th>Description</th><th>Method</th><th>Paid by</th><th>Amount</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= h($r['expense_date']) ?></td><td><?= h($r['category']) ?></td><td><?= h($r['description']) ?></td>
  <td><?= h(ucfirst($r['payment_method'])) ?></td><td><?= h($r['payer'] ?? 'You') ?></td><td><?= money($r['amount']) ?></td>
  <td class="text-nowrap">
    <a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
    <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Delete this expense?')">
      <?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button class="btn btn-sm btn-outline-danger">Delete</button>
    </form>
  </td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7">No expenses found.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/../includes/footer.php';
