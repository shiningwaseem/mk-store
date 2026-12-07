<?php
declare(strict_types=1);

final class TaxCalculator
{
    /** @return array{tax: float, rate: float, label: string, inclusive: bool, total_adjustment: float} */
    public static function calculate(float $discountedSubtotal, float $shipping): array
    {
        $enabled=(string)setting('tax_enabled','0')==='1';
        $rate=$enabled?max(0.0,(float)setting('tax_rate_percent','0')):0.0;
        $inclusive=$enabled&&(string)setting('tax_inclusive','0')==='1';
        $shippingTaxable=(string)setting('tax_shipping','0')==='1'?$shipping:0.0;
        $base=max(0.0,$discountedSubtotal+$shippingTaxable);
        $tax=$inclusive&&$rate>0?$base*$rate/(100+$rate):$base*$rate/100;
        $tax=round($tax,2);
        return ['tax'=>$tax,'rate'=>$rate,'label'=>(string)setting('tax_label','Tax'),'inclusive'=>$inclusive,'total_adjustment'=>$inclusive?0.0:$tax];
    }
}
