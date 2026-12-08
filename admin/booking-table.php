<?php
if(!isset($recent)){
    require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_admin();
    $recent=db()->query('SELECT b.id,b.pickup_date,b.return_date,b.total_amount,b.status,u.name,c.model,br.name brand FROM bookings b JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id ORDER BY b.created_at DESC LIMIT 12')->fetchAll();
}
?>
<div class="table-scroll"><table class="admin-table"><tr><th>#</th><th>Customer</th><th>Vehicle</th><th>Dates</th><th>Total</th><th>Status / action</th></tr><?php foreach($recent as $b):?><tr><td><?=e($b['id'])?></td><td><?=e($b['name'])?></td><td><?=e($b['brand'].' '.$b['model'])?></td><td><?=e($b['pickup_date'])?> — <?=e($b['return_date'])?></td><td><?=money($b['total_amount'],2)?></td><td><?=e($b['status'])?><form action="action.php" method="post" class="form-inline mt-1"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="id" value="<?=e($b['id'])?>"><select name="status"><option>confirmed</option><option>active</option><option>completed</option><option>rejected</option><option>cancelled</option></select><button class="btn-small">Update</button></form></td></tr><?php endforeach?></table></div>
