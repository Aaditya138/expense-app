<?php
require __DIR__ . '/../includes/app.php';
$cats = categories();
$repeats = ['none' => 'Does not repeat', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    if (post('action') === 'add') {
        if (post('title') !== '' && strlen(post('title')) <= 100 && valid_amount(post('amount')) && valid_date(post('due'))
            && isset($cats[post('category')], $repeats[post('repeat')]))
            query('INSERT INTO planned_payments (title, kind, category_id, amount, due_date, repeat_every, user_id) VALUES (?,?,?,?,?,?,?)',
                [post('title'), post('repeat') === 'none' ? 'one_time' : 'subscription', post('category'), post('amount'), post('due'), post('repeat'), uid()]);
    } elseif (post('action') === 'paid') {
        $pdo->beginTransaction();
        $p = query('SELECT * FROM planned_payments WHERE id = ? AND user_id = ? AND is_active FOR UPDATE', [$id, uid()])->fetch();
        // The due date check stops a double click from paying twice
        if ($p && $p['due_date'] === post('due')) {
            query("INSERT INTO expenses (category_id, amount, description, payment_method, expense_date, user_id) VALUES (?,?,?,'upi',?,?)",
                [$p['category_id'], $p['amount'], $p['title'], date('Y-m-d'), uid()]);
            $step = ['weekly' => '1 week', 'monthly' => '1 month', 'yearly' => '1 year'][$p['repeat_every']] ?? null;
            if ($step) query('UPDATE planned_payments SET due_date = due_date + CAST(? AS interval) WHERE id = ?', [$step, $id]);
            else query('UPDATE planned_payments SET is_active = FALSE WHERE id = ?', [$id]);
        }
        $pdo->commit();
    } elseif (post('action') === 'delete') {
        query('DELETE FROM planned_payments WHERE id = ? AND user_id = ?', [$id, uid()]);
    }
    go('planned.php');
}
$rows = query('SELECT * FROM planned_payments WHERE user_id = ? AND is_active ORDER BY due_date', [uid()])->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h4>Future expenses and subscriptions</h4>
<form method="post" class="row g-2 mb-4">
  <?= csrf() ?><input type="hidden" name="action" value="add">
  <div class="col-md-3"><input name="title" maxlength="50" class="form-control" placeholder="Name, such as Netflix" required></div>
  <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount" required></div>
  <div class="col-md-2"><select name="category" class="form-select"><?php options($cats, '') ?></select></div>
  <div class="col-md-2"><input type="date" name="due" class="form-control" required></div>
  <div class="col-md-2"><select name="repeat" class="form-select"><?php options($repeats, 'none') ?></select></div>
  <div class="col-md-1"><button class="btn btn-success">Add</button></div>
</form>
<?php foreach ($rows as $r): ?>
<form method="post" class="card card-body mb-2 flex-row flex-wrap gap-2 align-items-center">
  <?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="due" value="<?= h($r['due_date']) ?>">
  <span class="me-auto"><?= h($r['title']) ?>, <?= money($r['amount']) ?>, due <?= h($r['due_date']) ?> (<?= h($repeats[$r['repeat_every']]) ?>)</span>
  <button name="action" value="paid" class="btn btn-sm btn-success">Mark paid</button>
  <button name="action" value="delete" class="btn btn-sm btn-outline-danger">Delete</button>
</form>
<?php endforeach; require __DIR__ . '/../includes/footer.php';
