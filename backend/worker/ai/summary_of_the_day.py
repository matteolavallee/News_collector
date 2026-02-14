"""
Ce script est un worker Python chargé de générer un résumé de l'actualité de la veille.
Son fonctionnement est le suivant :
1. Il se connecte à la base de données MySQL.
2. Il récupère tous les articles publiés la veille (J-1).
3. Il formate ces articles en une liste JSON et l'injecte dans un prompt pour le LLM.
4. Il demande au LLM (Ollama) de générer un titre, un résumé structuré, un script de podcast et des mots-clés.
5. Il insère la réponse du LLM directement dans la table `summaries_by_day` de la base de données.
"""

import ollama
import json
import datetime
import mysql.connector
import os
from dotenv import load_dotenv

def build_prompt(articles_data):
    """
    Construit le prompt pour le LLM en utilisant les données des articles.
    """
    date = datetime.datetime.now().strftime("%Y-%m-%d %H:%M")
    
    # Convertit la liste de dictionnaires en une chaîne JSON formatée
    data = json.dumps(articles_data, indent=2, ensure_ascii=False)

    instructions = f"""
    You are an advanced AI assistant specialized in generating professional daily news content. 
    Your task is to read a list of news articles in JSON format and produce both:

    1. A **comprehensive, structured, professional summary article** of the day's most important news.
    2. A **full podcast script** based on this article, divided into sections with a presenter-like narration, as if for a professional news broadcast.

    Before generating content, follow these rules:

    1. Each article in the input JSON contains:
    - "titre": title of the article
    - "description": short description
    - "published_at": publication date
    - "auteur": author
    - "source": source
    - "résumé": short summary
    - "contenu": full content
    - "recency": "recent" or "old"
    - "pertinence": score from 0 to 1

    2. Use "recency" and "pertinence" to filter the articles:
    - Only include articles marked as "new" and with high pertinence (close to 1).
    - Ignore "old" or low-pertinence articles.

    3. The summary date is: {date}.

    4. Structure the **article** as follows:
    - **Introduction:** brief overview of the day's main news.
    - **Section 1 – France (Domestic News):** political, economic, entertainment news in France.
    - **Section 2 – Technology and Finance (Global):** major worldwide tech and financial news.
    - **Section 3 – Geopolitics (Global):** key international events or tensions.
    - **Section 4 – Entertainment (Global):** main global entertainment events.

    5. Each section must be a coherent paragraph or multiple paragraphs. **Synthesize information** rather than listing articles. Provide context, background, and relevant details.

    6. The **podcast** should:
    - Be a professional script ready for audio recording.
    - Include an engaging presenter voice, transitions, and structured segments.
    - Reflect the article's content, adapted into spoken form.
    - Be divided into the same sections as the article.
    - Include cues for tone, pacing, and emphasis, as if for a news broadcast.

    7. After the article and podcast:
    - Generate a **short title** ("title") that summarizes the day's news in a concise and professional way.
    - Generate **comma-separated keywords** ("key_words") that form an exhaustive and relevant sample of topics covered in the article, optimized for search and indexing.

    8. Return only a JSON object in this format:

    {{
        "title": "Concise, professional title for the day's news summary",
        "summary_of_the_day": "Full structured summary article covering main news with intro and four sections.",
        "podcast": "Full podcast script with presenter narration, structured segments, and natural transitions.",
        "key_words": "comma-separated keywords reflecting main topics (exhaustive sample)"
    }}

    9. Do not include commentary, explanations, or text outside this JSON structure.

    Here is the JSON containing the articles to analyze:

    {data}
    """


    return instructions

def generate_summary(prompt):
    """Génère le résumé, le podcast et les mots-clés avec Ollama."""
    try:
        response = ollama.generate(
            model='llama3.1',
            prompt=prompt
        )

        try:
            parsed_response = json.loads(response["response"])
        except json.JSONDecodeError:
            print("La réponse n'est pas du JSON valide", flush=True)
            print("Voici la réponse du LLM :", flush=True)
            print("Reponse : ",response["response"], flush=True)
            return "La réponse n'est pas du JSON valide"

        return parsed_response

    except Exception as e:
        generation_error = f"Une erreur s'est produite lors de la génération du résumé : {e}\n"
        print(generation_error, flush=True)
        return None
    
def fetch_articles(db_connection):
    """
    Récupère les articles de la veille depuis la base de données. Prend en argument la connexion à la base de données.
    Retourne une liste d'articles et une liste de sources.
    """
    print("Récupération des articles de la veille...", flush=True)
    cursor = db_connection.cursor(dictionary=True)
    query = "SELECT * FROM articles WHERE DATE(published_at) = UTC_DATE() - INTERVAL 1 DAY;"
    cursor.execute(query)
    articles = cursor.fetchall()
    cursor.close()
    
    if not articles:
        print("Aucun article trouvé pour la date d'hier.", flush=True)
        return [], []

    print(f"{len(articles)} articles récupérés.", flush=True)
    
    formatted_articles = []
    sources = []
    for article in articles:
        formatted_articles.append({
            "titre": article["title"],
            "description": article["description"],
            "published_at": article["published_at"].strftime('%Y-%m-%d %H:%M:%S') if article["published_at"] else None,
            "auteur": article["author"],
            "source": article["source"],
            "résumé": article["summary"],
            "contenu": article["description"], # On utilise la description comme contenu
            "recency": article["is_recent"],
            "pertinence": float(article["pertinency"])
        })
        if article["source"]:
            sources.append(article["source"])
            
    return formatted_articles, list(set(sources))

def save_summary_to_db(db_connection, summary_data, sources):
    """Sauvegarde le résumé généré dans la base de données."""
    print("Sauvegarde du résumé dans la base de données...", flush=True)
    cursor = db_connection.cursor()
    sql = """
        INSERT INTO summaries_by_day (date, content, key_words, podcast, title, sources)
        VALUES (UTC_DATE(), %s, %s, %s, %s, %s)
    """
    source_string = ', '.join(sources)
    
    try:
        cursor.execute(sql, (
            summary_data.get("summary_of_the_day"),
            summary_data.get("key_words"),
            summary_data.get("podcast"),
            summary_data.get("title"),
            source_string
        ))
        db_connection.commit()
        print("Résumé du jour inséré avec succès dans la base de données.", flush=True)
    except mysql.connector.Error as err:
        print(f"Erreur lors de l'insertion dans la base de données: {err}", flush=True)
    finally:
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
        
        articles, sources = fetch_articles(conn)
        if articles:
            prompt = build_prompt(articles)
            summary = generate_summary(prompt)
            if summary and isinstance(summary, dict):
                save_summary_to_db(conn, summary, sources)
        conn.close()
    except mysql.connector.Error as err:
        print(f"Erreur de base de données: {err}", flush=True)