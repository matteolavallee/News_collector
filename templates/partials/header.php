<nav class="navbar navbar-expand-lg bg-dark" data-bs-theme="dark">
  <div class="container-fluid">
    <a class="navbar-brand text-light" href="../../public/index.php">News Collector</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
            aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav mb-2 mb-lg-0 w-100 flex-lg-row align-items-lg-center">

        <div class="ms-lg-auto d-flex flex-column flex-lg-row align-items-lg-center">

          <?php if (isset($index_page) && $index_page === True){
                  require_once("../templates/partials/dropdown_tri.php");
                }
          ?>

          <!-- Barre de recherche -->
          <li class="nav-item mt-2 mt-lg-0">
            <form class="d-flex" role="search" id="searchbar" method="GET">
              <input class="form-control me-2 bg-white text-dark" type="search" placeholder="Search" aria-label="Search" name="search">
              <button class="btn btn-outline-light" type="submit">Search</button>
            </form>
          </li>

        </div>
      </ul>
    </div>
  </div>
</nav>


<script>
  const dropdown = document.getElementById('dropdown-categories');
  dropdown.addEventListener('click', function (e) {
    e.stopPropagation();
  });
</script>