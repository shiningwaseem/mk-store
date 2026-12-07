<?php
declare(strict_types=1);
final class Storefront
{
    public static function products(string $where = 'p.status = 1', array $params = [], int $limit = 12, int $offset = 0, string $sort = 'newest'): array
    { $orders=['newest'=>'p.created_at DESC','oldest'=>'p.created_at ASC','price_asc'=>'COALESCE(p.sale_price,p.regular_price) ASC','price_desc'=>'COALESCE(p.sale_price,p.regular_price) DESC','name'=>'p.name ASC'];$order=$orders[$sort]??$orders['newest'];return Database::all("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $where ORDER BY $order,p.id DESC LIMIT " . max(1, min(48, $limit)) . ' OFFSET ' . max(0,$offset), $params); }
    public static function count(string $where = 'p.status=1', array $params=[]): int
    { return (int)(Database::one("SELECT COUNT(*) AS total FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $where",$params)['total']??0); }
    public static function product(string $slug): ?array
    { return Database::one('SELECT p.*,c.name AS category_name,c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status=1', [$slug]); }
    public static function image(array $product): string { return $product['featured_image'] ?: 'assets/images/product-placeholder.svg'; }
}
