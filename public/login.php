<?php
// Login, and registration with ?new=1
define('PUBLIC_PAGE', true);
require __DIR__ . '/../includes/app.php';
if (uid()) go('index.php');
$new = get('new') === '1';
$email = strtolower(post('email'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $id = null;
    if ($new) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Enter a valid email and a password of 8 to 72 characters.';
        } else {
            $pdo->beginTransaction();
            $pdo->exec('LOCK TABLE users IN EXCLUSIVE MODE');
            if (query('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
                $error = 'This email is already registered. Log in instead.';
            } else {
                $first = !query('SELECT 1 FROM users LIMIT 1')->fetch();
                $id = query('INSERT INTO users (email, password_hash) VALUES (?,?) RETURNING id',
                    [$email, password_hash($password, PASSWORD_DEFAULT)])->fetchColumn();
                // The first account takes over the data added before login existed
                if ($first) foreach (['expenses', 'members', 'budgets', 'planned_payments'] as $t)
                    query("UPDATE $t SET user_id = ? WHERE user_id IS NULL", [$id]);
            }
            $pdo->commit();
        }
    } else {
        $u = query('SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
        if ($u && password_verify($password, $u['password_hash'])) $id = $u['id'];
        else $error = 'Wrong email or password.';
    }
    if ($id) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$id;
        go('index.php');
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="card card-body mx-auto" style="max-width:26rem">
  <h4><?= $new ? 'Create account' : 'Log in' ?></h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf() ?>
    <label class="d-block mb-2">Email <input type="email" name="email" class="form-control" value="<?= h($email) ?>" required></label>
    <label class="d-block mb-3">Password <input type="password" name="password" class="form-control" <?= $new ? 'minlength="8"' : '' ?> required></label>
    <button class="btn btn-success w-100"><?= $new ? 'Create account' : 'Log in' ?></button>
  </form>
  <a class="mt-3" href="<?= $new ? 'login.php' : 'login.php?new=1' ?>"><?= $new ? 'I already have an account' : 'Create a new account' ?></a>
</div>
<?php require __DIR__ . '/../includes/footer.php';
