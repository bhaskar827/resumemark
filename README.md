# ResumeMark

A resume-grading web app with real login/register (PHP + MySQL sessions) and an interactive
dashboard that scores a pasted resume against 7 weighted criteria, with an editor's-markup
style annotated view and a review history.

## Stack
- **Frontend:** HTML, CSS (custom, no framework), vanilla JS (fetch-based AJAX)
- **Backend:** PHP (PDO + prepared statements, `password_hash`/`password_verify`, sessions)
- **Database:** MySQL / MariaDB

## File structure
```
resume-rater/
├── index.html          Login / register page
├── dashboard.php        Main app (session-protected)
├── css/style.css
├── js/auth.js            Login/register AJAX
├── js/dashboard.js       Grading + history AJAX, score ring animation
├── php/
│   ├── config.php        DB connection + session helpers
│   ├── register.php      POST { username, email, password }
│   ├── login.php         POST { username, password }
│   ├── logout.php
│   ├── rate_resume.php   POST { text, fileName } — scores + saves a rating
│   └── get_history.php   GET — returns the signed-in user's past ratings
└── sql/schema.sql        users + resume_ratings tables
```

## Setup

1. **Create the database**
   ```bash
   mysql -u root -p < sql/schema.sql
   ```

2. **Set credentials** in `php/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'resumemark');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');
   ```

3. **(Optional) Install Tesseract OCR** — only needed if you want to upload **PNG/JPG images** of resumes (e.g. screenshots or scanned photos). PDF/DOCX/TXT work without this.

   - **Windows:** download the installer from https://github.com/UB-Mannheim/tesseract/wiki and run it. Note the install path (default: `C:\Program Files\Tesseract-OCR\`).
   - **Mac:** `brew install tesseract`
   - **Linux:** `sudo apt install tesseract-ocr`

   Then in `php/config.php`, set:
   ```php
   // If tesseract is on your system PATH, this works as-is:
   define('TESSERACT_CMD', 'tesseract');
   // On Windows, if it's NOT on PATH, use the full path instead:
   define('TESSERACT_CMD', 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe');
   ```

   PHP also needs `shell_exec` enabled (it is by default in XAMPP). If your host disables it, image OCR won't work, but PDF/DOCX/TXT still will.

4. **Run with PHP's built-in server** (or point Apache/Nginx at this folder):
   ```bash
   php -S localhost:8000
   ```
   Then open `http://localhost:8000/index.html`.

   Requires PHP with the `pdo_mysql` extension enabled.

## How grading works

`php/rate_resume.php` runs a rule-based scorer (no external API needed) across:
contact info, quantified achievements, action verbs vs. passive phrases, length,
section structure, bullet formatting, and clichés/buzzwords. Each submission is
saved to `resume_ratings` (score + breakdown + notes as JSON) so the dashboard can
show history per user.

To swap in a real AI model for grading, replace the scoring block in `rate_resume.php`
with a call to your LLM provider of choice, keeping the same JSON response shape
(`overall`, `breakdown`, `notes`, `highlighted`) so the dashboard needs no changes.

## Multi-language support

By default, `rate_resume.php` now **auto-detects the resume's language and translates it to English before scoring** (the scoring engine itself is English-only — it checks for English action verbs, clichés, etc.). This works for pasted text, and for text extracted from PDF/DOCX/TXT uploads.

- **How it works:** `php/translate.php` calls a free, no-API-key Google translate endpoint. It requires the server to have outbound internet access.
- **Limitations:** translation quality varies by language pair, and nuance can be lost — the UI shows a note like *"Detected language: Spanish — auto-translated to English before scoring"* so results are never presented as if the resume were originally in English. If the server is offline or the endpoint is unreachable, grading still works — it just falls back to scoring the original text as-is.
- **For image uploads (OCR):** Tesseract does **not** auto-detect language — you must install the language pack(s) you expect and list them in `php/config.php`:
  ```php
  define('OCR_LANGS', 'eng+spa+fra+deu+hin'); // English + Spanish + French + German + Hindi
  ```
  Install extra language data via the Tesseract Windows installer's language selection screen, or manually from https://github.com/tesseract-ocr/tessdata (drop `.traineddata` files into Tesseract's `tessdata` folder).
- **Swapping to a paid translation API:** for higher reliability/volume, replace the body of `translate_chunk()` in `php/translate.php` with a call to Google Cloud Translate, DeepL, or Azure Translator — keep the same return shape (`['lang' => ..., 'text' => ...]`) and nothing else needs to change.

**Database migration (existing installs only):** if you set up the database before this update, run:
```sql
ALTER TABLE resume_ratings ADD COLUMN detected_lang VARCHAR(10) DEFAULT NULL AFTER notes_json;
```
This is optional — grading still works without it (it just won't record the detected language per submission). Fresh installs via `sql/schema.sql` already include this column.

## Security notes


- Passwords are hashed with `password_hash()` (bcrypt) — never stored in plain text.
- All DB queries use PDO prepared statements.
- Sessions are `httponly` cookies; `dashboard.php` redirects to the login page if unauthenticated.
- For production: serve over HTTPS, add rate-limiting on `login.php`, and set `session.cookie_secure`.
