<?php
require __DIR__ . '/../includes/app.php';
$members = query('SELECT id, name FROM members WHERE user_id = ? ORDER BY name', [uid()])->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'member') {
        if (post('name') !== '' && strlen(post('name')) <= 60 && in_array(post('group'), ['friend', 'family'], true))
            query('INSERT INTO members (name, group_type, user_id) VALUES (?,?,?)', [post('name'), post('group'), uid()]);
    } else {
        $e = query('SELECT id, amount, paid_by_member_id FROM expenses WHERE id = ? AND user_id = ?', [(int)post('expense'), uid()])->fetch();
        $picked = array_filter(array_map('intval', (array)($_POST['members'] ?? [])), fn($m) => isset($members[$m]));
        if ($e && $e['paid_by_member_id']) $picked[] = $e['paid_by_member_id']; // the payer is part of the split
        $picked = array_unique($picked);
        if ($e && $picked) {
            $paise = (int)round($e['amount'] * 100);
            $each = intdiv($paise, count($picked) + 1); // +1 is you
            $pdo->beginTransaction();
            query('DELETE FROM expense_splits WHERE expense_id = ?', [$e['id']]);
            $sql = 'INSERT INTO expense_splits (expense_id, member_id, amount) VALUES (?,?,?)';
            foreach ($picked as $m) query($sql, [$e['id'], $m, $each / 100]);
            query($sql, [$e['id'], null, ($paise - $each * count($picked)) / 100]);
            $pdo->commit();
        }
    }
    go('split.php');
}
$expenses = query("SELECT id, expense_date || ' | ' || description || ' | ' || amount FROM expenses WHERE user_id = ? ORDER BY expense_date DESC, id DESC LIMIT 50", [uid()])->fetchAll(PDO::FETCH_KEY_PAIR);
// Positive: they owe you. Negative: you owe them.
$balances = query('SELECT m.name, m.group_type,
      COALESCE((SELECT SUM(s.amount) FROM expense_splits s JOIN expenses e ON e.id = s.expense_id
                WHERE s.member_id = m.id AND e.paid_by_member_id IS NULL), 0)
    - COALESCE((SELECT SUM(s.amount) FROM expense_splits s JOIN expenses e ON e.id = s.expense_id
                WHERE s.member_id IS NULL AND e.paid_by_member_id = m.id), 0) AS balance
    FROM members m WHERE m.user_id = ? ORDER BY m.group_type, m.name', [uid()])->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h4>Friends and family</h4>
<form method="post" class="row g-2 mb-3">
  <?= csrf() ?><input type="hidden" name="action" value="member">
  <div class="col-auto"><input name="name" maxlength="30" class="form-control" placeholder="Name" required></div>
  <div class="col-auto"><select name="group" class="form-select"><option value="friend">Friend</option><option value="family">Family</option></select></div>
  <div class="col-auto"><button class="btn btn-success">Add person</button></div>
</form>
<form method="post" class="card card-body mb-4">
  <?= csrf() ?><input type="hidden" name="action" value="split">
  <h5>Split an expense equally (you are included)</h5>
  <select name="expense" class="form-select mb-2"><?php options($expenses, '') ?></select>
  <?php foreach ($members as $id => $name): ?>
  <label><input type="checkbox" name="members[]" value="<?= (int)$id ?>"> <?= h($name) ?></label>
  <?php endforeach; ?>
  <button class="btn btn-success mt-2">Split expense</button>
</form>
<h5>Balances</h5>
<ul class="list-group">
<?php foreach ($balances as $b): ?>
  <li class="list-group-item"><?= h($b['name']) ?> (<?= h($b['group_type']) ?>):
  <?= $b['balance'] >= 0 ? 'owes you ' . money($b['balance']) : 'you owe ' . money(-$b['balance']) ?></li>
<?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../includes/footer.php';
