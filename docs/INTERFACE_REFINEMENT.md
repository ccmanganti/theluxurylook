# Interface refinement — December 2026
The shared Laravel layout and static generator load interface.css and interface.js. Bootstrap Icons v1.13.1 is self-hosted as a WOFF2 font with its MIT license; no SVG or external icon dependency. Existing glyph/text controls remain usable if JavaScript or the icon font is unavailable. Icons are decorative (aria-hidden) and original button labels remain accessible.

- Mobile sticky header with a direct inquiry link and touch-size menu controls, active navigation and scrollable menu.
- Responsive type scale, page spacing, single-column mobile project grid, larger search and filter controls, clear gallery affordance, accessible FAQ disclosure and contact fields.
- Fade-only reveal and open-state transitions; reduced motion supported. Existing photography remains stationary. No zoom, parallax or sliding effects.
- Shared preview/Laravel assets; no SEO URL, production indexing, content-verification or DNS changes.

Run python3 scripts/build_experience_preview.py, python3 scripts/check_interface.py, python3 scripts/check_service_seo.py, node --check public/assets/interface.js, and php artisan test. Automated checks validate generated HTML and font packaging; test at 320, 390, 768 and desktop viewport in browser before launch.
