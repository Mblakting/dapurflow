-- 1. Omzet dan profit harian
SELECT o.event_date,
       SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) AS revenue,
       SUM(CASE WHEN o.status != 'cancelled' THEN o.total_hpp ELSE 0 END) AS hpp,
       SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount - o.total_hpp ELSE 0 END) AS profit,
       COUNT(CASE WHEN o.status != 'cancelled' THEN 1 ELSE NULL END) AS order_count
FROM orders o
WHERE o.event_date BETWEEN ? AND ?
GROUP BY o.event_date
ORDER BY o.event_date;

-- 2. Matrix profitabilitas menu
SELECT m.id, m.name,
       SUM(oi.quantity) AS total_qty,
       SUM(oi.subtotal) AS total_revenue,
       SUM(oi.subtotal_hpp) AS total_hpp,
       SUM(oi.subtotal - oi.subtotal_hpp) AS gross_profit
FROM menu_items m
JOIN order_items oi ON oi.menu_item_id = m.id
JOIN orders o ON o.id = oi.order_id
WHERE o.status != 'cancelled'
  AND o.event_date BETWEEN ? AND ?
GROUP BY m.id, m.name;

-- 3. Bottleneck kapasitas dapur
SELECT o.event_date, SUM(oi.quantity) AS total_portions
FROM orders o
JOIN order_items oi ON oi.order_id = o.id
WHERE o.status != 'cancelled'
  AND o.event_date BETWEEN ? AND ?
GROUP BY o.event_date
HAVING SUM(oi.quantity) > ?
ORDER BY o.event_date;

-- 4. WMA empat minggu konsumsi bahan
SELECT i.id, i.code, i.name,
       SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END) AS w1,
       SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END) AS w2,
       SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END) AS w3,
       SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END) AS w4
FROM ingredients i
JOIN recipe_ingredients ri ON ri.ingredient_id = i.id
JOIN order_items oi ON oi.menu_item_id = ri.menu_item_id
JOIN orders o ON o.id = oi.order_id
WHERE o.status != 'cancelled'
GROUP BY i.id, i.code, i.name;

-- 5. Bahan kritis dan rasio stok terhadap minimum
SELECT id, code, name, unit, stock_qty, min_stock,
       CASE WHEN min_stock = 0 THEN 0
            ELSE stock_qty / min_stock
       END AS stock_ratio
FROM ingredients
WHERE stock_qty <= min_stock
ORDER BY stock_ratio ASC, stock_qty ASC;
