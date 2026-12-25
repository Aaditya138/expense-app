<?php
// Handles both adding (no id) and editing (?id=5)
require_once __DIR__ . '/../includes/app.php';
$id = (int)get('id');
$e = ['category_id' => '', 'amount' => '', 'description' => '', 'payment_method' => 'cash',
      'paid_by_member_id' => '', 'expense_date' => date('Y-m-d')];
if ($id) {
    $e = query('SELECT * FROM expenses WHERE id = ? AND user_id = ?', [$id, uid()])->fetch() ?: exit('Expense not found.');
}
$old = $e;
$cats = categories();
$members = query('SELECT id, name FROM members WHERE user_id = ? ORDER BY name', [uid()])->fetchAll(PDO::FETCH_KEY_PAIR);
$methods = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'bank' => 'Bank'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($e) as $k) if (isset($_POST[$k])) $e[$k] = post($k);
    $payer = (int)$e['paid_by_member_id'] ?: null;
    if (!isset($cats[$e['category_id']]) || !isset($methods[$e['payment_method']]) || !valid_amount($e['amount'])
        || !valid_date($e['expense_date']) || strlen($e['description']) > 255 || ($payer && !isset($members[$payer]))) {
        $error = 'Check the amount, date, category and description.';
    } else {
        $data = [$e['category_id'], $e['amount'], $e['description'], $e['payment_method'], $payer, $e['expense_date']];
        if ($id) {
            query('UPDATE expenses SET category_id=?, amount=?, description=?, payment_method=?, paid_by_member_id=?, expense_date=? WHERE id=? AND user_id=?', [...$data, $id, uid()]);
            // A changed amount makes the old split wrong, so remove it
            if ((float)$old['amount'] !== (float)$e['amount']) query('DELETE FROM expense_splits WHERE expense_id = ?', [$id]);
        } else {
            query('INSERT INTO expenses (category_id, amount, description, payment_method, paid_by_member_id, expense_date, user_id) VALUES (?,?,?,?,?,?,?)', [...$data, uid()]);
        }
        go('index.php?month=' . substr($e['expense_date'], 0, 7));
    }
}
require __DIR__ . '/../includes/header.php';
?>
<h4><?= $id ? 'Edit' : 'Add' ?> expense</h4>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<form method="post" class="card card-body">
  <?= csrf() ?>
  <label>Amount <input type="number" step="0.01" min="0.01" name="amount" class="form-control mb-2" value="<?= h($e['amount']) ?>" required></label>
  <label>Category <select name="category_id" class="form-select mb-2"><?php options($cats, $e['category_id']) ?></select></label>
  <label>Description <input name="description" maxlength="100" class="form-control mb-2" value="<?= h($e['description']) ?>"></label>
  <label>Payment method <select name="payment_method" class="form-select mb-2"><?php options($methods, $e['payment_method']) ?></select></label>
  <label>Paid by <select name="paid_by_member_id" class="form-select mb-2"><option value="">You</option><?php options($members, $e['paid_by_member_id']) ?></select></label>
  <label>Date <input type="date" name="expense_date" class="form-control mb-3" value="<?= h($e['expense_date']) ?>" required></label>
  <button class="btn btn-success">Save expense</button>
</form>
<?php require __DIR__ . '/../includes/footer.php';
