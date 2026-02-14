# 📰 News Collector (V1)

**News Collector** est une application web d'agrégation et de traitement automatisé de l'actualité. Elle centralise les articles via des API externes, scrappe le contenu pertinent et génère des résumés concis grâce à l'intelligence artificielle (LLM Local via Ollama).

![Badge PHP](https://img.shields.io/badge/PHP-8.2-777BB4) ![Badge Python](https://img.shields.io/badge/Python-3.10-3776AB) ![Badge MySQL](https://img.shields.io/badge/MySQL-Database-4479A1)

> **Note :** Ce projet est la première itération (V1) d'une solution en cours de réécriture complète. Une **V2** basée sur une architecture moderne (FastAPI, PostgreSQL, Next.js, Docker) est actuellement en développement pour transformer ce projet en produit SaaS fini.

## 🎯 Fonctionnalités

* **Agrégation :** Collecte automatique des métadonnées via NewsAPI.
* **Scraping Intelligent :** Récupération du contenu textuel des articles via `Trafilatura` (respect des URLs et sources).
* **IA & Résumés :** Analyse et synthèse des articles via un script Python connectant un modèle Ollama local.
* **Interface de Consultation :** UI responsive pour filtrer les actualités par catégorie, date et pertinence.
* **Système de Logs Personnalisé :** Architecture de logging sur mesure pour tracer l'exécution hybride PHP/Python.

## 📸 Aperçu

<img src="./doc/screenshots/layout_index.png" alt="Interface Accueil" width="600">
<br>
<em>Page d'accueil avec une card pour chaque article.</em>

<br><br>

<img src="./doc/screenshots/category_recap.png" alt="Détail Article" width="600">
<br>
<em>Tri des articles par catégorie et résumé disponible en dessous de chaque article.</em>

## ⚙️ Architecture Technique

Ce projet utilise une architecture hybride **PHP/Python** :

1.  **Backend PHP :** Orchestre la logique métier, gère les appels API (NewsAPI) et sert l'interface utilisateur.
2.  **Base de données MySQL :** Stocke les métadonnées, les liens et les résumés générés.
3.  **Workers Python :** Exécutés en arrière-plan par le PHP via `proc_open` pour les tâches lourdes :
    * `analyze_recency.py` : Filtrage temporel.
    * `article_summarizer.py` : Génération des résumés via LLM.
    * `data_checking.py` : Validation de l'intégrité des données.

### ⚖️ Droits d'auteur et Data
Pour respecter les droits d'auteur, **aucun contenu intégral d'article n'est stocké en base de données**. Seules les métadonnées (titre, URL, image) et le résumé généré par l'IA sont conservés. Le scraping est temporaire et volatile, uniquement destiné au processus de résumés.

## 🚀 Installation et Démarrage

### Prérequis
* Serveur WAMP (PHP 8.2+, MySQL).
* Python 3.10+ installé sur la machine.
* [Ollama](https://ollama.com/) installé et tournant localement (ici, le modèle utilisé est `Llama 3.1`).

### Configuration
1.  **Cloner le repo :**
    ```bash
    git clone https://github.com/matteolavallee/news_collector.git
    ```
2.  **Base de données :**
    Importer le fichier `db/schema_database.sql` dans votre base MySQL.
3.  **Python :**
    Installer les dépendances :
    ```bash
    pip install -r requirements.txt
    ```
4.  **Variables d'environnement :**
    Dupliquer `.env.example` en `.env` et configurer :
    * Identifiants BDD.
    * Clé API NewsAPI.
    * Chemin absolu vers l'exécutable Python (`PYTHON_EXECUTABLE`).
5. **Vérifiez que vous avez bien Ollama d'installé**
    Voir [le site web d'Ollama](https://ollama.com).
    * Installer [Llama 3.1](https://ollama.com/library/llama3.1) avec :
    ```bash
    ollama pull llama3.1
    ```
    

### Lancement
* Lancer le serveur web.
* Exécuter `backend/scripts/fetch_news.php` pour remplir la base avec des articles.
* Accéder à `public/index.php`.


---

### ⚠️ Note sur le projet
> Ce projet est un prototype personnel réalisé en quelques semaines durant ma première année d'études (L1) pour explorer l'intégration de LLM locaux. L'accent a été mis sur l'architecture fonctionnelle plutôt que sur la sécurité ou l'optimisation, ce code n'ayant pas vocation à être utilisé en production. Cette V1 sert de preuve de concept avant une refonte complète sous une stack moderne (FastAPI, Docker, Next.js).

## 🔮 Roadmap vers la V2

Ce projet m'a permis de valider le concept et d'affiner la logique de traitement de l'information. La version 2 est en cours de conception avec pour objectifs :

* **Migration technique :** Passage à une stack **FastAPI (Python)** pour le backend et **Next.js** pour le frontend.
* **Infrastructure :** Conteneurisation complète (**Docker**).
* **Base de données :** Migration vers **PostgreSQL** pour une meilleure gestion des données complexes.
* **Fonctionnalités avancées :** 
    * Génération de podcasts audio (TTS).
    * Comptes utilisateurs et newsletters personnalisées.
    * Moteur de recherche indépendant de NewsAPI pour des news plus pertinentes.