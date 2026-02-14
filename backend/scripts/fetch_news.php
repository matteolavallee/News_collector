<?php
require_once(__DIR__ . '/../src/database.php');
require_once(__DIR__ . '/../src/logger.php');
require_once(__DIR__ . '/../src/utils.php');
// Fonction pour les logs :
$destination = log_init();
global $destination;

// Configuration du gestionnaire d'erreurs pour centraliser les logs.
// Capturer toutes les erreurs PHP
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    write_log("PHP Error [$errno] $errstr in $errfile on line $errline", "ERROR");
});

// Capturer toutes les exceptions non attrapées
set_exception_handler(function($exception) {
    write_log("Uncaught Exception: " . $exception->getMessage(), "ERROR");
});


function request($category, $PageSize){
    // Fonction pour récupérer les X derniers articles de Y catégorie.
    // Paramètres : $category = nom de la catégorie d'articles à récupérer
    // $PageSize = nombre entier ui défini le nombre d'articles à récupérer.
    // La fonction retourne 'data', un dictionnaire qui contient tous les articles récupérés et leurs métadonnées (qui seront traitées dans la fonciton fetch_and_store_metadata)
    // Avant de return, si les articles sont valides, la fonction fetch_and_store_metadata est exécutée avec $data comme arguments.
    $params = [
        "category" => $category,
        "country" => "us",
        "sortBy" => "publishedAt",
        "pageSize" => $PageSize,
        "apiKey"=> getenv('NEWSAPI_KEY')
    ];
    write_log("Paramètres de requête :");
    write_log(print_r($params, true), "DEBUG");

    $url = "https://newsapi.org/v2/top-headlines?".http_build_query($params);

    // Inintialisation de la requête
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "User-Agent: Mozilla/5.0\r\n"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    // Gestion des erreurs éventuelles
    if ($response === false) {
        write_log("Erreur cURL : " . curl_error($ch));
    } else {
        $data = json_decode($response, true);
        if ($data && isset($data['articles']) && $data['status'] === 'ok') {
            // On store tout dans la db :
            write_log("--- Data : aucune erreur ---");
            write_log(print_r($data, true), "DEBUG");
            fetch_and_store_metadata($data, $category);
        }
    }

    curl_close($ch);

    return $data;
}

function fetch_and_store_metadata($data, $category){
    // Fonction qui prend en argument le tableau d'articles $data obtenus dans la fonction request() 
    // ainsi que le nom de la catégorie associée (celle-ci ne se trouvant pas dans les métadonnées des articles) et les insère dans la db. 
    $articles = $data['articles'];
    try {
        // Création d'une instance PDO
        $pdo = connectDB();

        foreach ($articles as $article) {
            $source = $article['source']['name'];
            $author = $article['author'];
            $title = $article['title'];
            $description = $article['description'];
            $url = $article['url'];
            $urlToImage = $article['urlToImage'];
            $publishedAt = $article['publishedAt'];
            $summary = "Loading..."; // Valeur par défaut pour le résumé

            // Vérification de l'URL
            if (!is_url_valid($url)) {
                continue;
            }

            // Requête préparée pour insérer l'article
            $sql = "INSERT INTO articles (source, author, title, description, url, url_to_image, published_at, category, summary)
                    VALUES (:source, :author, :title, :description, :url, :url_to_image, :publishedAt, :category, :summary)";
            $stmt = $pdo->prepare($sql);
            // Exécution avec les variables liées
            $stmt->execute([
                ':source' => $source,
                ':author' => $author,
                ':title' => $title,
                ':description' => $description,
                ':url' => $url,
                ':url_to_image' => $urlToImage,
                ':publishedAt' => $publishedAt,
                ':category' => $category,
                ':summary' => $summary
            ]);
        }
        write_log("---Fin de l'insertion des métadonnées---");
    } catch (PDOException $e) {
        write_log("Erreur de connexion ou d'exécution : " . $e->getMessage(), "ERROR");
    }
}

function is_url_valid($url) {
    // Fonction pour vérifier si l'url spécifiée retourne une erreur du type 400. Retourne false si c'est le cas, true le cas échéant.
    // Initialisation de cURL
    $ch = curl_init($url);
    
    curl_setopt($ch, CURLOPT_NOBODY, true); //true signifie que curl ne récupère que les headers HTTP, pas le corps de la page.
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // suivre les redirections
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // timeout 10 secondes
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; MyScraper/1.0)'); // user-agent pour éviter certains blocages
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // ignorer la vérif SSL si nécessaire

    // Exécution de la requête
    curl_exec($ch);

    // Récupération du code HTTP
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // Fermeture de la session
    curl_close($ch);

    // On considère que les erreurs 4xx invalident l'URL
    if ($http_code >= 400 && $http_code < 500) {
        write_log("URL invalide, code HTTP : $http_code pour l'URL : $url", "ERROR");
        return false;
    }
    return true;
}


function main(){
    // Fonction générale qui contient tout le processus de récupération des données.
    // A exécuter régulièrement en production :
    $categories = [
    "business",
    "entertainment",
    "health",
    "science",
    "sports",
    "technology"
    ];

    foreach ($categories as $cat) {
        // Récupération et insertion des articles :
        write_log("---Récupération et insertion des articles---");
        request($cat, 4); 
        write_log("---Fin de la récupération---");
        // Une fois cette fonction exécutée, les articles ont été récupérés, stockés dans la db.
        // On va donc exécuter les workers Python pour scraper le contenu et générer les résumés.
    }

    // --- Exécution des workers Python ---

    // Script python pour vérifications de la validité des données (si pas d'image, auteur ou autre, on récupère avec Trafilatura)
    write_log("---Worker pour vérification des données ---");
    $script = __DIR__ . "/../worker/checking/data_checking.py";
    exec_python($script); // Fonction qui vient de "../backend/function_serv.php");
    
    // On exécute le python qui va permettre de déterminer si les articles sont récents ou non :
    write_log("---On exécute le traitement temporel---");
    $script = __DIR__ . "/../worker/ai/analyze_recency.py";
    exec_python($script);
    
    // Génération des résumés. Ce script lit queue_urls.json, scrape, résume et écrit le résultat dans des fichiers.
    write_log("---Lancement du worker Python pour le résumé des articles---");
    $script = __DIR__ . "/../worker/ai/article_summarizer.py";
    exec_python($script);

    write_log("Fin du programme !");
}
    // Les scripts Python s'occupent de l'ensemble du traitement post-collecte :
    // 1. `article_summarizer.py` : génère le résumé des articles marqués 'Loading...'.
    // 2. `analyze_recency.py` : analyse la récence et la pertinence des articles marqués 'pending'.
    // Le script `summary_of_the_day.py` est maintenant autonome et peut être exécuté séparément (par exemple, une fois par jour)
    // pour générer le résumé quotidien à partir des articles de la veille déjà traités.

main();