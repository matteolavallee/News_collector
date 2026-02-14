<?php

date_default_timezone_set('Europe/Paris');

function log_init(){
    // Fonction d'initialisation à exécuter au début de tout fichier qui utilise la fonction write_log()
    $date = date("Y-m-d-H-i-s");
    // Créer le fichier sous la forme :
    $nom = "$date.log";
    // Récupérer le nom du fichier courant
    $curent_file_name = basename($_SERVER['SCRIPT_FILENAME'],'.php');
    // Ecrire :
    $data = "Log de l'exécution de [".basename($curent_file_name) . "] " .date('\l\e Y-m-d \à H\hi') . ": \n\n";
    // Avant de créer le fichier, on crée le dossier dans lequel il sera placé :
    $logDir = __DIR__ . "/../../data/logs/".$curent_file_name."/";
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    // Créer $destination : ../data/logs/fichier-courant / $nom.log :
    $destination = $logDir.$nom;
    file_put_contents($destination, $data);
    // Retourner une variable globale $destination
    return $destination;
}

function write_log($message, $status = "INFO"){
    // Fonction pour écrire un message dans un fichier log correspondant.
    // Différents types de status : INFO ; DEBUG ; WARN ; CRITICAL ; SUCCESS 
    // Récupérer la variable global $destination
    global $destination;
    // Résupérer l'heure :
    $date = date("H\hi s\s");
    // Ecrire une nouvelle ligne :
    // [date] [$status]
    $data = "[$date] [$status]  \n$message\n\n";
    file_put_contents($destination, $data, FILE_APPEND);
}
