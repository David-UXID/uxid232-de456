# My Cookbook

A PHP and MySQL cookbook project for browsing, creating, and managing recipes.

## Pages

- `index.php` displays recipes loaded from MySQL. It shows each recipe's title, optional subtitle and category, servings, description, ingredient count, and step count.
- `admin.php` is the admin area. Any logged-in account can use it to add recipes, and signed-out visitors are sent to `login.php`.
- `recipeextra.php` displays an individual recipe.

## Requirements

- MAMP (or another web server with PHP and MySQL)
- PHP's MySQLi extension

## Database setup

Locally, the app defaults to the MAMP settings `localhost`, user `root`, password `root`, and database `recipe_db`. On a hosting server, configure all four PHP environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` with the database host, username, password, and exact database name supplied by the host. If any are set, all four must be set. Do not use the local MAMP credentials on the hosted server.

If the host does not let you set PHP environment variables, replace the local defaults in `config.php` with the values from its control panel. Keep those credentials private and out of version control.

Create a database in the hosting control panel and grant its database user access to it. Select that database in phpMyAdmin (or your database client) before importing `schema.sql`; the script uses the selected database, so it also works with host-prefixed database names. The schema creates the application tables and sample recipes.

**Importing `schema.sql` drops and recreates the `recipes` and `categories` tables**, so it will delete existing recipe data. It creates the `users` table if needed, without deleting existing accounts.

For an existing database created before recipe instructions were added, select the app's database and run `upgrade_recipe_steps.sql` to add the missing `recipes.steps` column without deleting data. Then run `recipe_steps.sql` if you want to load the recipe instructions.

If database operations fail, check the PHP/server error log for the underlying database error. The app intentionally shows generic errors to visitors rather than exposing database details.

## AI use

ChatGPT was used for guidance on the user form. Gemini was used to help troubleshoot some code issues.
Asked chatgpt to help sort all the step images and associate them to each recipe step.
Asked chatgpt to help figure out a new way to query (to help avoid the issue with connecting to westphal)