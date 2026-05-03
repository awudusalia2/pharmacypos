<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
requireRole(['admin','pharmacist']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$med = $pdo->prepare("SELECT id, name FROM medicines WHERE id=?");
$med->execute([$id]);
$med = $med->fetch();
if (!$med) { setFlash('error','Medicine not found.'); header('Location: '.BASE_URL.'/modules/inventory/index.php'); exit; }
$pdo->prepare("UPDATE medicines SET status='inactive' WHERE id=?")->execute([$id]);
logActivity('Delete Medicine','inventory',$id,'Deactivated: '.$med['name']);
setFlash('success','Medicine "'.$med['name'].'" deactivated.');
header('Location: '.BASE_URL.'/modules/inventory/index.php');
exit;
