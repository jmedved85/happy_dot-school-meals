# HappyDot School Meals

This project is a School Snack/Lunch Attendance Management System built with Symfony 7.
It allows administrators to manage student attendance for snacks and lunches.

> **Note:** This application is actively used in a real elementary school in production. This is an open-source demonstration version with anonymized data for educational and showcase purposes.

## Features

- Manage student attendance for snacks and lunches
- Activate or deactivate students
- Display flash messages for actions
- Manage students and users
- Generating reports
- Responsive design with Bootstrap

## Requirements

- PHP 8.2 or higher
- Composer
- Symfony CLI
- MySQL / MariaDB
- Docker and Docker Compose (dev)

## Docker Installation

- Check `docker/docker-notes.txt` file for more info

1. Build and start the containers:

    ```bash
    docker compose up -d --build
    ```

2. Install dependencies:

    ```bash
    docker compose exec php composer install
    ```

3. Create a `.env.local` file and configure your database connection:

    ```dotenv
    DATABASE_URL=mysql://root:pass1234@mariadb:3306/happy_dot-school-meals_dev
    APP_ENV=dev
    APP_DEBUG=true
    ```

4. Create the database and run migrations:

    ```bash
    docker compose exec php php bin/console doctrine:database:create
    docker compose exec php php bin/console doctrine:migrations:migrate
    ```

5. Load fixtures:

    ```bash
    docker compose exec php php bin/console doctrine:fixtures:load
    ```

6. Install importmap:

    ```bash
    docker compose exec php php bin/console importmap:install
    ```

7. Run quality assurance checks:

    ```bash
    sh qa.sh
    ```

8. Start the Symfony server:

    ```bash
    sh up.sh
    ```

9. Open your browser and navigate to `http://localhost:8080`.

## Production Use

This system is currently deployed and used in a real school environment to manage daily meal attendance for students. The production version includes:

- Real student data (protected by privacy regulations)
- Integration with school management systems
- Daily reports for kitchen staff
- Historical data tracking for billing purposes

This open-source version uses mock data and is intended for:
- Educational purposes
- Portfolio demonstration
- Community contributions
- Starting point for similar implementations

## License

This project is licensed under the MIT License.

## Acknowledgements

- [Symfony](https://symfony.com/)
- [Bootstrap](https://getbootstrap.com/)
- [Doctrine](https://www.doctrine-project.org/)