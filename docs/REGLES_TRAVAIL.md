# Règles de travail du binôme

- **Code → GitHub** ; **fichiers Markdown de suivi → GitLab** (dépôt local de l'école).
- Branche `main` toujours fonctionnelle. Une branche par tâche : `feat/clients-liste`, `fix/total-commande`.
- Un membre = une branche = une demande de fusion relue par l'autre membre.
- Commits petits, un par étape ou sous-étape. Format : `type: résumé court` avec `feat`, `fix`, `docs`, `test`, `refactor`.
  Ex. : `feat: liste des clients avec pagination`.
- Ne jamais committer `vendor/` (si le dépôt le permet), la base `storage/*.sqlite`, les logs, ni de mot de passe.
- Avant de pousser : `php -l` sur les fichiers modifiés et `bash tests/scenario.sh`.
- Tout code généré par IA est relu, testé et expliqué par les deux membres, et déclaré dans « Usage de l'IA ».
- Pousser petit à petit, chaque soir de séance ; mettre à jour le journal de séance.
