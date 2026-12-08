
<?php

require __DIR__ . '/vendor/autoload.php';

use App\Model\Utilisateur;
use App\Utils\Config;
use App\Utils\DatabaseFactory;

// Configuration
$configData = require __DIR__ . '/app/config/config.php';
$config = new Config($configData);

// Connexion à la base de données
$db = DatabaseFactory::create($config);

// Création du modèle (cette ligne est indispensable)
$utilisateurModel = new Utilisateur($db);

// Recherche de l'administrateur
$utilisateur = $utilisateurModel->findByIdentifiant('admin');

// Affichage du résultat
var_dump($utilisateur);
