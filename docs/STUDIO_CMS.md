# Studio CMS — editor guide
Open /admin on the Laravel installation and sign in as an authorized administrator. The dashboard links to portfolio projects, case studies, categories and Journal articles. Existing content, image references and URLs are retained.

## Portfolio projects
1. Find a project by name, location, category or visibility. Use Details to edit its description, category, placement and publishing settings. Existing slugs are locked to protect SEO; new projects start as drafts.
2. Photos: upload the cover, add individual gallery photos with descriptions/captions, drag to reorder, or bulk-upload. Individual photos display before additional bulk uploads. Imported links remain editable. Removing an image reference does not delete its underlying file.
3. Case study: add the client brief, design approach, scope, before/after pairs and verified outcomes. Verified metrics require evidence; approved quotes require attribution. The Case studies sidebar lists the same project records, not duplicates.
4. Preview saved project privately. Show on website controls visibility; approval is additionally required in production.

## Journal
Use Journal articles to create or edit a story, format text, upload inline images, set a cover, and manage visibility, approval, attribution and SEO. Publication date is editorial metadata, not a scheduler. Preview saved content before publishing. Hide an article rather than permanently deleting a legacy URL.

## Laravel hosting
Back up the database and persistent storage/app/public. Use the existing Laravel 12 and Filament 5 dependencies. Configure APP_URL, APP_KEY, database and launch flags. Run composer install, php artisan migrate --force, php artisan storage:link if needed, php artisan filament:assets and php artisan optimize:clear. Serve public/ as the document root; keep storage persistent and allow 10 MB image uploads. Seed only on a new database or after reviewing and backing up existing data. Create an authorized admin deliberately; never commit credentials. Run php artisan test and verify the admin login, editing, uploads and previews on the PHP host.

The static GitHub Pages preview is generated from seed data, not the live CMS. Production hosting, DNS and launch flags are unchanged.

## Editor feedback update
Portfolio website addresses are automatic: new records receive a unique slug on creation, including collisions with deleted projects and legacy URLs. The Details tab shows the complete shareable address for existing records. Delete project is available from the project table and edit pages; this is a recoverable deletion, not permanent erasure. Use the Deleted projects filter and Restore project to recover it. Bulk gallery uploads are placed first, with a 100-photo bulk limit and 30 MB per image; new selections append to the list, uploads are queued individually, and photos are resized to fit a 2560px square without forced cropping. The original master photographs should be kept separately. Hostinger's effective PHP request limits must allow these sizes.

## Streamlined editor workspace
The dashboard is a compact task launcher with recent projects, counts and links to everyday content. Portfolio details, gallery/cover/captions, and case study story/comparison/results use separate tabs; technical settings are grouped apart. Portfolio tables show a short list of essential columns, with optional columns and a More actions menu for preview, case study and recoverable deletion. Gallery photos are first, and upload limits, ordering, captions and existing data remain unchanged. Unsaved-change prompts protect in-progress editing. No database or public-site schema changes are required by this layout update.

Journal article addresses are now also generated on creation and existing addresses are protected. The CI browser smoke test uses a fresh disposable database and a synthetic editor account; dashboard, portfolio and photo screens are captured at desktop and mobile widths. No real client data or credentials are used.

The compact dashboard displays a release identifier. Admin pages are not cacheable by shared caches. Browser tests verify computed three-column desktop and single-column mobile task layouts, not only the existence of HTML.

## Independent gallery manager (December 5)
Existing gallery entries no longer hydrate a FilePond upload field. The manager loads 24 metadata records at a time, lazy loads cached 360px local thumbnails, and loads external originals only when explicitly requested. Add photos uses a sequential same-origin upload endpoint with browser resizing against the effective PHP request limit, per-file status and retry; each successful file is saved immediately. There is no 100-photo project cap in this manager. Remove, caption, cover and ordering actions save separately and never delete original files. Existing bulk paths are merged into the ordered gallery on the first change, preserving their order and captions. Legacy positional before/after pairs are fixed before reordering. Review imagery uses the normal Save changes button. Unsupported/oversized existing files retain an Original link even when a thumbnail cannot be made. New upload files are validated on the server, and all gallery endpoints require administrator access. Hosting storage/limits still need real-environment verification.

## Photo limits update (December 5, r2)
Removed fixed CMS byte limits from the gallery endpoint, shared Filament photo fields, Markdown image attachments and Livewire temporary upload validation. The gallery has no application-level count cap. The web PHP process reports its effective request limit, and the browser uses sequential uploads and compression (typically about 2 MB or less) to fit that limit. On HTTP 413 the gallery automatically retries with a smaller copy, preserving the same upload ID. The 2560px web-image target, thumbnail decoder resource guards, format checks, authentication, request timeouts and private temporary storage remain deliberate safeguards. Hosting request/body, disk, inode and browser limits still apply. This is not unlimited raw-original storage.
