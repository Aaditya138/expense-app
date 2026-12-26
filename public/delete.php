<?php
require __DIR__ . '/../includes/app.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') query('DELETE FROM expenses WHERE id = ? AND user_id = ?', [(int)post('id'), uid()]);
go('index.php');
