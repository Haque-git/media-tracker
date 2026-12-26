# Media Catalog: Implementation and Viva Guide

This guide explains the Media Catalog work added to the existing Media Tracker project. The original project structure and database schema are retained. The university `MyProject V2` prototype is not copied into this project.

## 1. What the Media Catalog feature includes

The project brief describes three Media Catalog responsibilities:

1. **Item creator:** create films, games, books and songs; collect type-specific details; select genres and creators; and attach photos.
2. **Global creator/studio lists:** maintain shared creator and studio records and show the catalog items associated with each record.
3. **Global search, sorting and filtering:** search across all media types and narrow the catalog by type, genre, creator or studio.

The implementation uses the existing tables. It does not require a new database schema import.

## 2. Files changed and why

| File | Responsibility |
|---|---|
| `public/add_item.php` | Displays the add form, validates the submitted fields, and inserts the item and its related rows. |
| `public/item.php` | Reads and displays the cover, type-specific details, genres, creators and studios for one item. Existing status/review functions remain. |
| `public/index.php` | Displays the public catalog and handles search, filters and sorting. |
| `public/creators.php` | Lists global creators and supports searching their names. |
| `public/creator.php` | Shows one creator and all public catalog items connected to that creator. |
| `public/studios.php` | Lists global studios and supports searching their names. |
| `public/studio.php` | Shows one studio and all public catalog items connected to that studio. |
| `src/layout.php` | Adds navigation links to the creator and studio pages. |
| `public/css/style.css` | Adds styling for date/number/file inputs, text areas and catalog filters. |

`src/db.php` is reused. It creates the PDO database connection. `src/auth.php` is reused for login checks and safe HTML escaping. `database/schema.sql` is unchanged.

## 3. The database model you must understand

### 3.1 The central table: `media_item`

Every catalog record starts in `media_item`. Its important columns are:

- `item_id`: primary key; uniquely identifies an item.
- `title`: the item's title.
- `description`: general description.
- `media_type`: one of `FILM`, `GAME`, `BOOK`, `SONG`.
- `release_date`: release date, which may be empty (`NULL`).
- `created_by`: user ID of the person who added the item.
- `is_public`: controls whether everyone can browse it.

### 3.2 Why four subtype tables exist

A film has a runtime and age rating; a book has an ISBN, publisher and page count. Those fields do not make sense for every type. Therefore the schema separates them:

| `media_type` | Table | Type-specific columns |
|---|---|---|
| `FILM` | `film` | `runtime`, `age_rating` |
| `GAME` | `game` | `platforms`, `game_mode` |
| `BOOK` | `book` | `isbn`, `publisher`, `page_count` |
| `SONG` | `song` | `album`, `duration_sec` |

Each subtype table uses `item_id` as both its primary key and a foreign key to `media_item.item_id`. This is a one-to-one relationship: one media item has at most one matching subtype row.

For example, if `media_item.item_id` is 71 and its type is `FILM`, the corresponding row is inserted into `film` with `item_id = 71`. It is not a second independent item. It is the film-specific part of item 71.

### 3.3 Junction tables and many-to-many relationships

A media item can have several genres, and one genre can describe many items. That is many-to-many, represented by `media_genre(item_id, genre_id)`.

Similarly:

- `media_creator(item_id, creator_id, role)` connects items to creators. The `role` column explains the creator's relationship to this particular item.
- `media_studio(item_id, studio_id)` connects items to studios.

A junction table stores IDs rather than repeating full names. The foreign keys ensure that the referenced item, creator, studio or genre exists.

### 3.4 Global versus item-specific data

A creator is stored once in `creator`. A studio is stored once in `studio`. When another item uses that creator or studio, the application inserts another row into the junction table. This avoids creating a duplicate creator record for every item.

## 4. How the PHP request works

A browser request to `add_item.php` first sends a GET request. PHP loads the database and layout files, checks login, fetches available genres/creators/studios and displays the form.

When the user submits the form, the browser sends a POST request. The same PHP file receives the submitted values in `$_POST`; an uploaded file is received in `$_FILES`.

The file then:

1. Reads and trims the submitted values.
2. Checks the title and media type.
3. Checks the date and numeric values.
4. Checks that selected genre/creator/studio IDs really exist.
5. Checks the image size and MIME type if a file was uploaded.
6. Starts a database transaction.
7. Inserts the main `media_item` row.
8. Reads the generated primary key using `lastInsertId()`.
9. Inserts the matching subtype row.
10. Inserts genre, creator and studio relationships.
11. Saves the cover image and its relative path in `media_photo`.
12. Commits the transaction and redirects to `item.php?id=...`.

If a database operation fails, `rollBack()` cancels the database changes made in that transaction. This prevents a half-created catalog item, such as a main item with no required subtype row.

## 5. Important PHP syntax in `add_item.php`

### `require_once`

```php
require_once __DIR__ . '/../src/db.php';
```

`__DIR__` means the directory containing the current PHP file. `..` moves one directory upward. `require_once` loads the file and avoids loading it more than once. `db.php` defines `db()`, which returns the shared PDO connection.

### Login check

```php
require_login();
$userId = current_user_id();
```

Only logged-in users may add an item. `current_user_id()` reads the logged-in user's ID from the session. That ID is saved in `media_item.created_by` and `media_photo.uploaded_by`.

### Read form values

```php
$title = trim($_POST['title'] ?? '');
```

- `$_POST` contains fields submitted using the POST method.
- `?? ''` means: use an empty string if the field was not submitted.
- `trim()` removes spaces from the beginning and end.

This prevents undefined-index warnings and makes empty input easier to check.

### Prepared statements

```php
$stmt = $pdo->prepare(
    'INSERT INTO media_item (title, media_type) VALUES (:title, :media_type)'
);
$stmt->execute(['title' => $title, 'media_type' => $mediaType]);
```

`prepare()` asks PDO to prepare the SQL with placeholders. `execute()` supplies the values. This keeps submitted values separate from the SQL command and helps prevent SQL injection. `:title` and `:media_type` are named placeholders.

### `lastInsertId()`

```php
$itemId = (int)$pdo->lastInsertId();
```

The database automatically generates the new `media_item.item_id`. `lastInsertId()` retrieves that generated ID so all related rows can point to the same item.

### Conditional subtype insert

```php
if ($mediaType === 'FILM') {
    // insert into film
} elseif ($mediaType === 'GAME') {
    // insert into game
}
```

`===` compares both value and type. Only the branch matching the chosen media type runs. A film's fields are not inserted into the game table.

### Loop through selected genres

```php
foreach (array_unique($selectedGenres) as $genreId) {
    $genreInsert->execute([
        'item_id' => $itemId,
        'genre_id' => $genreId
    ]);
}
```

A checkbox group named `genre_ids[]` submits an array. `foreach` visits each selected ID. `array_unique()` removes duplicate IDs. One row is inserted into `media_genre` for each selected genre.

### Database transaction

```php
$pdo->beginTransaction();
// multiple INSERT statements
$pdo->commit();
```

A transaction groups several SQL statements into one logical operation. `commit()` makes all changes permanent. If something fails, `rollBack()` cancels the uncommitted database changes.

### Output escaping

```php
<?= h($item['title']) ?>
```

`h()` is defined in `src/auth.php` and uses `htmlspecialchars()`. It converts special HTML characters before displaying user-controlled text. This helps prevent cross-site scripting (XSS).

## 6. The form and its JavaScript

The form uses:

```html
<form method="post" enctype="multipart/form-data">
```

- `method="post"` sends form values in the HTTP request body.
- `enctype="multipart/form-data"` is required for uploading files.

The type dropdown has the ID `media_type`. JavaScript listens for its `change` event. It hides the detail section that does not match the selected type and shows the correct one. It also shows only the genre labels allowed for that type.

JavaScript only controls what the browser displays. It is not the security check. A user can bypass browser JavaScript, so PHP validates the submitted media type, genre IDs and numeric values again on the server.

The genre list is loaded from MySQL. The genre-to-media-type allowance is currently a PHP array because the existing schema has a single `genre` table and no separate table that maps genres to media types. The PHP array therefore controls which existing genre names appear for each type; it does not hardcode database IDs.

## 7. Image upload flow

The upload field is named `cover_file`. Uploaded file information appears in `$_FILES['cover_file']`.

The code checks:

- whether an upload was selected;
- whether PHP reported an upload error;
- whether the file is at most 3 MB;
- the actual MIME type using `finfo`, allowing JPEG, PNG and WEBP only.

The stored filename is generated randomly rather than using the user's original filename. The file is placed in the project's `uploads/` directory. MySQL stores only a relative path such as `uploads/ab12...jpg` in `media_photo.file_path`.

The database stores the path, not the image bytes. On the item page, a local relative path is prefixed with `../` because `item.php` is inside `public/`. An external `http://` or `https://` URL is used as-is.

## 8. Trace a real example through the database

Suppose a logged-in user adds:

- Title: `Example Film`
- Type: `FILM`
- Runtime: `120`
- Age rating: `PG-13`
- Genres: `Action` and `Drama`
- Creator: an existing creator whose ID is 4, with role `Director`
- Studio: an existing studio whose ID is 2
- Cover: an uploaded JPG

Assume MySQL generates `item_id = 71`.

The database changes are conceptually:

**A. Main item**

```sql
INSERT INTO media_item
(title, media_type, release_date, created_by, is_public)
VALUES ('Example Film', 'FILM', NULL, 3, 1);
```

This creates the central record and generates ID 71.

**B. Film-specific row**

```sql
INSERT INTO film (item_id, runtime, age_rating)
VALUES (71, 120, 'PG-13');
```

The `item_id` value 71 connects the subtype row to the main item.

**C. Genre relationships**

```sql
INSERT INTO media_genre (item_id, genre_id) VALUES (71, 1);
INSERT INTO media_genre (item_id, genre_id) VALUES (71, 2);
```

The actual genre IDs are read from MySQL at runtime; 1 and 2 here are only illustrative.

**D. Creator relationship**

```sql
INSERT INTO media_creator (item_id, creator_id, role)
VALUES (71, 4, 'Director');
```

**E. Studio relationship**

```sql
INSERT INTO media_studio (item_id, studio_id)
VALUES (71, 2);
```

**F. Cover record**

```sql
INSERT INTO media_photo (item_id, file_path, is_cover, uploaded_by)
VALUES (71, 'uploads/generated-name.jpg', 1, 3);
```

The file itself is in the `uploads` folder. The database stores its path.

All these SQL inserts happen inside one transaction. If any one of them fails, the database transaction is rolled back.

## 9. How the item details page connects the tables

`item.php?id=71` receives the item ID through `$_GET['id']`.

It first fetches the main item from `media_item`. It then fetches:

- the cover from `media_photo`;
- the matching subtype row from `film`, `game`, `book` or `song` (the table name is selected from a fixed whitelist based on `media_type`);
- genre names by joining `genre` to `media_genre`;
- creator names and roles by joining `creator` to `media_creator`;
- studio names by joining `studio` to `media_studio`.

A JOIN combines related rows using matching key values. For example:

```sql
SELECT g.name
FROM genre g
JOIN media_genre mg ON mg.genre_id = g.genre_id
WHERE mg.item_id = 71;
```

`media_genre` contains IDs, while `genre` contains readable names. The JOIN lets the page show `Action` instead of only showing genre ID 1.

The page still contains the existing personal status and review functionality. Those parts use `user_tracking` and `review`; they are not replaced by the catalog work.

## 10. How search, filtering and sorting work

`index.php` reads the selected filters from `$_GET`, because search/filter forms use GET. GET values appear in the URL, making a search result easy to bookmark or share.

- Search uses `m.title LIKE :search` with `%` wildcards. `%film%` means the title can contain the word `film` anywhere.
- Type uses `m.media_type = :type`.
- Genre uses `EXISTS` against `media_genre`.
- Creator uses `EXISTS` against `media_creator`.
- Studio uses `EXISTS` against `media_studio`.

`EXISTS` checks whether at least one matching relationship row exists. It avoids multiplying the main result rows when an item has several genres or creators.

The ORDER BY expression is selected from a fixed PHP whitelist (`title_asc`, `title_desc`, `newest`, `oldest`). SQL column names and sort directions cannot be safely passed as ordinary value placeholders, so the application chooses only from known SQL fragments. User input is never pasted directly into ORDER BY.

## 11. Global creator and studio pages

`creators.php` and `studios.php` list the global records and count their associated items. `creator.php?id=...` and `studio.php?id=...` show the related public media.

For a creator, the relationship path is:

`creator` → `media_creator` → `media_item`

For a studio, the relationship path is:

`studio` → `media_studio` → `media_item`

A new creator or studio can be typed while adding an item. The code first looks for a same-name record. If found, it reuses that global record; otherwise it inserts a new global record. Then it inserts the junction-table relationship to the new media item.

## 12. How to run and test it in XAMPP

1. Keep your existing project folder in `C:\xampp\htdocs\media-tracker`.
2. Make sure the project has a local `config.php` copied from `config.example.php` and that its database credentials are correct. Do not upload or commit your private `config.php`.
3. Start Apache and MySQL in XAMPP.
4. If you already have the `media_tracker` database with the project's tables and seed records, do not re-import `schema.sql` just for these PHP changes. `schema.sql` starts by dropping the database.
5. Visit `http://localhost/media-tracker/public/` and log in.
6. Open Add Item and add one test item of each type, using the matching detail fields.
7. Check that each new item opens and shows its type-specific details, genres, creator/studio names and cover.
8. Open Creators and Studios in the navigation and verify that the associated item appears on the correct detail page.
9. Return to Browse and test each filter separately, then combine filters and change sorting.
10. Check `phpMyAdmin` to verify rows in `media_item`, the matching subtype table, `media_genre`, `media_creator`, `media_studio` and `media_photo`.

To inspect the inserted data, for example:

```sql
SELECT * FROM media_item ORDER BY item_id DESC LIMIT 5;
SELECT * FROM film ORDER BY item_id DESC LIMIT 5;
SELECT * FROM media_genre ORDER BY item_id DESC LIMIT 10;
SELECT * FROM media_creator ORDER BY item_id DESC LIMIT 10;
SELECT * FROM media_studio ORDER BY item_id DESC LIMIT 10;
SELECT * FROM media_photo ORDER BY photo_id DESC LIMIT 5;
```

## 13. Viva questions and short answers

**Q1. What is PDO?**  
PDO means PHP Data Objects. It is PHP's interface for connecting to databases and executing SQL queries.

**Q2. Why use prepared statements?**  
They keep user-provided values separate from SQL commands and help prevent SQL injection.

**Q3. What is a primary key?**  
A primary key uniquely identifies each row in a table. `media_item.item_id` identifies a media item.

**Q4. What is a foreign key?**  
A foreign key references a key in another table and enforces a valid relationship. For example, `film.item_id` references `media_item.item_id`.

**Q5. Why are there separate film, game, book and song tables?**  
Each media type has different attributes. Separate subtype tables avoid putting irrelevant columns into every media record.

**Q6. Why do we need `media_genre`?**  
Because one item can have multiple genres and one genre can be used by multiple items. The junction table implements this many-to-many relationship.

**Q7. What is `lastInsertId()` used for?**  
It retrieves the auto-generated ID of the main item so related rows can reference that same item.

**Q8. What is a transaction?**  
A transaction groups multiple SQL operations. `commit()` saves all of them; `rollBack()` cancels the uncommitted operations if an error occurs.

**Q9. What is the difference between GET and POST?**  
GET sends values in the URL and is useful for searches and filters. POST sends form data in the request body and is used here to create a record.

**Q10. Why do we escape output with `h()`?**  
To display user-controlled text as text rather than executable HTML or JavaScript, reducing XSS risk.

**Q11. Why does the code validate genre IDs in PHP if the browser only shows valid genres?**  
Browser-side controls can be bypassed. Server-side validation is required before trusting submitted values.

**Q12. Why does the database store an image path instead of the image itself?**  
The image is stored as a file in the uploads directory. MySQL stores the path that the application uses to locate it.

**Q13. Why use `EXISTS` for creator and genre filters?**  
It checks for a matching relationship without adding duplicate rows to the main result set when an item has several relationships.

**Q14. How does a creator connect to an item?**  
The creator's row is in `creator`; `media_creator` stores the creator ID, item ID and role for that relationship.

**Q15. What is the purpose of `is_public`?**  
It controls whether an item appears in the public catalog. The item page also allows its creator to view their own private item.

## 14. Important limitations and design notes

- The existing schema has one global `genre` table but no database table mapping genres to media types. The current form therefore uses a PHP allow-list of genre names per media type. A future schema improvement could normalize this mapping into a dedicated relation table, but that would require a schema and seed-data change.
- Creator and studio creation in this implementation is intentionally lightweight: a name can be added while creating an item. The existing schema has more profile columns (country, city, founding year, etc.), but the current form does not ask for all of them.
- The creator role entered on the form applies to all creators selected for that item. If different creators need different roles on the same item, a later UI improvement would give each selected creator their own role field.
- The PHP files passed `php -l` syntax checks. A live end-to-end database test still needs to be run in the user's XAMPP environment with their local `config.php` and MySQL service.
- The implementation uses PHP 8 features such as `str_starts_with()`. Use a current PHP 8 release in XAMPP.
