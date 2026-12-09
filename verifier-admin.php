<?php

$db = new PDO('sqlite:database/clinique.sqlite');

$hash = password_hash('ChangeMoi123!', PASSWORD_DEFAULT);

$stmt = $db->prepare(
    'UPDATE utilisateur SET mot_de_passe = ? WHERE nom_utilisateur = ?'
);

$stmt->execute([$hash, 'admin']);

echo "Mot de passe administrateur réinitialisé.\n";
