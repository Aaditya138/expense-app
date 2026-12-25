<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Expense Tracker</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar bg-success" data-bs-theme="dark">
  <div class="container justify-content-start gap-3 flex-wrap">
    <a class="navbar-brand" href="index.php">Expense Tracker</a>
<?php if (uid()): ?>
    <a class="nav-link text-white" href="add.php">Add expense</a>
    <a class="nav-link text-white" href="budget.php">Budget</a>
    <a class="nav-link text-white" href="planned.php">Future &amp; subscriptions</a>
    <a class="nav-link text-white" href="split.php">Split</a>
    <form method="post" action="logout.php" class="ms-auto"><?= csrf() ?><button class="btn btn-sm btn-light">Log out</button></form>
<?php endif; ?>
  </div>
</nav>
<main class="container py-4">
