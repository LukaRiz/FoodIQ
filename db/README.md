# FoodIQ Database Setup

This directory contains SQL files for setting up and updating the FoodIQ database.

## Structure

There are **four parts** to the database setup:

1. **Database schema**
   - `01_schema.sql`
   - Creates all database tables and structure.

2. **Static data**
   - `02_data_static.sql`
   - Inserts base/static data required for the application.

3. **Food update data**
   - `03_food_update.sql`
   - Contains food-related data updates.

4. **Guidelines schema** (NEW)
   - `04_guidelines_schema.sql`
   - Creates tables for menu guideline validation (food groups, frequency tracking)
   - See `04_guidelines_README.md` for detailed documentation

## How to Use

### Update only food data

If you only need to update the food data, upload and run: `03_food_update.sql`

### Full database setup

If you are setting up the database from scratch, upload and run the files **in this order**:

1. `01_schema.sql`
2. `02_data_static.sql`
3. `03_food_update.sql`
4. `04_guidelines_schema.sql` (for guideline validation feature)

### Linux shortcut (recommended)

On Linux, you can merge all SQL files into one and upload a single file:

```bash
cat 01_schema.sql 02_data_static.sql 03_food_update.sql 04_guidelines_schema.sql > db.sql
```

Then upload and run `db.sql`.

### Notes:

- Always ensure the schema is created before inserting data.
- Re-running 03_food_update.sql is safe for food data updates.