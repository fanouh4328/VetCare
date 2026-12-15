-- Normalisation des statuts de rendez-vous (ancien code « planifie » -> « en_attente »)
UPDATE consultations SET statut = 'en_attente' WHERE statut = 'planifie';
