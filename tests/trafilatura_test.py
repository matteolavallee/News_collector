import trafilatura
import json
import os

def test_trafilatura_extraction():
    """
    Teste l'extraction de contenu d'un article avec Trafilatura.
    """
    # URL de l'article à récupérer
    url = "https://www.lemonde.fr/economie/article/2025/11/03/l-economie-du-diamant-naturel-bousculee-par-les-pierres-de-synthese_6651338_3234.html"
    print(f"Tentative de récupération de l'article depuis : {url}\n")

    # 1. Télécharger le contenu de l'URL
    downloaded_content = trafilatura.fetch_url(url)

    if downloaded_content:

        json_output_str = trafilatura.extract(downloaded_content, with_metadata=True, output_format='json')

        output_filename = os.path.splitext(__file__)[0] + '.json'

        if json_output_str:
            data = json.loads(json_output_str)
            with open(output_filename, 'w', encoding='utf-8') as f:
                json.dump(data, f, ensure_ascii=False, indent=4)
            print(f"Le contenu a été extrait et sauvegardé dans : {output_filename}")
        else:
            print("L'extraction n'a retourné aucun contenu.")
    else:
        print(f"Erreur : Impossible de télécharger le contenu de l'URL : {url}")

if __name__ == "__main__":
    test_trafilatura_extraction()