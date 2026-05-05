Product And Discount Dashboard
===========
Laravel Backend Angular Frontend

##Requirements

- PHP >= 8.2
- Composer
- Apache / Nginx
- MySQL / MariaDB
- Git
- node20
- angular 19
- docker (Optional)

Note: This project can be run with Docker and without Docker. I have mentioned both ways to set up the project.


##Project Setup Instructions With Docker

1. Clone the project from the GitHub repo to documents or anywhere in the User directory, OS drive, or any secure place is not recommended  because permission issues could arise.
2. Check out the latest branch, which has the latest source code for the environment you are setting up.
3. Run your Docker engine or Docker Desktop application.
4. For Windows systems, WSL 2 distros integration is required for a seamless process.
5. In Terminal, navigate to the project directory.
6. run command below to build the Image.
    docker compose build --no-cache
7. After successful build, run the containers. 
    docker compose up -d
8. There should be four containers running. Run the command below to check.
    docker compose ps
9. Set up the backend. Run the command below to set up the backend.
    docker compose exec laravel bash
    composer install
    php artisan migrate
    php artisan db:seed
10. Set up the Frontend.
    docker compose exec angular bash
    npm install
11. Navigate to the browser http://localhost:4200/, and you should see the application running. 
12. Application URLs
    Frontend: http://localhost:4200/
    Backend: http://localhost:8000/api/
    Swagger: http://localhost:8000/api/documentation
13. Regenerate the swagger.
    php artisan l5-swagger:generate
    


##Project Setup Instructions Without Docker

1. Clone the project from the GitHub repo.
2. Navigate to the backend directory, and add your Database details in the .env file.
3. Backend directory below the sequence of commands below.
    composer install
    php artisan migrate
    php artisan db:seed
    php artisan serve

4. The backend server should be running at http://localhost:8000/
5. Swagger should be running at http://localhost:8000/api/documentation
6. Set up frontend, navigate to the frontend directory.
7. In Terminal, navigate to the project directory.
8. Run the command below.
    npm install
    ng serve
9. Frontend should be running at http://localhost:4200/
10. Regenerate the swagger.
    php artisan l5-swagger:generate


## Static Code Analysis & Security Scanning
## Tools Used- PHPStan – Static analysis for PHP

## Run Scans Locally

PHPStan

bash
vendor/bin/phpstan analyse --memory-limit=512M --error-format=json > phpstan-report.json app

##PHP Unit Test.

Bash:
    php artisan test