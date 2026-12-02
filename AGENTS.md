# AGENTS.md — Thème WordPress

Thème WordPress (FSE) avec deux pipelines de build distincts :
- **assets globaux**, compilés avec CodeKit
- **blocks Gutenberg**, compilés avec npm et @wordpress/scripts

## Identité du projet (lue dans `style.css`, jamais codée en dur)
Avant d'écrire du code, lire l'en-tête de `style.css` à la racine du thème :
```bash
grep -iE '^\s*\*?\s*(Theme Name|Text Domain|Requires at least|Requires PHP):' style.css
```

| Valeur | Source / règle de dérivation | Exemple (`Text Domain: psy-berri`) |
|---|---|---|
| Text domain | `Text Domain` de `style.css` | `psy-berri` |
| Namespace blocks | = text domain | `psy-berri/carte` |
| Classes CSS de blocks | `.wp-block-{text-domain}-{slug}` | `.wp-block-psy-berri-carte` |
| Préfixe PHP (fonctions, hooks, handles) | text domain, tirets → underscores | `psy_berri_register_blocks()` |
| Préfixe des constantes | préfixe PHP en majuscules | `PSY_BERRI_VERSION` |
| Classes PHP | préfixe en PascalCase | `Psy_Berri_Assets` |
| Cibles minimales WP / PHP | `Requires at least` / `Requires PHP` de `style.css` | WP 7.0 / PHP 8.2 |

- Si `Text Domain` est absent de `style.css` : **s'arrêter et le demander**. Ne jamais le déduire du nom du dossier ni l'inventer.
- Dans ce fichier et dans les skills, `<textdomain>`, `<namespace>` et `<prefix>` désignent ces valeurs.

## Langue
| Clé | Valeur |
|---|---|
| Langue du site | Français, unilingue (sauf mention contraire du projet) |
| Langue source des chaînes i18n | **Français**, ex. `__( 'Lire la suite', '<textdomain>' )` |

## Versionnement
- Git n'est pas utilisé sur tous les projets. Ne jamais supposer qu'un dépôt existe : vérifier la présence de `.git` avant toute commande `git`.
- Aucune politique de commit n'est prédéfinie. Ne jamais commiter, ni proposer d'ajouter ou de retirer les dossiers `build/` du suivi, sans demande explicite.
- Sans Git, les vérifications de fichiers modifiés se font par dates de modification (`find -newer`) ou par comparaison avec une sauvegarde.

<!--
## Environnements (à remplir pour chaque projet)
| | Local | Staging | Production |
|---|---|---|---|
| URL | `________` | `________` | `________` |
| Hébergeur / outil | Local (Flywheel) | `________` | `________` |
| Accès WP-CLI / SSH | oui | `________` | `________` |
| Déploiement | — | `________` (Git, push/pull hébergeur, SFTP…) | `________` |
-->

## Sécurité des environnements
- Les clés et secrets propres à un environnement vont dans `wp-config-local.php`, inclus depuis `wp-config.php` et exclu du déploiement (`.gitignore` si Git, fichier d'exclusion de l'hébergeur).
- Aucune action destructive (base de données, désactivation de plugins, suppression) en production. Tester en staging, après un `wp db export`.

## Plugins tiers du projet
| Plugin | Rôle | Notes |
|---|---|---|
| `________` | | |

- Ne jamais modifier le code d'un plugin tiers : passer par ses hooks, filtres et API.
- **Ne rien inventer** : n'affirmer qu'une fonction, un hook, une option ou un écran d'admin d'un plugin existe qu'après l'avoir vérifié dans son code (`wp-content/plugins/…`) ou dans sa doc officielle. Si ce n'est pas vérifiable, le dire explicitement.

## Arborescence
```
functions.php · style.css · theme.json
templates/ · patterns/ · styles/ · inc/
assets/
  src/    ← sources CodeKit (scss/, js/, css/, images/, fonts/, videos/, other/)
  build/  ← GÉNÉRÉ par CodeKit, c'est ce qu'on enqueue
blocks/
  package.json
  src/<block>/   ← block.json, index.js, view.js, render.php, style.scss, editor.scss
                    (index.css, style-index.css, editor.css = générés)
  build/         ← GÉNÉRÉ par npm (assets, blocks-manifest.php, copies PHP)
```

## Règles absolues
1. **Ne jamais éditer à la main** `assets/build/**`, `blocks/build/**`, ni les `.css` générés dans `blocks/src/<block>/`.
2. **PHP** : sanitize tout input, escape tout output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Préfixer fonctions, hooks, handles et classes avec `<prefix>`. Mettre la logique métier dans `inc/`, pas dans les templates.
3. **CSS** : utiliser les presets `theme.json` via `var(--wp--preset--…)`. Aucune valeur en dur quand un preset existe.
4. **i18n** partout, chaînes source en français, text domain `<textdomain>`.
5. Les blocks sont enregistrés depuis `blocks/build` (manifest), jamais depuis `blocks/src`.
6. **Pas de page builder** (Elementor, Divi, etc.). Utiliser l'éditeur natif, FSE et les blocks.
7. **Avant de créer un block custom**, vérifier si une variation de style ou une block variation d'un block core suffit.

## Conformité (Québec)
- **Loi 25** : aucun script de suivi (GA4, Meta Pixel, etc.) ne se charge avant le consentement explicite.
- **Accessibilité** : viser WCAG 2.1 AA. Pour un client public ou paragouvernemental, appliquer le standard gouvernemental québécois (SGQRI 008).

## Commandes
- Blocks : `cd blocks && npm run start` (dev) ou `npm run build` (prod).
  Les scripts appellent `wp-scripts … --blocks-manifest --webpack-copy-php --experimental-modules`.
- Assets globaux : CodeKit surveille `assets/src/**`. Il n'y a pas de commande CLI.
- Versionning des enqueues : `filemtime()` en dev, version de release en prod.

## Skills associées
- `figma-to-theme-json` : générer ou mettre à jour `theme.json` depuis les tokens Figma
- `wp-theme-json-css` : écrire du CSS ou SCSS avec les presets
- `wp-new-block` : créer un block, une variation de style ou une block variation
- `wp-delivery-check` : vérifications avant livraison
- `wp-diagnostic` : diagnostiquer un problème sur un site existant (perf, accès, sécurité, erreurs)
