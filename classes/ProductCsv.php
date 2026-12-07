<?php
declare(strict_types=1);

final class ProductCsv
{
    public static function export(): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="atelier-products-'.date('Y-m-d').'.csv"');
        $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
        $headers=['name','slug','sku','category_slug','short_description','description','regular_price','sale_price','stock_quantity','status','is_featured','is_new','is_best_seller','meta_title','meta_description','meta_keywords','image_alt'];fputcsv($out,$headers,',','"','');
        $products=Database::all('SELECT p.*,c.slug category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id');
        foreach($products as $product){$row=[];foreach($headers as $field){$value=(string)($product[$field]??'');if(in_array($field,['name','slug','sku','category_slug','short_description','description','meta_title','meta_description','meta_keywords','image_alt'],true)&&preg_match('/^[=+@\-\t\r]/',$value))$value="'".$value;$row[]=$value;}fputcsv($out,$row,',','"','');}fclose($out);exit;
    }

    public static function import(array $file): int
    {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)<1||($file['size']??0)>5_000_000)throw new InvalidArgumentException('Choose a valid CSV file under 5 MB.');
        if(strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION))!=='csv')throw new InvalidArgumentException('The import file must use the .csv extension.');
        $stream=fopen($file['tmp_name'],'rb');if(!$stream)throw new InvalidArgumentException('The uploaded CSV could not be read.');
        $header=fgetcsv($stream,0,',','"','');if(!$header)throw new InvalidArgumentException('The CSV file is empty.');$header[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$header[0])??$header[0];$header=array_map(static fn($v)=>strtolower(trim((string)$v)), $header);
        foreach(['name','regular_price'] as $required)if(!in_array($required,$header,true))throw new InvalidArgumentException("CSV is missing the required '$required' column.");
        $map=array_flip($header);$db=Database::connection();$db->beginTransaction();$count=0;$line=1;
        try{
            while(($row=fgetcsv($stream,0,',','"',''))!==false){$line++;if(count($row)===1&&trim((string)$row[0])==='')continue;if(++$count>5000)throw new InvalidArgumentException('A single import is limited to 5,000 product rows.');$data=[];foreach($map as $key=>$index)$data[$key]=trim((string)($row[$index]??''));
                $name=substr($data['name']??'',0,190);$price=$data['regular_price']??'';if($name===''||!is_numeric($price)||(float)$price<0)throw new InvalidArgumentException("Invalid product name or regular price on CSV row $line.");$sale=($data['sale_price']??'')!==''?$data['sale_price']:null;if($sale!==null&&(!is_numeric($sale)||(float)$sale<0||(float)$sale>(float)$price))throw new InvalidArgumentException("Invalid sale price on CSV row $line.");
                $slug=slugify($data['slug']??$name);$sku=substr($data['sku']??'',0,100)?:null;$categoryId=null;if(!empty($data['category_slug'])){$category=Database::one('SELECT id FROM categories WHERE slug=?',[$data['category_slug']]);if(!$category)throw new InvalidArgumentException("Unknown category slug on CSV row $line.");$categoryId=(int)$category['id'];}
                $stock=filter_var($data['stock_quantity']??'0',FILTER_VALIDATE_INT);if($stock===false||$stock<0)throw new InvalidArgumentException("Invalid stock quantity on CSV row $line.");$bool=static fn($k)=>in_array(strtolower($data[$k]??'0'),['1','true','yes'],true)?1:0;
                Database::execute('INSERT INTO products(name,slug,sku,category_id,short_description,description,regular_price,sale_price,stock_quantity,status,is_featured,is_new,is_best_seller,meta_title,meta_description,meta_keywords,image_alt) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),sku=VALUES(sku),category_id=VALUES(category_id),short_description=VALUES(short_description),description=VALUES(description),regular_price=VALUES(regular_price),sale_price=VALUES(sale_price),stock_quantity=VALUES(stock_quantity),status=VALUES(status),is_featured=VALUES(is_featured),is_new=VALUES(is_new),is_best_seller=VALUES(is_best_seller),meta_title=VALUES(meta_title),meta_description=VALUES(meta_description),meta_keywords=VALUES(meta_keywords),image_alt=VALUES(image_alt)',[$name,$slug,$sku,$categoryId,substr($data['short_description']??'',0,5000),$data['description']??'',(float)$price,$sale===null?null:(float)$sale,$stock,$bool('status'),$bool('is_featured'),$bool('is_new'),$bool('is_best_seller'),substr($data['meta_title']??'',0,255),substr($data['meta_description']??'',0,320),substr($data['meta_keywords']??'',0,500),substr($data['image_alt']??'',0,255)]);
            }
            if($count===0)throw new InvalidArgumentException('The CSV contains no product rows.');$db->commit();fclose($stream);return $count;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();fclose($stream);throw $e;}
    }
}
