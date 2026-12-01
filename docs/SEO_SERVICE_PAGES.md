# Editorial service SEO pages — December 2026

Six existing service detail routes have been upgraded into substantive, distinctly targeted landing pages. Do not create additional city-name variants just to repeat the same information.

| Path | Search intent |
|---|---|
| /services/interior-design | Custom homes, remodels and second-home interior design |
| /services/interior-styling | Furnished-room refresh, styling and editorial photography |
| /services/luxury-residential-staging | Vacant and occupied luxury listing staging |
| /services/commercial-staging | Commercial property presentation for sale, lease or opening |
| /services/airbnb-staging | Vacation-rental furnishing and short-term rental styling |
| /services/corporate-branding | Brand environments, campaign and event styling |

The source is database/data/services-seed.json (Markdown body, summary, metadata). Laravel renders the CMS-managed body with safe Markdown; the static review generator renders equivalent headings and paragraphs. Reseeding an existing installation updates only the original unverified starter bodies, and fills empty metadata; edited/verified records are preserved. Run `php artisan db:seed` on a backed-up staging database when refreshing starter content. Review the content in Filament before publication.

The broader /design and /home-staging pages remain overview destinations and continue to be held from indexing. The service pages address narrower decision-making searches. Keep canonical URLs stable and avoid indexing competing overview pages until their role is reviewed.

## Release checklist

- Confirm service scope, copy, and image ownership with the studio. Replace illustrative images with approved assets and alt text; no fabricated project photos, rankings, testimonials or results.
- Review each page in Filament and set content_verified only after the review. Leave seo_noindex enabled where desired.
- Keep SITE_LAUNCH_READY=false and SITE_INDEX_NEW_PAGES=false during migration. The static review always emits noindex; no live Webflow/DNS changes are made by this change.
- Following the existing cutover plan and explicit approval, enable production/new-page indexing. The Laravel sitemap includes only published, verified, non-noindex service records when both switches are enabled.
- Confirm the six canonical live routes are 200, metadata and Service structured data are valid, and consultation links and forms work. Submit the production sitemap in Search Console, measure impressions/clicks by landing page, and use actual queries to plan the next batch.

Run `python3 scripts/build_experience_preview.py && python3 scripts/check_public_copy.py && python3 scripts/check_service_seo.py` and `php artisan test`. Existing legacy slugs and migration checks remain unchanged. No search-volume or ranking guarantees are made.

Publication hardening: GitHub Pages now stages the existing awards destination and checks the six service pages' internal links both in the generated preview and against tracked/staged files before publication. The publication workflow also runs for service copy changes. Laravel feature tests cover service rendering, sitemap approval gates and preservation of edited copy.
