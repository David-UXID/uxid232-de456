SET @has_steps_column = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'recipes'
      AND COLUMN_NAME = 'steps'
);

SET @upgrade_steps_sql = IF(
    @has_steps_column = 0,
    'ALTER TABLE recipes ADD COLUMN steps JSON NULL',
    'SELECT ''recipes.steps already exists'''
);

PREPARE upgrade_steps_statement FROM @upgrade_steps_sql;
EXECUTE upgrade_steps_statement;
DEALLOCATE PREPARE upgrade_steps_statement;
