# Tâche 4 — Dossier de conception (V3)

Le dossier rédigé se trouve dans Claude/Docs (« AgriConseil — Dossier de conception ») ; l'exporter ici en Word ou PDF avant la revue.

## Contenu
- `diagrammes/png/` et `diagrammes/svg/` : les 25 figures (architecture, 5 cas d'utilisation, 4 classes, 6 séquences, 3 états, 3 MCD, 3 MLD).
- `diagrammes/sources/` : sources modifiables.
  - `*.mmd` (Mermaid) : architecture, classes, séquences, états, MLD. Rendu : `./render_mermaid.sh *.mmd` (nécessite `npx @mermaid-js/mermaid-cli`), ou copier le texte sur https://mermaid.live. GitHub affiche aussi les blocs ```mermaid.
  - `uc.py` et `mcd.py` (Graphviz, `dot` requis) : cas d'utilisation et MCD Merise. Lancer `python3 uc.py` / `python3 mcd.py`.
  - `gen_from_sql.py` : relit le script SQL et régénère `MLD*.mmd`, `mld_textuel.md` et `agriconseil.dbml`.
- `base-de-donnees/agriconseil_schema.sql` : modèle physique MySQL 8 (33 tables), base des migrations Laravel.
- `base-de-donnees/agriconseil.dbml` : même schéma, à coller sur https://dbdiagram.io pour l'éditer visuellement.
- `base-de-donnees/mld_textuel.md` : MLD en notation relationnelle (**PK**, #FK).

## Règle
Une modification du modèle se fait d'abord dans `agriconseil_schema.sql`, puis on relance `gen_from_sql.py`,
puis on met à jour l'annexe « Référentiel commun » des trois documents d'architecture.
