<?php
declare(strict_types=1);
final class Cart
{
    public static function items(): array
    {
        $cart = $_SESSION['cart'] ?? []; if (!$cart) return [];
        $entries=[];foreach($cart as $key=>$quantity){$parts=explode(':',(string)$key,2);$entries[]=['key'=>(string)$key,'product_id'=>(int)$parts[0],'variation_id'=>(int)($parts[1]??0),'quantity'=>(int)$quantity];}
        $ids=array_values(array_unique(array_column($entries,'product_id')));$marks=implode(',',array_fill(0,count($ids),'?'));
        $products=Database::all("SELECT id,name,slug,sku,regular_price,sale_price,stock_quantity,featured_image,image_alt FROM products WHERE status=1 AND id IN ($marks)",$ids);$byId=[];foreach($products as $product)$byId[$product['id']]=$product;
        $variationIds=array_values(array_filter(array_unique(array_column($entries,'variation_id'))));$variationMap=[];if($variationIds){$vm=implode(',',array_fill(0,count($variationIds),'?'));foreach(Database::all("SELECT * FROM product_variations WHERE status=1 AND id IN ($vm)",$variationIds) as $variation)$variationMap[$variation['id']]=$variation;}
        $items=[];foreach($entries as $entry){$p=$byId[$entry['product_id']]??null;if(!$p)continue;$variation=$entry['variation_id']?($variationMap[$entry['variation_id']]??null):null;if($entry['variation_id']&&(!$variation||(int)$variation['product_id']!==(int)$p['id']))continue;$stock=(int)$p['stock_quantity'];if($variation)$stock=min($stock,(int)$variation['stock_quantity']);$qty=min($entry['quantity'],$stock);if($qty<1)continue;$price=$p['sale_price']!==null?(float)$p['sale_price']:(float)$p['regular_price'];if($variation)$price+=(float)$variation['price_delta'];$p['quantity']=$qty;$p['unit_price']=$price;$p['line_total']=$price*$qty;$p['cart_key']=$entry['key'];$p['variation_id']=$entry['variation_id'];$p['variation_description']=$variation?$variation['name'].': '.$variation['value']:null;$items[]=$p;}
        return $items;
    }
    public static function count(): int { return array_sum(array_map('intval', $_SESSION['cart'] ?? [])); }
    public static function subtotal(): float { return array_sum(array_column(self::items(), 'line_total')); }
    public static function coupon(): ?array
    {
        $code=trim((string)($_SESSION['coupon_code']??''));if($code==='')return null;
        return Database::one('SELECT * FROM coupons WHERE code=? AND status=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR used_count<usage_limit)',[$code]);
    }
    public static function discount(): float
    {
        $coupon=self::coupon();if(!$coupon||self::subtotal()<(float)$coupon['minimum_amount'])return 0;
        $value=$coupon['discount_type']==='percent'?self::subtotal()*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];
        return min(self::subtotal(),max(0,$value));
    }
}
