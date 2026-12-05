---
name: senior-editorial-design
description: Senior editorial design craft for luxury print-inspired digital magazines, full-bleed open layouts, surface-matched palettes, and unboxed visual hierarchy (distilled from Kinfolk, magCulture, Cereal, Vogue, and Monocle). Use before designing, redesigning, or auditing any frontend section, magazine shelf, archive page, or editorial layout so designs feel open, architectural, and cohesive rather than boxed or templated.
---

# Senior Editorial Design Craft (Print-First Web Architecture)

Codifies editorial layout, surface color, and spatial discipline learned from **Kinfolk**, **magCulture**, **Cereal**, **Vogue**, and **Monocle**.

## 1. Anti-Patterns to Reject Immediately
- **Box-Inside-a-Box Clutter**: Never wrap content in floating rounded boxes (`border-radius: 8px/12px`, thick borders, heavy drop shadows) inside a page container. Content belongs directly on the open canvas.
- **Surface Color Clash**: Never place a dark `#18181b` card/container on top of a light `#ffffff` page, or a bright white box on top of a dark `#1f1f1f` page. Always match the section's native canvas world (`#ffffff`/`#f7f6f3` Light Editorial vs `#1f1f1f`/`#181818` Dark Chronicle).
- **Eyebrow & Tagline Bloat**: Never stack uppercase tracked eyebrows (`ISSUE #02 · ARCHIVE`), decorative pills, or filler instructional subtitles (`"Click any book below to read..."`) above headings or beside covers.
- **Button & Chrome Noise**: Keep buttons and pills out of gallery shelves. Use quiet editorial links (`Open Magazine →`, subtle `PDF`) aligned cleanly under minimal 2-line captions.

## 2. Core Layout Principles
1. **Open, Wide & Breathing**:
   - Use full-bleed viewport bands (`100%` width) and generous wide containers (`1320px–1440px`), separated by whitespace or crisp `1px` architectural hairline rules (`0px` container radius)—never rounded box wrappers.
   - Leave 35–45% clean canvas breathing room around print covers so photography and covers carry 100% of the visual focus.
2. **Surface-Matched Shelf Architecture**:
   - **Light Canvas (`#ffffff` / `#f7f6f3`)**: Books sit directly on the crisp white/warm-paper wall atop whisper-subtle architectural stone/ivory horizontal shelf ledges (`#efede8` → `#ddd9d0`, soft neutral drop shadow `rgba(0,0,0,0.08)`). Text uses crisp ink black (`#111111`) and editorial grey (`#595959`).
   - **Dark Canvas (`#1f1f1f` / `#181818`)**: Full-bleed dark matte bands with matte charcoal shelf ledges (`#2d2d33` → `#121216`) that blend effortlessly into the page without box borders or rounded corners.
3. **Physical Print Objects Over Flat Cards**:
   - Display actual magazine covers at sharp, honest print proportions (`3:4` portrait, sharp corners `0–3px`, subtle spine crease & page thickness, soft neutral wall shadow).
   - Hover lifts gently (`translateY(-8px)`) and rotates smoothly toward the viewer (`rotateY(-10deg) → rotateY(0deg)`).
4. **Restrained Editorial Typography**:
   - High-contrast Display Serif (`Bodoni Moda` / `Playfair`) for open section titles (`Explore Our Collection`) paired with clean sans metadata (`1–2` quiet lines max: title + issue/date).
   - Sentence case, zero gratuitous uppercase pills, zero multi-line explanatory decks.

## 3. Pre-Ship Visual Redline Checklist
- [ ] Does any section sit inside an unnecessary dark or rounded box on top of the page background?
- [ ] Do section surfaces and horizontal shelf ledges match the page's light or dark canvas natively?
- [ ] Are headings open and clean with zero eyebrows and zero redundant instructional taglines?
- [ ] Are captions under each book strictly concise (title, issue/date, quiet `Open Magazine` / `PDF` actions)?
- [ ] On mobile (`390px`), do shelves scroll smoothly horizontally with zero page-level horizontal overflow?
