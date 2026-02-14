<li class="list-group-item p-0 mb-3 border-0" id="<?php echo $article["id"]?>">
    <div class="card text-bg-light">

        <div class="row">
            <div class="col-lg-4 col-12">
                <?php 
                    $urlToImage = $article['url_to_image'] ?? '';
                    if ($urlToImage !== '') {
                        // Extraction du paramètre 'src' si présent
                        if (preg_match('/[?&]src=([^&]+)/', $urlToImage, $matches)) {
                            $urlToImage = urldecode($matches[1]);
                        }
                    }
                ?>
                <?php if ($urlToImage !== ''): ?>
                    <img src="img_proxy.php?url=<?= rawurlencode($urlToImage) ?>" class="img-fluid h-100 object-fit-cover img-left-lg" alt="Image de l'article">
                <?php else: ?>
                    <p>pas d'url</p>
                <?php endif; ?>
            </div>

            <div class="col-lg-8 col-12">
                <div class="card-body">
                    <h5 class="card-title"><?= isset($article['title']) ? htmlspecialchars($article['title']) : '' ?></h5>
                    <p class="card-text"><?= isset($article['description']) ? htmlspecialchars($article['description']) : '' ?></p>

                    <p class="card-text">
                        <small class="text-muted">
                            Auteur: <?= isset($article['author']) ? htmlspecialchars($article['author']) : 'Inconnu' ?> |
                            Source: <?= isset($article['source']) ? htmlspecialchars($article['source']) : '' ?> |
                            Publié le: <?= isset($article['published_at']) ? date('d/m/Y H:i', strtotime($article['published_at'])) : '' ?>
                        </small>
                    </p>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= isset($article['url']) ? htmlspecialchars($article['url']) : '#' ?>" class="btn btn-outline-secondary" target="_blank">Lire l'article original</a>
                    </div>    
                </div>
            </div>
        </div>

        <div class="card-footer">
            <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSummary<?= isset($article['id']) ? $article['id'] : '' ?>" aria-expanded="false" aria-controls="collapseSummary<?= isset($article['id']) ? $article['id'] : '' ?>">
                Afficher le résumé
            </button>
            <div class="collapse" id="collapseSummary<?= isset($article['id']) ? $article['id'] : '' ?>">
                <p class="card-text" style="text-align: justify"><?= isset($article['summary']) ? htmlspecialchars($article['summary']) : '' ?></p>
            </div>
        </div>
    </div>
</li>