<?php
$categories = [
    "business",
    "entertainment",
    "health",
    "science",
    "sports",
    "technology"
];
?>
<!-- Dropdown Catégories -->
<li class="nav-item dropdown me-lg-2">
    <a class="nav-link dropdown-toggle text-light" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Catégories
    </a>
    <ul class="dropdown-menu p-2" id="dropdown-categories">
        <?php foreach ($categories as $cat): ?>
            <li>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="<?= $cat ?>" id="cat-<?= $cat ?>">
                    <label class="form-check-label" for="cat-<?= $cat ?>"><?= ucfirst($cat) ?></label>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</li>

<!-- Dropdown Trier par -->
<li class="nav-item dropdown me-lg-3 mt-2 mt-lg-0">
    <a class="nav-link dropdown-toggle text-light" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Trier par...
    </a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="#" id="sort-date-asc">Date croissante</a></li>
        <li><a class="dropdown-item" href="#" id="sort-date-desc">Date décroissante</a></li>
    </ul>
</li>
