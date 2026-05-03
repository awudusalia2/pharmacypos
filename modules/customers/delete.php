<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$c = $pdo->prepare("SELECT id, name FROM customers WHERE id=?"); $c->execute([$id]); $c = $c->fetch();
if (!$c) { setFlash('error','Not found.'); header('Location: '.BASE_URL.'/modules/customers/index.php'); exit; }
$pdo->prepare("UPDATE customers SET status='inactive' WHERE id=?")->execute([$id]);
logActivity('Delete Customer','customers',$id,'Deactivated: '.$c['name']);
setFlash('success','Customer deactivated.');
header('Location: '.BASE_URL.'/modules/customers/index.php');
exit;
