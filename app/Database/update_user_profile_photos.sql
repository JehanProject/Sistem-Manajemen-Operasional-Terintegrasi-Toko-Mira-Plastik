-- Run once on an existing Mira Plastik database.
ALTER TABLE pengguna
    ADD COLUMN profile_photo VARCHAR(50) NULL AFTER full_name;
