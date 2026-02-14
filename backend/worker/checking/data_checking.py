import trafilatura
import mysql.connector
import json
from datetime import datetime
import os
from dotenv import load_dotenv

def process_articles(db_connection):
    """Complète les champs manquants des articles avec Trafilatura, sans écraser les données existantes."""
    cursor = db_connection.cursor(dictionary=True)

    # Sélectionne uniquement les articles incomplets
    cursor.execute("""
        SELECT id, url, author, url_to_image, published_at, title, description, category, langage
        FROM articles
        WHERE url_to_image IS NULL OR url_to_image = ''
           OR author IS NULL OR author = ''
           OR published_at IS NULL
           OR title IS NULL OR title = '' 
           OR description IS NULL OR description = ''
           OR category IS NULL OR category = '' OR category = 'general'
    """)
    articles = cursor.fetchall()

    if not articles:
        print("Aucun article incomplet trouvé.", flush=True)
        cursor.close()
        return

    for article in articles:
        article_id = article["id"]
        url = article["url"]
        print(f"[{article_id}] Vérification : {url}", flush=True)

        try:
            downloaded = trafilatura.fetch_url(url)
            if not downloaded:
                print(f"Téléchargement impossible pour l'article {article_id}.", flush=True)
                continue

            result = trafilatura.extract(downloaded, with_metadata=True, output_format="json")
            if not result:
                print(f"Extraction vide pour l'article {article_id}.", flush=True)
                continue

            data = json.loads(result)

            # Préparation des champs à mettre à jour
            updates = {}

            if not article.get("title"):
                title = data.get("title")
                if title:
                    updates["title"] = title

            if not article.get("description"):
                # On utilise l'extrait (excerpt) comme solution de repli pour la description.
                description = data.get("description") or data.get("excerpt")
                if description:
                    updates["description"] = description

            if not article.get("category") or article.get("category") == 'general':
                # On utilise le champ 'category' dédié de Trafilatura s'il existe.
                category = data.get("category")
                if category:
                    updates["category"] = category

            if not article["url_to_image"]:
                image = data.get("image") or "non disponible"
                updates["url_to_image"] = image

            if not article["author"]:
                author = data.get("author") or "non disponible"
                updates["author"] = author

            if not article["published_at"]:
                date_str = data.get("date")
                date = None
                if date_str:
                    try:
                        date = datetime.fromisoformat(date_str.replace("Z", "+00:00"))
                    except Exception:
                        pass
                if date:
                    updates["published_at"] = date
                else:
                    print(f"→ Date non disponible pour {article_id}", flush=True)

            # Mise à jour de la langue si elle est manquante
            if not article.get("langage"):
                lang = data.get("langage")
                if lang:
                    updates["langage"] = lang
            # Si rien à mettre à jour
            if not updates:
                continue

            # Construction dynamique de la requête UPDATE
            set_clause = ", ".join([f"{col} = %s" for col in updates.keys()])
            values = list(updates.values()) + [article_id]
            query = f"UPDATE articles SET {set_clause} WHERE id = %s"
            cursor.execute(query, values)

            print(f"Article {article_id} mis à jour ({', '.join(updates.keys())}).", flush=True)

        except Exception as e:
            print(f"Erreur article {article_id}: {e}", flush=True)

    db_connection.commit()
    cursor.close()
    print("Mise à jour terminée.", flush=True)


if __name__ == "__main__":
    load_dotenv()
    try:
        conn = mysql.connector.connect(
            host=os.getenv("DB_HOST"),
            user=os.getenv("DB_USER"),
            password=os.getenv("DB_PASSWORD"),
            database=os.getenv("DB_NAME")
        )
        process_articles(conn)
        conn.close()
        print("Traitement terminé.", flush=True)
    except mysql.connector.Error as err:
        print(f"Erreur de base de données: {err}", flush=True)
