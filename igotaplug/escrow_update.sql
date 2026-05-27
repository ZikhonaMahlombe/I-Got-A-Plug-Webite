
USE igotaplug;

-- Update orders table to support escrow statuses
ALTER TABLE orders 
  MODIFY COLUMN status ENUM(
    'pending',        -- order placed, awaiting payment
    'paid_escrow',    -- payment received, held in escrow
    'shipped',        -- seller has shipped
    'delivered',      -- buyer confirmed delivery
    'released',       -- funds released to seller
    'disputed',       -- buyer opened a dispute
    'refunded',       -- buyer refunded
    'cancelled'       -- order cancelled
  ) NOT NULL DEFAULT 'pending';

-- Add escrow tracking columns
ALTER TABLE orders
  ADD COLUMN payfast_payment_id VARCHAR(100) DEFAULT NULL AFTER shipping_addr,
  ADD COLUMN escrow_released_at DATETIME DEFAULT NULL AFTER payfast_payment_id,
  ADD COLUMN dispute_reason TEXT DEFAULT NULL AFTER escrow_released_at,
  ADD COLUMN tracking_number VARCHAR(100) DEFAULT NULL AFTER dispute_reason;

-- Disputes table
CREATE TABLE IF NOT EXISTS disputes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  buyer_id     INT UNSIGNED NOT NULL,
  reason       TEXT NOT NULL,
  status       ENUM('open','resolved_buyer','resolved_seller') NOT NULL DEFAULT 'open',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at  DATETIME DEFAULT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (buyer_id) REFERENCES users(id)  ON DELETE CASCADE
);
