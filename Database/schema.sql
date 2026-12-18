CREATE TABLE paint_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(32) NOT NULL UNIQUE,
  owner_hash CHAR(64) NOT NULL,
  client_name VARCHAR(100) NOT NULL,
  surface_type ENUM('interior_wall','exterior_wall','ceiling','wood_trim','metal') NOT NULL,
  length_m DECIMAL(7,2) NULL,
  width_m DECIMAL(7,2) NULL,
  area_m2 DECIMAL(10,2) NOT NULL,
  coats TINYINT UNSIGNED NOT NULL,
  prep_patching BOOLEAN NOT NULL DEFAULT 0,
  prep_sanding BOOLEAN NOT NULL DEFAULT 0,
  prep_priming BOOLEAN NOT NULL DEFAULT 0,
  prep_cleaning BOOLEAN NOT NULL DEFAULT 0,
  colour_hex CHAR(7) NOT NULL,
  colour_name VARCHAR(60) NULL,
  finish ENUM('matte','satin','eggshell','gloss') NOT NULL,
  notes VARCHAR(1000) NULL,
  coverage_used DECIMAL(6,2) NOT NULL,
  paint_litres DECIMAL(10,1) NOT NULL,
  primer_litres DECIMAL(10,1) NOT NULL DEFAULT 0,
  cost_total DECIMAL(12,2) NOT NULL,
  cost_breakdown TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (owner_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE colour_mixes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(32) NOT NULL UNIQUE,
  owner_hash CHAR(64) NOT NULL,
  mix_name VARCHAR(60) NOT NULL,
  parts_white TINYINT UNSIGNED NOT NULL,
  parts_black TINYINT UNSIGNED NOT NULL,
  parts_red TINYINT UNSIGNED NOT NULL,
  parts_yellow TINYINT UNSIGNED NOT NULL,
  parts_blue TINYINT UNSIGNED NOT NULL,
  total_litres DECIMAL(6,1) NOT NULL,
  result_hex CHAR(7) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (owner_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rate_limits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (client_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
