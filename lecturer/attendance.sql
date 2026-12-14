-- Apply once before enabling live attendance. Legacy registers remain read-only.
ALTER TABLE attendance_registers
    ADD COLUMN expires_at DATETIME NULL,
    ADD COLUMN checkin_method ENUM('code', 'self', 'both') NULL,
    ADD COLUMN joining_code CHAR(8) NULL;
