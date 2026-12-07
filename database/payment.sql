ALTER TABLE orders
ADD COLUMN payment_reference VARCHAR(100) NULL,
ADD COLUMN amount_pesewas BIGINT UNSIGNED NULL,
ADD UNIQUE KEY uq_orders_payment_reference
(payment_reference);

ALTER TABLE orderdetails
ADD COLUMN unit_price_pesewas BIGINT UNSIGNED NULL;