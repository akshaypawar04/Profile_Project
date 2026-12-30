<?php
/** Event-date collections. Each captured attempt and processed refund contributes exactly once. */
function staff_revenue_source(): string
{
    return "SELECT b.id,b.date,b.nm,b.thm_nm,b.status,b.payment_status,b.price,
          CASE WHEN b.payment_method='Pay Later' AND b.payment_status='Recorded' THEN b.price ELSE 0 END offline,
          COALESCE(t.captured,0) test_captured,COALESCE(t.refunded,0) refunded
        FROM booking b LEFT JOIN (
           SELECT o.booking_id,SUM(a.captured_amount_paise)/100 captured,SUM(COALESCE(f.amount_paise,0))/100 refunded
           FROM ce_payment_orders o JOIN ce_payment_attempts a ON a.payment_order_id=o.id
           LEFT JOIN (SELECT payment_attempt_id,SUM(amount_paise) amount_paise FROM ce_payment_refunds
                      WHERE status='Processed' GROUP BY payment_attempt_id) f ON f.payment_attempt_id=a.id
           WHERE a.status='Captured' GROUP BY o.booking_id
        ) t ON t.booking_id=b.id";
}

function staff_revenue_metrics(string $filter='', array $params=[]): array
{
    $source = staff_revenue_source();
    return staff_one("SELECT COUNT(*) total, SUM(status='Pending') pending, SUM(status='Completed') completed,
        SUM(status IN ('Pending','Confirmed') AND date>=CURRENT_DATE) upcoming,
        SUM(status IN ('Pending','Confirmed','Completed') AND payment_status NOT IN ('Recorded','Paid','Refunded','Partially Refunded','Refund Required')) unpaid,
        COALESCE(SUM(offline),0) offline,COALESCE(SUM(test_captured),0) captured,COALESCE(SUM(refunded),0) refunds
        FROM ($source) stats $filter", $params);
}

function staff_report_csv($stream, array $row): void
{
    $cells = array_map(function ($value) {
        $value = (string)$value;
        return preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value) ? "'".$value : $value;
    }, $row);
    fputcsv($stream, $cells, ',', '"', '');
}
