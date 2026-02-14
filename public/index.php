<?php
    $pageTitle = 'Page d\'accueil';
    $index_page = True;
    require_once __DIR__ . '/../templates/partials/meta.php';
    require_once __DIR__ . '/../backend/src/database.php';
    $pdo = connectDB();

    function search(PDO $pdo): array {
        // Fonction qui permet de traiter les recherches : vérifie la présence d'un argument dans l'url et récupère les articles associés en conséquence.
        // Si aucun article correspondant n'a été trouvé, on exécute la fonction js pour afficher le message.
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = htmlspecialchars($_GET['search']);

        try {
            $sql = "SELECT *, 
                           MATCH(title, description, summary, source) AGAINST(:search IN NATURAL LANGUAGE MODE) AS relevance
                    FROM articles
                    WHERE MATCH(title, description, summary, source) AGAINST(:search IN NATURAL LANGUAGE MODE)
                    ORDER BY relevance DESC, published_at DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['search' => $search]);
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($articles)) {
                // Retourne une liste vide (qui permettra d'afficher le message "articles pas trouvés")
                return [];
            }

            return $articles;

        } catch (PDOException $e) {
            // Si pas d’index FULLTEXT
            echo '<div id="message_search" class="row p-0 m-0">
                    <div class="col-2"></div>
                    <div class="col-8">
                        <div class="alert alert-danger" role="alert">
                            La recherche n\'est pas disponible (FULLTEXT manquant).
                        </div>
                    </div>
                    <div class="col-2"></div>
                  </div>';
            return [];
        }

        } else {
            $sql = "SELECT * FROM articles ORDER BY published_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
}
?>
<script>
    function pas_trouve() {
        // Fonction pour afficher le message "Aucun article correspondant à la recherche" si aucun article n'est retourné
        let messageErreur = document.querySelector('#message_erreur');
        messageErreur.innerHTML = '';
        messageErreur.className = 'd-block d-xxl-none col-2';

            messageErreur.className = 'col-12';
            messageErreur.innerHTML = `
            <div id="message_search" class="row p-0 m-0">
                <div class="col-2"></div>
                <div class="col-8">
                    <div class="alert alert-danger" role="alert">
                        Aucun article correspondant n'a été trouvé ...
                    </div>
                </div>
                <div class="col-2"></div>
            </div>
        `;
    }
</script>
<body class="d-flex flex-column min-vh-100">

    <?php    
    // Récupération des articles initiaux (+ gestion du message "pas trouvé")
    $articles = search($pdo);
    if ($articles === []){
        $is_not_found = True; 
    }
    
    require_once __DIR__ . "/../templates/partials/header.php"; ?>

    <div class="container-fluid flex-fill pt-5 p-0">
        <div class="row m-0 p-0 gx-10" id="main-container">
            <div class="col-2 col-xxl-1"><!-- Boite qui sert de paddng --></div>
            <div class="col-8 col-xxl-5" id="articles-left">
                <ul class="list-group">
                    <?php
                    $i = 0;
                    foreach ($articles as $article) {
                        if ($i % 2 === 0) include __DIR__ . '/../templates/partials/article_card.php';
                        $i++;
                    }
                    ?>
                </ul>
            </div>
            <div class="d-block d-xxl-none col-2" id="message_erreur"><!-- Boite qui sert de paddng --></div>
            <?php
            if (isset($is_not_found) && $is_not_found === True){
                echo "<script>pas_trouve();</script>";
            }
            ?>

            <div class="d-block d-xxl-none col-2"><!-- Boite qui sert de paddng --></div>

            <div class="col-8 col-xxl-5" id="articles-right">
                <ul class="list-group">
                    <?php
                    $i = 0;
                    foreach ($articles as $article) {
                        if ($i % 2 === 1) include __DIR__ . '/../templates/partials/article_card.php';
                        $i++;
                    }
                    ?>
                </ul>
            </div>
            <div class="col-2col-xxl-1"><!-- Boite qui sert de paddng --></div>

        </div>
    </div>

    <?php
    require_once __DIR__ . "/../templates/partials/footer.php";
    ?>

<?php $json = json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<script>
    // 1- Partie du code qui contient les fonctions de trie et d'affichage
    // On passe la liste articles en json pour traitement js :
    let data = <?php echo $json; ?>;

    let originalCards = {};
    document.querySelectorAll(".list-group-item").forEach(card => {
        originalCards[card.id] = card;
    });

    function filtres_articles(categories, date_order){
        // Fonction qui applique les filtres de catégorie et de tri de date à la liste articles
        let article_to_return = [];
        data.forEach(article => {
        // On parcourt les articles.
        if (categories.length > 0){
            // On vérifie s'il ont une catégorie en commun avec une catégorie de la liste souhaitée :
            // Si oui, on l'ajoute à la liste d'articles à retourner :
                for (let cat of categories){
                    if (article["category"] == cat) {
                        article_to_return.push(article);
                    };
                };
            } else {
                // Si aucune catégorie cochée, on ajoute tous les articles
                article_to_return.push(article);
            }
        });

        // Tri par date
        // Trie le tableau `article_to_return` en fonction de la date de publication
        article_to_return.sort((a, b) => {
            // Convertit les chaînes `published_at` des articles a et b en objet Date
            let dateA = new Date(a.published_at);
            let dateB = new Date(b.published_at);
            
            if (date_order === "asc") {
                // Tri croissant : les dates les plus anciennes viennent avant les plus récentes
                // La soustraction dateA - dateB renvoie :
                //   < 0 si dateA < dateB (donc a avant b)
                //   > 0 si dateA > dateB (donc a après b)
                return dateA - dateB;
            } else {
                // Tri décroissant : les dates les plus récentes viennent avant les plus anciennes
                // La soustraction dateB - dateA renvoie :
                //   < 0 si dateB < dateA (donc a avant b)
                //   > 0 si dateB > dateA (donc a après b)
                return dateB - dateA;
            }
        });

        showFilteredArticles(article_to_return);
    }
    
    function showFilteredArticles(article_to_return) {
        // Fonction pour afficher les card des articles ou message d'erreur en fonction de l'argument retourné par la fonction filtres_articles   
        let messageContainer = document.getElementById("message_erreur");
        let leftContainer = document.querySelector("#articles-left ul.list-group");
        let rightContainer = document.querySelector("#articles-right ul.list-group");

        // Réinitialiser message
        messageContainer.innerHTML = '';
        messageContainer.className = 'd-block d-xxl-none col-2';

        // Vider les conteneurs
        leftContainer.innerHTML = '';
        rightContainer.innerHTML = '';

        if (article_to_return.length === 0) {
            messageContainer.innerHTML = `
                <div class="row p-0 m-0">
                    <div class="col-2"></div>
                    <div class="col-8">
                        <div class="alert alert-danger" role="alert">
                            Aucun article correspondant n'a été trouvé ...
                        </div>
                    </div>
                    <div class="col-2"></div>
                </div>
            `;
            messageContainer.className = 'col-12';
            return;
        }

        // Réordonner et réafficher les cartes triées
        article_to_return.forEach((article, index) => {
            let card = originalCards[article.id];
            if (card) {
                card.classList.remove("d-none"); // s'assurer qu'elle est visible
                if (index % 2 === 0) leftContainer.appendChild(card);
                else rightContainer.appendChild(card);
            }
        });
    }

    // 2- Partie du code qui gère la détection d'événements dans les dropdown.
    // Sélection des éléments
    let checkboxes = document.querySelectorAll(".form-check-input");
    let sortAsc = document.getElementById("sort-date-asc");
    let sortDesc = document.getElementById("sort-date-desc");

    // Variables pour stocker les filtres
    let categories = [];
    let date_order = "desc"; // valeur par défaut

    // Fonction pour récupérer les catégories cochées et appeler filtres_articles
    function updateFilters() {
        categories = Array.from(checkboxes)
                        .filter(b => b.checked)
                        .map(b => b.value);

        // Appel de la fonction de filtrage avec les valeurs à jour
        filtres_articles(categories, date_order);
    }

    // Détecter un changement sur les checkboxes
    checkboxes.forEach(box => {
        box.addEventListener("change", updateFilters);
    });

    // Détecter le clic sur les liens de tri
    sortAsc.addEventListener("click", (e) => {
        e.preventDefault();
        date_order = "asc";
        updateFilters();
    });

    sortDesc.addEventListener("click", (e) => {
        e.preventDefault();
        date_order = "desc";
        updateFilters();
    });

</script>

<style src="../public/assets/css/style.css" type="css"></style>
</body>
</html>