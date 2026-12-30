-- Query 1: Rekap Bulanan per Layanan (CTE + DENSE_RANK + Running Total)
WITH monthly_service_stats AS (
    SELECT
        DATE_FORMAT(o.created_at, '%Y-%m') AS bulan,
        s.name AS layanan,
        COUNT(o.id) AS total_order,
        COALESCE(SUM(od.weight), 0) AS total_kg,
        COALESCE(SUM(od.subtotal), 0) AS omzet_bulanan
    FROM orders o
    JOIN order_details od ON od.order_id = o.id
    JOIN services s ON s.id = od.service_id
    GROUP BY DATE_FORMAT(o.created_at, '%Y-%m'), s.name
)
SELECT
    bulan,
    layanan,
    total_order,
    total_kg,
    omzet_bulanan,
    DENSE_RANK() OVER (PARTITION BY bulan ORDER BY omzet_bulanan DESC) AS peringkat_bulan,
    SUM(omzet_bulanan) OVER (PARTITION BY layanan ORDER BY bulan) AS running_total_omzet
FROM monthly_service_stats
ORDER BY bulan, peringkat_bulan;

-- Query 2: Persentase Kontribusi & RANK() per Layanan
WITH service_totals AS (
    SELECT
        s.name AS layanan,
        COUNT(o.id) AS total_order,
        COALESCE(SUM(od.subtotal), 0) AS total_omzet
    FROM orders o
    JOIN order_details od ON od.order_id = o.id
    JOIN services s ON s.id = od.service_id
    GROUP BY s.name
)
SELECT
    layanan,
    total_order,
    ROUND(total_order * 100.0 / SUM(total_order) OVER (), 2) AS persentase_order,
    total_omzet,
    RANK() OVER (ORDER BY total_order DESC) AS ranking_order
FROM service_totals
ORDER BY ranking_order;

-- Query 3: Uji Performa Before-After EXPLAIN ANALYZE
EXPLAIN ANALYZE
SELECT id, resi, customer_name, status, created_at
FROM orders
WHERE status = 'Sedang Dicuci'
  AND created_at >= '2026-11-01 00:00:00'
ORDER BY created_at DESC;