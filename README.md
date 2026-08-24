# ACF Flexible Interior Theme

English | [Deutsch](README.de.md)

## Overview

ACF Flexible Interior Theme is a sanitized custom WordPress theme portfolio case focused on reusable ACF Flexible Content sections, editor-friendly content management, responsive frontend implementation, and performance-aware asset loading.

This repository is a sanitized portfolio version. Client-specific data, credentials, production endpoints and proprietary content have been removed or replaced with demo values.

## My Role

I implemented the theme architecture, ACF section rendering system, reusable template parts, responsive frontend behavior, AJAX/form handling, and animation/performance decisions for a commercial WordPress build.

## Key Features

- ACF Flexible Content driven page architecture.
- Reusable PHP section templates and helper functions.
- Global settings and shared UI patterns.
- Responsive frontend with conditional assets.
- GSAP/Lenis interaction layer preserved as code, with production frame assets reduced for public demo use.
- AJAX/forms and modal UI patterns.

## Tech Stack

WordPress, PHP, ACF, JavaScript, AJAX, GSAP, Lenis, GLightbox, CSS, responsive frontend implementation.

## What This Repository Demonstrates

- Custom WordPress theme architecture rather than a static visual template.
- ACF-driven page building with reusable render logic.
- Figma-to-WordPress style implementation with responsive section systems.
- Frontend performance decisions such as conditional enqueueing and reduced public media payload.

## Architecture / Implementation

- `functions.php` registers theme setup and conditional assets.
- `inc/` contains helpers, post types, forms, ACF utilities, and section renderers.
- `template-parts/` contains reusable section and content templates.
- `acf/` contains sanitized ACF JSON field groups.
- `assets/` contains frontend CSS/JS and minimal demo media.
- `ARCHITECTURE.md` documents the original technical structure.

## Setup

1. Copy the theme into `wp-content/themes/acf-flexible-interior-theme`.
2. Install and activate ACF Pro in the local WordPress environment.
3. Activate the theme.
4. Import/sync ACF JSON from the `acf/` directory.
5. Add synthetic demo pages and media before taking screenshots.

## Screenshots

Not included. Production media and client-specific visuals were removed or reduced. Use a demo WordPress install with synthetic content for screenshots.

## Notes

The repository intentionally keeps the theme architecture and frontend implementation while removing private CRM integration code, production endpoints, and heavy media sequences.
