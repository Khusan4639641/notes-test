# Internal Notes Module

This Laravel application provides an internal notes workspace for authenticated employees. Users can create, edit, delete, search, and pin their own notes through the Blade interface at `http://symfony12.local/notes`.

## Requirements

- PHP 8.3 or later
- Composer dependencies installed
- Node.js and npm for the Tailwind/Vite and Alpine.js assets
- MySQL database named `laravel10`

## Run The Project

Configure `.env` for the local MySQL database and application URL:

```dotenv
APP_URL=http://symfony12.local
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel10
DB_USERNAME=root
DB_PASSWORD=root
```

Install dependencies, build frontend assets, and run migrations:

```bash
composer install
npm install
npm run build
php artisan migrate
```

When the local virtual host is configured, open `http://symfony12.local/notes`. For the built-in development server instead, run `php artisan serve` and use the URL it prints.

## Authentication

The base project did not contain authentication scaffolding, so this module includes standard Blade registration, login, and logout routes backed by Laravel session authentication. Every `/notes` route is inside the `auth` middleware group; unauthenticated requests are redirected to login.

## Notes Routes

| Method | URI | Purpose |
| --- | --- | --- |
| GET | `/notes` | List the current user's notes and search by title using `?q=` |
| GET | `/notes/create` | Show the note creation form |
| POST | `/notes` | Store a note |
| GET | `/notes/{note}/edit` | Show the edit form |
| POST | `/notes/{note}` | Update a note |
| POST | `/notes/{note}/delete` | Delete a note |
| POST | `/notes/{note}/toggle-pin` | Toggle pinned state and return JSON |
| POST | `/notes/{note}/toggle-done` | Toggle completion state and return JSON |

## Deadline and completion status

Notes can include an optional deadline and can be marked as done from the create/edit form. In-progress notes with past deadlines are highlighted as overdue, while notes due on the current date are identified separately. The card action for completion uses Alpine.js and a CSRF-protected AJAX request so users can mark a note done or reopen it without reloading the page.

Apply the additive schema migration after pulling this feature:

```bash
php artisan migrate
```

## Behavior And Security

- `notes.user_id` is a foreign key to `users.id` with cascade deletion.
- All reads and changes are scoped through the authenticated user's `notes()` relationship. Accessing another user's note for editing, updating, deleting, or pinning returns `404`.
- The index displays pinned notes first, then sorts remaining results by most recently updated and created notes.
- Title search uses the `q` GET parameter and remains applied while navigating pagination.
- Results are paginated at 20 notes per page.
- Create, edit, delete, login, registration, and logout forms include Laravel CSRF tokens.
- The Alpine.js pin and completion buttons use `fetch` without a page reload and send the CSRF token from the layout meta tag in the `X-CSRF-TOKEN` header.
- Inputs are validated by Laravel, and Blade displays user-provided content with escaped `{{ }}` output.

## Verification Commands

```bash
php artisan migrate
php artisan route:list
php artisan test
npm run build
```

## Manual Test Checklist

- [ ] Register a user or log in.
- [ ] Open `/notes` and confirm authentication is required when logged out.
- [ ] Create a note with a title, content, and color.
- [ ] Create a note with a deadline, and create a note without a deadline.
- [ ] Edit a note deadline.
- [ ] Mark a note as done and reopen it without a page reload.
- [ ] Create a note with a past deadline and confirm its overdue warning is visible until completed.
- [ ] Edit that note and confirm saved changes appear.
- [ ] Delete a note and confirm it disappears.
- [ ] Search for a note by title using the search field.
- [ ] Create more than 20 notes and confirm pagination still works.
- [ ] Pin and unpin a note without a page reload.
- [ ] Refresh or revisit the list and confirm pinned notes appear first.
- [ ] Log in as a second user and confirm the first user's note URLs cannot be accessed or modified.
