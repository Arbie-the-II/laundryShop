-- Run this SQL in your database to add the admin audit log table

CREATE TABLE admin_audit_log (
  id int(11) NOT NULL AUTO_INCREMENT,
  changed_by int(11) DEFAULT NULL,
  changed_user int(11) DEFAULT NULL,
  old_role varchar(50) NOT NULL,
  new_role varchar(50) NOT NULL, 
  changed_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY changed_by (changed_by),
  KEY changed_user (changed_user),
  CONSTRAINT fk_admin_audit_changed_by FOREIGN KEY (changed_by) REFERENCES `user`(id) ON DELETE SET NULL,
  CONSTRAINT fk_admin_audit_changed_user FOREIGN KEY (changed_user) REFERENCES `user`(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4; 