"""
Ce script est un worker Python chargé d'analyser la récence et la pertinence des articles.
Son fonctionnement est le suivant :
1. Il se connecte à la base de données MySQL et sélectionne les articles dont le statut 'is_recent' est 'pending'.
2. Pour chaque article, il télécharge le contenu de la page web via son URL avec Trafilatura.
3. Si du contenu est extrait, il le transmet à un modèle de langage (Ollama) pour analyse.
4. Le LLM détermine si l'article est "recent" ou "old" et répond à une série de questions pour calculer un score de pertinence.
5. Les champs 'is_recent' et 'pertinency' de l'article sont mis à jour dans la base de données.
"""

import ollama
import json
import trafilatura
import mysql.connector
import os
from dotenv import load_dotenv

def analyse_article(data):
    """
    Analyse le contenu d'un article avec Ollama pour déterminer sa récence et sa pertinence.
    Retourne un dictionnaire avec la récence et le score de pertinence.
    """
    try:
        instructions = """
        Tu es un système qui analyse des articles d’actualité. 

        Règles :
        1. Analyse l’article donné.
        2. Détermine la récence de l’article selon ces critères :
        - "recent": l’article parle d’un fait d’actualité des 7 derniers jours.
        - "old": l’article parle d’un événement plus ancien.
        - "unknown": tu ne peux pas déterminer la récence ou si le texte est illisible.
        3. Réponds à la grille de 14 questions fermées par une liste de 0/1 (1 = oui, 0 = non), dans l’ordre exact suivant :

        1. Le contenu de l'article semble-t-il tronqué, incomplet ou bloqué par un paywall (ex: "continuez à lire", "abonnez-vous") ?
        2. L’article traite-t-il d’un événement se déroulant en France et ayant un impact sociétal ou politique récent ?
        3. L’article concerne-t-il la politique française de manière factuelle et vérifiable ?
        4. L’article traite-t-il de l’économie française, de marchés ou d’indicateurs financiers récents ?
        5. L’article parle-t-il d’innovations technologiques, de découvertes scientifiques ou de lancements majeurs ?
        6. L’article concerne-t-il la finance mondiale, les marchés internationaux ou des décisions économiques majeures ?
        7. L’article traite-t-il de géopolitique internationale (conflits, alliances, négociations, traités, sanctions) ?
        8. L’article traite-t-il de divertissement ou de culture populaire de manière factuelle ?
        9. L’article décrit-il un événement récent (moins d’une semaine) ou une information à jour ?
        10. L’article mentionne-t-il des faits concrets, vérifiables et provenant de sources fiables ?
        11. L’article cite-t-il des sources reconnues ou des données vérifiables ?
        12. L’article apporte-t-il une information nouvelle ou un angle inédit sur un sujet ?
        13. L’article a-t-il un impact national ou international significatif ou suscite-t-il un intérêt public important ?
        14. L’article peut-il clairement s’inscrire dans l’une des 4 rubriques principales : France, Tech/Finance, Géopolitique, Divertissement ?

        Format de sortie obligatoire :
        Un objet JSON unique avec deux champs :
        - "recency": "recent", "old" ou "unknown"
        - "answers": une liste de 14 valeurs (0 ou 1)

        Exemple :
        {
        "recency": "recent",
        "answers": [0, 1, 0, 0, 1, 1, 0, 0, 1, 1, 1, 1, 1, 1]
        }

        Ne génère aucune explication, aucun texte hors de ce JSON.

        Article content:\n
        """+ data

        response = ollama.generate(
            model='llama3.1', 
            prompt=instructions
        )

        # Ligne de débug pour afficher la réponse brute du LLM
        print(f"Réponse brute du LLM: {response.get('response', 'N/A')}", flush=True)

        try:
            response_json = json.loads(response["response"])
            if not isinstance(response_json, dict):
                raise TypeError("La réponse JSON n'est pas un dictionnaire.")
        except (json.JSONDecodeError, TypeError) as e:
            print(f"Erreur de parsing JSON: {e}. Réponse reçue:\n{response.get('response', 'N/A')}", flush=True)
            return {"recency": "unknown", "pertinency": 0.0, "is_truncated": 1}

        recency = response_json.get("recency", "unknown").lower()
        answers = response_json.get("answers")

        if recency not in ["recent", "old", "unknown"]:
            print(f"Valeur 'recency' invalide: {recency}", flush=True)
            recency = "unknown"

        if not isinstance(answers, list) or len(answers) != 14:
            print(f"Champ 'answers' invalide ou de mauvaise taille: {answers}", flush=True)
            return {"recency": recency, "pertinency": 0.0, "is_truncated": 1}

        is_truncated = 1
        if isinstance(answers[0], int) and answers[0] in [0, 1]:
            is_truncated = answers[0]

        pertinency = 0.0

        # Vérifie que les 14 réponses de pertinence sont valides (0 ou 1)
        pertinency_answers = answers[1:]
        if all(isinstance(i, int) and i in [0, 1] for i in pertinency_answers):
            pertinency = sum(pertinency_answers) / len(pertinency_answers)
        else:
            print(f"Les valeurs de pertinence dans 'answers' sont invalides: {pertinency_answers}", flush=True)
            is_truncated = 1 # On considère l'analyse comme échouée

        return {
            "recency": recency,
            "pertinency": round(pertinency, 2),
            "is_truncated": is_truncated
        }

    except Exception as e:
        generation_error = (f"Une erreur s'est produite lors de l'analyse de l'article : {e}\n")
        print(generation_error)
        return {"recency": "unknown", "pertinency": 0.0, "is_truncated": 1}


def process_articles(db_connection):
    """
    Récupère, analyse et met à jour les articles de la base de données.
    """
    cursor = db_connection.cursor(dictionary=True)
    cursor.execute("SELECT id, url FROM articles WHERE is_recent = 'pending' AND pertinency = -1.0;")
    articles = cursor.fetchall()

    if not articles:
        print("Aucun article à analyser.", flush=True)
        cursor.close()
        return

    for article in articles:
        article_id = article["id"]
        url = article["url"]
        print(f"Traitement de l'article {article_id} : {url}", flush=True)

        downloaded = trafilatura.fetch_url(url)
        if not downloaded:
            print(f"Erreur: impossible de télécharger {url}")
            continue

        # On demande la sortie en JSON pour pouvoir accéder à l'extrait (excerpt) si besoin
        extracted_data_str = trafilatura.extract(downloaded, output_format='json', include_comments=False)
        extracted_data = json.loads(extracted_data_str) if extracted_data_str else {}
        content = extracted_data.get("text")

        recency = "unknown"
        pertinency = 0.0

        if content and content.strip():
            print(f"Analyse de l'article {article_id} en cours...", flush=True)
            analysis_result = analyse_article(content)
            is_truncated = analysis_result["is_truncated"]

            if is_truncated == 1:
                recency = "paywall"
                pertinency = 0.0
                summary = extracted_data.get("excerpt") or "".strip()
                if not summary:
                    summary = "Pas de résumé disponible."
                print(f"Article {article_id} détecté comme tronqué/paywall.", flush=True)
                cursor.execute(
                    "UPDATE articles SET is_recent = %s, pertinency = %s, summary = %s WHERE id = %s",
                    (recency, pertinency, summary, article_id)
                )
            else:
                recency = analysis_result["recency"]
                pertinency = analysis_result["pertinency"]
                print(f"Résultat pour l'article {article_id}: Récence='{recency}', Pertinence={pertinency}", flush=True)
                cursor.execute(
                    "UPDATE articles SET is_recent = %s, pertinency = %s WHERE id = %s",
                    (recency, pertinency, article_id)
                )
        else:
            print(f"Erreur: Le contenu de l'article {article_id} n'a pas pu être lu.", flush=True)
            recency = "paywall" # Si le contenu est vide, on considère que c'est un échec de lecture (potentiel paywall)
            summary = extracted_data.get("excerpt", "Pas de résumé disponible.").strip() or "Pas de résumé disponible."
            cursor.execute(
                "UPDATE articles SET is_recent = %s, pertinency = 0.0, summary = %s WHERE id = %s",
                (recency, summary, article_id)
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
        print("Traitement de l'analyse des articles terminé.", flush=True)
    except mysql.connector.Error as err:
        print(f"Erreur de base de données: {err}", flush=True)