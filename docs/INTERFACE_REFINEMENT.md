# Interface refinement — December 2026
The shared Laravel layout and static generator load interface.css and interface.js. Bootstrap Icons v1.13.1 is self-hosted as a WOFF2 font with its MIT license; no SVG or external icon dependency. Existing glyph/text controls remain usable if JavaScript or the icon font is unavailable. Icons are decorative (aria-hidden) and original button labels remain accessible.

- Mobile sticky header with a direct inquiry link and touch-size menu controls, active navigation and scrollable menu.
- Responsive type scale, page spacing, single-column mobile project grid, larger search and filter controls, clear gallery affordance, accessible FAQ disclosure and contact fields.
- Fade-only reveal and open-state transitions; reduced motion supported. Existing photography remains stationary. No zoom, parallax or sliding effects.
- Shared preview/Laravel assets; no SEO URL, production indexing, content-verification or DNS changes.

Run python3 scripts/build_experience_preview.py, python3 scripts/check_interface.py, python3 scripts/check_service_seo.py, node --check public/assets/interface.js, and php artisan test. Automated checks validate generated HTML and font packaging; test at 320, 390, 768 and desktop viewport in browser before launch.

## Follow-up: desktop toggle and contextual interactions
The generic icon-only display class previously overrode the desktop menu's hidden state. The two navigation modes now have explicit, mutually exclusive display rules. Repetitive arrows are stripped or replaced with purpose-specific font icons; redundant card arrows are removed. Portfolio and journal filters have live counts/reset controls, service navigation has selected-section feedback, gallery images support swipe, and long pages offer a compact return-to-top control. The shared publication workflow runs an actual Chromium regression suite against the generated site (desktop/compact breakpoints, filters, FAQ, gallery, overflow) before publishing. External imagery/video is isolated in these tests; visual checks on real devices are still recommended.

## Full-edition publication and cache consistency
A manually maintained publication directory list omitted 17 original routes plus the 404 page. `publish_preview.py` now publishes and byte-verifies every generated file, while protecting application source. `check_release.py` verifies all original URL destinations, a single shared site shell, and the same content-hashed asset order across every page. Critical navigation CSS is inlined, and desktop navigation is enforced at 1200px and above, independent of icon initialization. Generic CMS/editorial, studio, awards, resource and utility pages use the current editorial components. The browser suite also checks every generated route at desktop and mobile widths. Production DNS, index gates and checkout availability remain unchanged.
