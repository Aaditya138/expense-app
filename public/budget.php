<?php
require __DIR__ . '/../includes/app.php';
$month = date('Y-m-01');
$cats = categories();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cat = (int)post('category') ?: null;
    if (valid_amount(post('amount')) && (!$cat || isset($cats[$cat])))
        query('INSERT INTO budgets (user_id, category_id, month, amount) VALUES (?,?,?,?)
               ON CONFLICT (user_id, category_id, month) DO UPDATE SET amount = EXCLUDED.amount', [uid(), $cat, $month, post('amount')]);
    go('budget.php');
}
$rows = query('SELECT b.amount, c.name, (SELECT COALESCE(SUM(' . MY_SHARE . "), 0) FROM expenses e
      WHERE e.user_id = b.user_id AND e.expense_date >= b.month AND e.expense_date < b.month + INTERVAL '1 month'
      AND (b.category_id IS NULL OR e.category_id = b.category_id)) AS spent
    FROM budgets b LEFT JOIN categories c ON c.id = b.category_id WHERE b.month = ? AND b.user_id = ? ORDER BY c.name NULLS FIRST", [$month, uid()])->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h4>Budget for <?= date('F Y') ?></h4>
<form method="post" class="row g-2 mb-4">
  <?= csrf() ?>
  <div class="col-auto"><select name="category" class="form-select"><option value="">Overall</option><?php options($cats, '') ?></select></div>
  <div class="col-auto"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Budget amount" required></div>
  <div class="col-auto"><button class="btn btn-success">Save budget</button></div>
</form>
<?php foreach ($rows as $r): $left = $r['amount'] - $r['spent']; ?>
<div class="card card-body mb-2">
  <strong><?= h($r['name'] ?? 'Overall') ?></strong>
  <span>Spent <?= money($r['spent']) ?> of <?= money($r['amount']) ?></span>
  <div class="progress my-2"><div class="progress-bar <?= $left < 0 ? 'bg-danger' : 'bg-success' ?>" style="width:<?= min(100, round($r['spent'] / $r['amount'] * 100)) ?>%"></div></div>
  <span><?= $left < 0 ? 'Over by ' . money(-$left) : 'Left ' . money($left) ?></span>
</div>
<?php endforeach; require __DIR__ . '/../includes/footer.php';
