# DMS Enterprise Project Document Manager

React + Laravel starter for project/module/sub-module/action/status tracking, topic/general chat, document management, comments, and super-admin user management.

## Frontend
```bash
cd frontend
npm install
npm run dev
```
Set API URL in `.env`:
```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

## Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Default seeded login:
- superadmin@dms.local / password123

## Main Features
- Super Admin creates users and assigns roles
- Projects > Modules > Sub Modules > Actions
- Status workflow: New, In Progress, Review, Hold, Done, Archived
- General chat and topic-level chat
- Document upload, comments, archive, restore, soft delete
- Role policies ready for expansion
