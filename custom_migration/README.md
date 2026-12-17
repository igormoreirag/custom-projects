# Custom Migration

## Migrate Taxonomy Terms

### From: Categories and tags Content CT

- Migrate Categories Taxonomy terms:

   1. `ddev drush mim --group=custom_migration upgrade_d7_taxonomy_term_translation_set`
   2. `ddev drush mim --group=custom_migration upgrade_d7_taxonomy_term_categories`
   3. `ddev drush mim --group=custom_migration upgrade_d7_taxonomy_term_blog_categories`
   4. `ddev drush mim --group=custom_migration upgrade_d7_taxonomy_term_tags`


- If needed, migrate rollback:
  - `ddev drush mr upgrade_d7_taxonomy_term_categories`
  - `ddev drush mr upgrade_d7_taxonomy_term_tags`

## Migrate to People and Research CT

### From: Authors and Research Content CT

- Migrate Authors CT nodes:
  5. `ddev drush mim --group=custom_migration upgrade_d7_node_complete_authors`
  6. `ddev drush mim --group=custom_migration upgrade_d7_node_complete_blog`
      #### Some old "blog categories" share the same name of the "category",
      #### so we need to update the nodes from the
      #### old blog categories to the new ones.
  7. `ddev drush custom_migration:update_commentary_nodes`
  8. `ddev drush mim --group=custom_migration upgrade_d7_node_complete_research`
  9. `ddev drush mim --group=custom_migration upgrade_d7_node_complete_article`

- If needed, migrate rollback:
  - `ddev drush mr upgrade_d7_node_complete_authors`
  - `ddev drush mr upgrade_d7_node_complete_research`
  - `ddev drush mr upgrade_d7_node_complete_article`
  - `ddev drush mr upgrade_d7_node_complete_blog`

## To update the migrations

- `ddev drush mim --update --group=custom_migration upgrade_d7_taxonomy_term_categories`
- `ddev drush mim --update --group=custom_migration upgrade_d7_taxonomy_term_tags`
- `ddev drush mim --update --group=custom_migration upgrade_d7_node_complete_authors`
- `ddev drush mim --update --group=custom_migration upgrade_d7_node_complete_article`
- `ddev drush mim --update --group=custom_migration upgrade_d7_node_complete_blog`
- `ddev drush mim --update --group=custom_migration upgrade_d7_node_complete_research`

## After the migration

- After the migrate, uninstal the module to update the pathalias language.

## MAINTAINERS

Current maintainers for Drupal 11:

Igor Goncalves (igorgoncalves) - https://www.drupal.org/u/igorgoncalves
