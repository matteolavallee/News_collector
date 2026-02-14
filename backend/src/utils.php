<?php

function exec_python($script){ 
    // Fonction pour exécuter du python en backend
    // Elle prend en arguement le chemin du script python
    // Exemple : $script = __DIR__ . "/ai_resume.py";
    // Le python est exécuté avec la méthode proc_open afin d'afficher en direct la sortie python dans les logs
    try{  
            $pythonExecutable = getenv('PYTHON_EXECUTABLE');
            if (!$pythonExecutable || !is_executable($pythonExecutable)) {
                write_log("Le chemin vers l'exécutable Python n'est pas défini ou est invalide. Vérifiez la variable PYTHON_EXECUTABLE dans votre fichier .env.", "CRITICAL");
                return;
            }

            $commande = '"' . $pythonExecutable . '" -u "' . $script . '" 2>&1';

            write_log("--- Lancement de l'exécution de $script ,ce processus peut prendre un certain temps ---");

            // 1. Définir les descripteurs pour les pipes
            $descriptorspec = [
            0 => ["pipe", "r"],  // stdin
            1 => ["pipe", "w"],  // stdout
            2 => ["pipe", "w"]   // stderr
            ];

            $pipes = [];
            $process = proc_open($commande, $descriptorspec, $pipes, dirname($script));

            if (is_resource($process)) {
                // 2. Mettre les pipes de sortie en mode non-bloquant
                fclose($pipes[0]); // On n'envoie rien à stdin, on peut le fermer.

                write_log("_____ Log python _____");

                // 3. Lire la sortie (stdout et stderr combinés) ligne par ligne
                while ($line = fgets($pipes[1])) {
                    // On logue chaque ligne reçue, en enlevant les espaces et sauts de ligne superflus
                    $trimmed_line = trim($line);
                    if (!empty($trimmed_line)) {
                        // On peut essayer de deviner si c'est une erreur pour le log
                        $log_level = (stripos($trimmed_line, 'error') !== false || stripos($trimmed_line, 'traceback') !== false) ? "ERROR_PYTHON" : "DEBUG_PYTHON";
                        write_log($trimmed_line, $log_level);
                    }
                }

                // 4. Nettoyage
                fclose($pipes[1]);
                fclose($pipes[2]);
                $return_var = proc_close($process);

                if ($return_var !== 0) {
                    write_log("Le script Python s'est terminé avec un code d'erreur : $return_var", "CRITICAL");
                }
            } else {
                write_log("Impossible de lancer le processus pour le script '$script'", "CRITICAL");
            }

        } catch (Exception $e) {
            write_log("Exception capturée : " . $e->getMessage(), "ERROR");
        }
        write_log("Fin du script python");
}
