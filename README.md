# CAM Crafts Atlas

Small WordPress plugin for an editable artisan activity directory and the frontend atlas section.

## Install

1. Download the plugin ZIP from the latest GitHub Release, or build it from the repository root: `git archive --format=zip --prefix=cam-crafts-atlas/ -o cam-crafts-atlas.zip HEAD cam-crafts-atlas.php README.md assets data`.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin** and upload `cam-crafts-atlas.zip`.
3. Activate **CAM Crafts Atlas**.
4. Open **Tools → استيراد أطلس الحرف**. The page shows a reconciliation of source codes against the activity posts in WordPress. Start import or reset there; each runs in batches and reports progress.
5. Add the existing atlas section HTML to a page. Keep the section ID `crafts-atlas` and the existing search, results, empty-state, and pagination class names. The plugin loads the JavaScript that fills those elements.

### Update an existing installation

Deactivate and delete the old plugin files, then upload and activate the new ZIP. Deleting the plugin does not remove its activity posts. The new Tools screen recognizes legacy importer entries through their source-reference metadata; use reset only when you want those entries moved to Trash, then run import again.

Editors can manage records under **أطلس الحرف** in the WordPress admin. The Arabic name is the post title, the Arabic description is the main content editor, and the fields below it hold code, French and English names/descriptions, branch, sort order, and legal conditions. English machine translations are marked for editorial review. On re-import, existing records receive source data only in blank fields, so editor changes are preserved.

## Public endpoint

`/wp-json/cam/v1/activities`

- `?q=...` searches code, Arabic/French/English names, branch, and Arabic/French/English content.
- `?name=...` searches activity names in all three languages.
- `?page=1&per_page=12` paginates (maximum 100 items per page).

Each item includes `activity_name_en` and `content_en` alongside the Arabic and French fields. English values also include `english_translation_source` and `english_translation_review_status`. The response contains `items`, `total`, `page`, `per_page`, and `total_pages`. Only published activities are returned. The frontend script uses `q` and the pagination parameters automatically.

## Data audit

The supplied workbook contains 338 Arabic names and 338 French names. There are 337 Arabic descriptions: 257 matched from the Arabic PDF, five recovered from its Markdown conversion, and 75 translated from French. Translations are marked `content_ar_source: french_translation` and `content_ar_review_status: pending`; the editor displays a review notice, and the public endpoint exposes those markers. English names are available for all 338 activities. English descriptions are available for 337; `03-22-007` has no source description. English translations were generated from Arabic and are marked pending editorial review. French descriptions are available for 337 activities after recovering three rows from Markdown; `03-22-007` is also the single French description still missing. Sector names are stored once in `data/sectors.json` and joined by the field and sector portions of the activity code. Audit details are documented in `data/match-report.json`. Legal conditions remain blank because the source does not provide verified per-activity legal text.

Reset moves only importer-origin records to WordPress Trash. It recognizes new records by a dedicated hidden marker and legacy records by the source-reference metadata written by the earlier importer. Manual records without importer provenance are preserved. Re-import adds missing activities and backfills blank fields on existing activity codes; nonblank editor fields are preserved.

GitHub Actions creates an installable ZIP artifact for pushes. Pushing a version tag such as `v1.5.0` also creates a GitHub Release with the ZIP attached.

The admin reconciliation separates imported-source coverage from the total WordPress post count and lists duplicate codes, records with unrecognized codes, and records without a code. Import and reset run in 20-record AJAX batches with progress and can be stopped after the current batch. Stopping an operation keeps completed work; rerunning import is safe, and reset remains recoverable through Trash.

# camalger-atlas
# camalger-atlas
