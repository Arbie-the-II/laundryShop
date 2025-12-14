-- Run this SQL in your database to add the notifications table

CREATE TABLE notifications (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) DEFAULT NULL, -- admin/staff user id receiving the notification
  customer_id int(11) DEFAULT NULL, -- optional, for customer recipients
  recipient_type varchar(20) NOT NULL DEFAULT 'user', -- 'user' or 'customer'
  type varchar(50) DEFAULT NULL,
  title varchar(255) DEFAULT NULL,
  message text,
  link varchar(255) DEFAULT NULL,
  is_read tinyint(1) DEFAULT 0,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_user (user_id),
  KEY idx_customer (customer_id),
  KEY idx_is_read (is_read),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
