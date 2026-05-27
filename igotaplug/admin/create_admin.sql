
USE igotaplug;

INSERT INTO users (name, email, password, role) VALUES (
  'Site Admin',
  'admin@igotaplug.com',
  '$2y$10$TKh8H1.PfUfy0YFYALxTmed9qdFBBYSEMBb.bOXWLKVU3DlNBVE5e',
  'admin'
) ON DUPLICATE KEY UPDATE role = 'admin';
