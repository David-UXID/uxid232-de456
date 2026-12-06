# My Cookbook

A small PHP and MySQL cookbook project for browsing recipe summaries.

## Pages

- `index.php` displays recipes loaded from the `recipe_db` MySQL database. It shows each recipe's title, optional subtitle and category, servings, description, ingredient count, and step count.
- `admin.php` is the admin area. Any logged-in account can use it, and signed-out visitors are sent to `login.php`. Recipe upload is not built yet.
- `recipeextra.php` displays an individual recipe.

## Requirements

- MAMP (or another local web server with PHP and MySQL)
- PHP's MySQLi extension

## Database notes

`schema.sql` creates the `recipe_db` database, a `categories` table, and a `recipes` table, then inserts sample categories and recipes. **Running this script drops and recreates the `recipes` and `categories` tables**, so existing data in those tables will be deleted.

For an existing database created before recipe instructions were added, select `recipe_db` in phpMyAdmin and run `upgrade_recipe_steps.sql` to add the missing `recipes.steps` column without deleting data. Then run `recipe_steps.sql` if you want to load the recipe instructions.

## AI use

ChatGPT was used for guidance on the user form. Gemini was used to help troubleshoot some code issues.
Asked chatgpt to help sort all the step images and associate them to each recipe step.
Asked chatgpt to help figure out a new way to query (to help avoid the issue with connecting to westphal)