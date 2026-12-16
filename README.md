# Jobify Devel

Job search platform built as a modular monolith: a Laravel REST API and a React single-page app, running behind Nginx in Docker.

## 🚀 Tech Stack

- **Backend:** Laravel 12 (PHP 8.2+)
- **Frontend:** React 19 + Vite
- **Database:** MySQL 8.0
- **Infrastructure:** Docker & Docker Compose
- **Server:** Nginx (reverse proxy)

## 📂 Project Structure

```
jobify-devel/
├── backend/            # Laravel API
│   ├── app/
│   ├── database/
│   └── routes/
├── frontend/           # React SPA
│   ├── src/
│   └── public/
├── nginx/              # Web server configuration
└── docker-compose.yml  # Container orchestration
```

## 🛠️ Setup

### Option A: Docker (recommended)

1.  **Clone the repository:**

    ```bash
    git clone https://github.com/Isalvan/jobify-devel.git
    cd jobify-devel
    ```

2.  **Environment variables:**
    Copy the example files.

    ```bash
    cp backend/.env.example backend/.env
    cp frontend/.env.example frontend/.env
    cp .env-example .env
    ```

3.  **Start the containers:**

    ```bash
    docker-compose up -d --build
    ```

4.  **Set up the backend (inside the container):**

    ```bash
    docker-compose exec backend composer install
    docker-compose exec backend php artisan key:generate
    docker-compose exec backend php artisan migrate --seed
    docker-compose exec backend php artisan storage:link
    docker-compose exec backend chown -R www-data:www-data storage bootstrap/cache
    ```

5.  **Access:**
    - Web app: [http://localhost](http://localhost)
    - API: [http://localhost/api](http://localhost/api)

### Option B: Local development (without Docker)

**Requirements:** PHP 8.2+, Composer, Node.js 18+, MySQL.

1.  **Backend:**

    ```bash
    cd backend
    cp .env.example .env
    composer install
    php artisan key:generate
    # Configure the database in .env
    php artisan migrate --seed
    php artisan serve
    ```

2.  **Frontend:**
    ```bash
    cd frontend
    cp .env.example .env
    npm install
    npm run dev
    ```

## 🔑 Test Accounts (Seeders)

The seeders create one test user per role:

| Role          | Email                 | Password   |
| ------------- | --------------------- | ---------- |
| **Admin**     | `admin@jobify.com`    | `password` |
| **Candidate** | `usuario@jobify.com`  | `password` |
| **Company**   | `empresa@jobify.com`  | `password` |
| **Employee**  | `empleado@jobify.com` | `password` |

## 🤝 Contributing

1.  Create a branch for your feature: `git checkout -b feature/my-new-feature`
2.  Commit your changes: `git commit -m 'feat: add new feature'`
3.  Push the branch: `git push origin feature/my-new-feature`
4.  Open a pull request.

## 📝 License

This project is open-source software licensed under the [MIT license](LICENSE).
