# Journal d'utilisation de l'IA

* **Outil utilisé** : Gemini (assistant de développement).
* **Usages principaux** :
  * Génération du squelette initial des entités Doctrine, des fixtures de démonstration et des formulaires Twig/Bootstrap.
  * Structuration du service métier `CirculationService` et des tests d'intégration `KernelTestCase` sous PHPUnit.
  * Résolution des erreurs de mapping Doctrine (colonnes nullables, relations `OneToMany` inverses et contraintes de base de test).
* **Vérification et adaptations manuelles** :
  * Harmonisation des noms de propriétés (`title` vs `titre`, relations `Contribution` $\leftrightarrow$ `Contributeur`).
  * Configuration de la base de test `mediatheque_test` et validation manuelle de tous les parcours (catalogue, guichet, espace adhérent, statistiques et import ISBN).