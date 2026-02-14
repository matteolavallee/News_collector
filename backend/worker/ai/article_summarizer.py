"""
Ce script est un worker Python chargé de générer des résumés pour les articles d'actualité.
Son fonctionnement est le suivant :
1. Il se connecte à la base de données MySQL et sélectionne les articles dont le résumé a le statut 'Loading...'.
2. Pour chaque article, il télécharge le contenu de la page web via son URL.
3. Il utilise `trafilatura` pour extraire le texte principal de l'article, en le nettoyant (publicités, menus, etc.).
4. Si du contenu est extrait, il le transmet à un modèle de langage (sur Ollama) pour générer un résumé.
5. Le résumé généré (ou une chaîne vide en cas d'échec) est ensuite inséré dans la colonne 'summary' de l'article correspondant dans la base de données.
"""

import ollama
import trafilatura
import mysql.connector
from dotenv import load_dotenv

def generate_recap(data):
    """Génère un résumé de l'article en utilisant Ollama."""
    try:
        instructions = f"""
            Read the following article and restate its content in your own words, focusing only on the key information and main points.  
            Do not copy sentences or phrasing from the original text.  
            Do not include personal opinions, introductions, or comments.  
            Start directly with the content.

            Article content: {data}
        """
        response = ollama.generate(
            model='llama3.1', 
            prompt = instructions
        )
        return response["response"]
    except Exception as e:
        generation_error = (f"Une erreur s'est produite lors de la génération du résumé : {e}")
        print(generation_error, flush=True)
        return ""
   
def process_articles(db_connection):
    """Récupère et traite les articles nécessitant un résumé."""
    cursor = db_connection.cursor(dictionary=True)
    cursor.execute("SELECT id, url FROM articles WHERE summary = 'Loading...'")
    articles = cursor.fetchall()
    print(articles)
    if not articles:
        print("Aucun article à résumer.", flush=True)
        cursor.close()
        return

    for article in articles:
        article_id = article["id"]
        url = article["url"]
        print(f"Traitement de l'article {article_id} : {url}", flush=True)

        try:
            downloaded = trafilatura.fetch_url(url)
            result = trafilatura.extract(downloaded)
        except Exception as e:
            print(f"Erreur lors du téléchargement de l'URL {url}: {e}", flush=True)
            result = None # Assure que le résumé sera marqué comme vide

        if result and result.strip():
            print(f"Génération du résumé de l'article {article_id} en cours...", flush=True)
            response = generate_recap(result)
        else:
            print(f"Le contenu de l'article {article_id} n'a pas pu être lu ou est vide.", flush=True)
            response = ""

        cursor.execute(
            "UPDATE articles SET summary = %s WHERE id = %s",
            (response, article_id)
        )
    
    db_connection.commit()
    cursor.close()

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
        print("Traitement des résumés terminé.", flush=True)
    except mysql.connector.Error as err:
        print(f"Erreur de base de données: {err}", flush=True)