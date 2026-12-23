CHANGELOG
=========

2.1.0 (2026-12-23)
------------------

### Changed

- Écriture atomique du fichier : les valeurs sont écrites dans un fichier temporaire du même répertoire, renommé ensuite sur la cible. Un lecteur concurrent (autre requête, autre processus d'une suite de tests en parallèle) ne voit plus jamais un fichier vide ou partiel, que Valuestore prenait sans erreur pour un magasin vide. Droits, propriétaire et groupe du fichier conservés, lien symbolique suivi, écriture en place comme avant si le répertoire n'est pas inscriptible ou si le processus ne peut pas donner au temporaire le propriétaire et le groupe du fichier
