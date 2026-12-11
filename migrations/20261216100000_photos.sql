-- Photos : propriétaires, animaux et utilisateurs
ALTER TABLE utilisateurs ADD COLUMN photo TEXT;
ALTER TABLE proprietaires ADD COLUMN photo TEXT;
ALTER TABLE animaux ADD COLUMN photo TEXT;
