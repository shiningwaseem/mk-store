<?php
declare(strict_types=1);

/** Tiny dependency-free one-page invoice PDF writer for shared hosting. */
final class PdfInvoice
{
    public static function send(array $order,array $items,string $storeName): never
    {
        $lines=[self::plain($storeName).' - INVOICE','Order: '.$order['order_number'],'Date: '.date('Y-m-d H:i',strtotime($order['created_at'])),'Customer: '.self::plain($order['customer_name']?:'Guest'),'Phone: '.self::plain($order['phone']?:'Not provided'),'Address: '.self::plain(trim(($order['address']??'').' '.($order['city']??''))?:'Not provided'),'','ITEMS'];
        foreach($items as $item)$lines[]=self::plain($item['product_name']).'  x'.(int)$item['quantity'].'  '.number_format((float)$item['line_total'],2);
        array_push($lines,'','Subtotal: '.number_format((float)$order['subtotal'],2),'Discount: -'.number_format((float)$order['discount_amount'],2),'Shipping: '.number_format((float)$order['shipping_amount'],2));
        if((float)($order['tax_amount']??0)>0)$lines[]=self::plain($order['tax_label']??'Tax').' ('.number_format((float)($order['tax_rate']??0),2).'%, '.(!empty($order['tax_inclusive'])?'included':'added').'): '.number_format((float)$order['tax_amount'],2);
        array_push($lines,'Payment fee: '.number_format((float)$order['payment_fee'],2),'TOTAL: '.number_format((float)$order['total'],2),'Payment: '.self::plain($order['payment_label']??'Manual payment'));
        $stream="BT\n/F1 11 Tf\n50 790 Td\n";foreach(array_slice($lines,0,40) as $i=>$line){if($i>0)$stream.="0 -17 Td\n";$stream.='('.self::escape(substr($line,0,105)).") Tj\n";}$stream.="ET";
        $objects=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>','<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream"];
        $pdf="%PDF-1.4\n";$offsets=[0];foreach($objects as $i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";for($i=1;$i<count($offsets);$i++)$pdf.=sprintf('%010d 00000 n ',$offsets[$i])."\n";$pdf.="trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="invoice-'.preg_replace('/[^A-Za-z0-9-]/','',$order['order_number']).'.pdf"');header('Content-Length: '.strlen($pdf));header('X-Content-Type-Options: nosniff');echo $pdf;exit;
    }
    private static function plain(string $text): string { $text=html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');return iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text)?:''; }
    private static function escape(string $text): string { $text=str_replace(["\r","\n"],' ',$text);return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$text); }
}
