-- Run this SQL in your database to add the email verification audit table

CREATE TABLE email_verification_audit (
  id int(11) NOT NULL AUTO_INCREMENT,
  customer_id int(11) DEFAULT NULL,
  event_type varchar(50) NOT NULL, -- 'sent', 'resent', 'verified', 'failed'
  token varchar(255) DEFAULT NULL,
  sent_to varchar(255) DEFAULT NULL,
  triggered_by int(11) DEFAULT NULL, -- may be admin user id or null
  ip_address varchar(45) DEFAULT NULL,
  notes text,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_customer (customer_id),
  KEY idx_triggered_by (triggered_by),
  CONSTRAINT fk_eva_customer FOREIGN KEY (customer_id) REFERENCES customer(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;