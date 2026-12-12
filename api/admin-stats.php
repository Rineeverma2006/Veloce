<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();

// Aggregate revenue from every renter account, then fill missing months with zero
// so the dashboard always draws a stable seven-month line chart.
$rows=db()->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym,SUM(total_amount) revenue FROM bookings WHERE status IN ('confirmed','active','completed') AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym")->fetchAll();
$byMonth=[];
foreach($rows as $row)$byMonth[(string)$row['ym']]=(float)$row['revenue'];
$months=[];
for($i=6;$i>=0;$i--){$date=new DateTimeImmutable('first day of this month');if($i)$date=$date->modify('-'.$i.' months');$key=$date->format('Y-m');$months[]=['label'=>$date->format('M Y'),'revenue'=>$byMonth[$key]??0.0];}
$types=db()->query('SELECT ca.name label,COUNT(b.id) total FROM categories ca LEFT JOIN cars c ON c.category_id=ca.id LEFT JOIN bookings b ON b.car_id=c.id GROUP BY ca.id ORDER BY total DESC')->fetchAll();
json_out(['months'=>$months,'types'=>$types]);
