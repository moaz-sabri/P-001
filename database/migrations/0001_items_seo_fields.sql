-- Migration 1: product data for search engines (brand, SKU, availability, specs "name | value" per line).
-- Portable tokens swapped by Migrator::run(): {INT} {TXT}
-- Append-only: never edit or reorder applied migrations. See docs/EXTENDING.md.
ALTER TABLE items ADD COLUMN brand VARCHAR(120) NULL;
ALTER TABLE items ADD COLUMN sku VARCHAR(60) NULL;
ALTER TABLE items ADD COLUMN availability VARCHAR(20) NOT NULL DEFAULT 'in_stock';
ALTER TABLE items ADD COLUMN specs {TXT} NULL;
