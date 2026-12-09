# FoodWaste Project

Welcome to the FoodWaste project! This project aims to help manage and reduce food waste by providing a platform for users to track and manage food items. Follow the instructions below to get started with the project setup.

## Prerequisites

Before you begin, make sure you have the following installed on your machine:

- **PHP**: Version **8.4.2** or later
- **Composer**: Version **2.8.4** or later

While the application may work with earlier versions of PHP and Composer, we cannot guarantee full functionality or support for those versions.

## Setup Instructions

1. Clone the Repository:

    First, clone the project repository to your local machine.
    ```bash
    git clone https://github.com/BrawnyMan/FoodWaste.git
    cd foodWaste
    ```

2. Install Dependencies:

    Run the following command to install all the necessary PHP dependencies:
    ```bash
    composer install
    ```

3. Create .env File:

    In the root directory of the project, create a `.env` file. You can copy the example file provided:
    ```bash
    mv .env.example .env
    ```
    Inside the `.env` file, you will need to set up your database connection details.

    **Database Configuration:**
    - `DB_NAME`: your database name
    - `DB_HOST`: your database host (usually `localhost`)
    - `DB_USER`: your database username
    - `DB_PASSWORD`: your database password

    Example `.env` content:
    ```env
    DB_NAME=your_database_name
    DB_HOST=localhost
    DB_USER=your_db_username
    DB_PASSWORD=your_db_password
    ```

4. Apache Configuration:

    The project uses `.htaccess` files for URL rewriting. To ensure these files work correctly, you may need to update your Apache configuration.

    Open the Apache configuration file:
    ```bash
    sudo nano /etc/apache2/apache2.conf
    ```

    Find the following section and update it to allow `.htaccess` overrides:
    ```apache
    <Directory /var/www/>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ```

    This ensures that Apache allows `.htaccess` files to control URL rewriting.

    After making this change, reload Apache to apply the new settings:
    ```bash
    sudo a2enmod rewrite
    sudo systemctl restart apache2
    ```

    If you encounter a 404 error, it may be due to permission issues. To resolve this, run the following commands:
   ```bash
   sudo chown -R www-data:www-data /var/www/html
   sudo chmod -R 755 /var/www/html
   ```
   Alternatively, if you'd prefer to avoid permission issues when saving files, you can set the ownership to your user account:
   ```bash
   sudo chown -R $(whoami):$(whoami) /var/www/html
   sudo chmod -R 755 /var/www/html
   ```

5. Run the Application:

    After setting up the `.env` file and making sure your Apache configuration is correct, you can now run the application.
