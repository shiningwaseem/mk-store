<?php
declare(strict_types=1);
final class OrderService
{
    public static function place(array $input): array
    {
        $items = Cart::items(); if (!$items) throw new RuntimeException('Your cart is empty.');
        foreach (['name'=>'checkout_require_name','phone'=>'checkout_require_phone','address'=>'checkout_require_address'] as $field=>$settingKey) {
            if ((string)setting($settingKey, '0') === '1' && trim((string)($input[$field] ?? '')) === '') throw new InvalidArgumentException(ucfirst($field) . ' is required.');
        }
        $method = Database::one('SELECT * FROM payment_methods WHERE id=? AND enabled=1', [(int)($input['payment_method_id'] ?? 0)]);
        if (!$method) throw new InvalidArgumentException('Choose an available payment method.');
        $db = Database::connection(); $db->beginTransaction();
        try {
            $subtotal = Cart::subtotal();$coupon=null;$discount=0;$couponCode=trim((string)($_SESSION['coupon_code']??''));if($couponCode!==''){$coupon=Database::one('SELECT * FROM coupons WHERE code=? AND status=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR used_count<usage_limit) FOR UPDATE',[$couponCode]);if(!$coupon||(float)$coupon['minimum_amount']>$subtotal)throw new InvalidArgumentException('Your coupon is no longer valid for this cart.');$discount=$coupon['discount_type']==='percent'?$subtotal*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];$discount=min($subtotal,max(0,$discount));}
            $shipping = $subtotal >= (float)setting('free_shipping_threshold', 0) ? 0 : (float)setting('shipping_charge', 0);
            $tax=TaxCalculator::calculate($subtotal-$discount,$shipping);
            $fee = (float)$method['extra_charge']; $total = round($subtotal-$discount+$shipping+$tax['total_adjustment']+$fee,2); $number = 'AT' . date('ymd') . strtoupper(bin2hex(random_bytes(3))); $token = bin2hex(random_bytes(32));
            $stmt = $db->prepare('INSERT INTO orders(order_number,tracking_token,customer_name,phone,whatsapp,email,address,city,order_notes,payment_method_id,subtotal,shipping_amount,discount_amount,tax_amount,tax_rate,tax_label,tax_inclusive,payment_fee,total,coupon_code) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$number,$token,trim((string)($input['name']??'')) ?: null,trim((string)($input['phone']??'')) ?: null,trim((string)($input['whatsapp']??'')) ?: null,filter_var((string)($input['email']??''),FILTER_VALIDATE_EMAIL) ?: null,trim((string)($input['address']??'')) ?: null,trim((string)($input['city']??'')) ?: null,trim((string)($input['order_notes']??'')) ?: null,$method['id'],$subtotal,$shipping,$discount,$tax['tax'],$tax['rate'],$tax['label'],(int)$tax['inclusive'],$fee,$total,$coupon['code']??null]);
            $orderId = (int)$db->lastInsertId(); $line = $db->prepare('INSERT INTO order_items(order_id,product_id,product_name,sku,variation,unit_price,quantity,line_total) VALUES(?,?,?,?,?,?,?,?)'); $stock = $db->prepare('UPDATE products SET stock_quantity=stock_quantity-? WHERE id=? AND stock_quantity>=?');$variationStock=$db->prepare('UPDATE product_variations SET stock_quantity=stock_quantity-? WHERE id=? AND product_id=? AND stock_quantity>=?');
            foreach ($items as $item) { $line->execute([$orderId,$item['id'],$item['name'],$item['sku'],$item['variation_description'],$item['unit_price'],$item['quantity'],$item['line_total']]); $stock->execute([$item['quantity'],$item['id'],$item['quantity']]); if ($stock->rowCount() !== 1) throw new RuntimeException('Stock changed while ordering. Please review your cart.');if($item['variation_id']){$variationStock->execute([$item['quantity'],$item['variation_id'],$item['id'],$item['quantity']]);if($variationStock->rowCount()!==1)throw new RuntimeException('The selected option is no longer available. Please review your cart.');} }
            if($coupon){$db->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=?')->execute([$coupon['id']]);$db->prepare('INSERT INTO coupon_usage(coupon_id,order_id) VALUES(?,?)')->execute([$coupon['id'],$orderId]);}
            $db->prepare("INSERT INTO order_status_history(order_id,status,note) VALUES(?,'pending','Order placed by customer')")->execute([$orderId]); $db->commit(); $_SESSION['cart'] = [];unset($_SESSION['coupon_code']);
            return ['id'=>$orderId,'order_number'=>$number,'tracking_token'=>$token,'total'=>$total,'method'=>$method['label']];
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
}
