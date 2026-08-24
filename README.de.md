# ACF Flexible Interior Theme

[English](README.md) | Deutsch

## Überblick

ACF Flexible Interior Theme ist ein bereinigter WordPress-Theme-Portfolio-Case mit Fokus auf wiederverwendbare ACF-Flexible-Content-Sektionen, redaktionsfreundliche Pflege, responsives Frontend und performantes Laden von Assets.

Dieses Repository ist eine bereinigte Portfolio-Version. Kundenspezifische Daten, Zugangsdaten, produktive Endpunkte und proprietäre Inhalte wurden entfernt oder durch Demo-Werte ersetzt.

## Meine Rolle

Ich habe die Theme-Architektur, das ACF-Rendering-System, wiederverwendbare Template Parts, responsives Frontend-Verhalten, AJAX/Formularlogik sowie Animations- und Performance-Entscheidungen umgesetzt.

## Hauptfunktionen

- Seitenaufbau über ACF Flexible Content.
- Wiederverwendbare PHP-Sektionstemplates und Helper.
- Globale Einstellungen und gemeinsame UI-Muster.
- Responsives Frontend mit bedingtem Laden von Assets.
- GSAP/Lenis-Interaktionsschicht als Code erhalten, produktive Frame-Assets für das öffentliche Demo reduziert.
- AJAX/Formulare und Modal-Komponenten.

## Technologie-Stack

WordPress, PHP, ACF, JavaScript, AJAX, GSAP, Lenis, GLightbox, CSS, responsive Frontend-Umsetzung.

## Was dieses Repository zeigt

- Architektur eines individuellen WordPress-Themes statt einer statischen Website.
- ACF-gesteuerter Seitenbau mit wiederverwendbarer Render-Logik.
- Figma-to-WordPress-orientierte Umsetzung mit responsiven Sektionen.
- Performance-Entscheidungen wie conditional enqueueing und reduzierte öffentliche Medienlast.

## Architektur / Implementation

- `functions.php` registriert Theme-Setup und bedingte Assets.
- `inc/` enthält Helper, Post Types, Formulare, ACF-Utilities und Renderer.
- `template-parts/` enthält wiederverwendbare Sektionen und Content-Templates.
- `acf/` enthält bereinigte ACF-JSON-Feldgruppen.
- `assets/` enthält CSS/JS und minimale Demo-Medien.
- `ARCHITECTURE.md` dokumentiert die technische Struktur.

## Setup

1. Theme nach `wp-content/themes/acf-flexible-interior-theme` kopieren.
2. ACF Pro lokal installieren und aktivieren.
3. Theme aktivieren.
4. ACF JSON aus `acf/` synchronisieren.
5. Für Screenshots synthetische Demo-Seiten und Medien anlegen.

## Screenshots

Nicht enthalten. Produktive Medien und kundenspezifische Visuals wurden entfernt oder reduziert.

## Hinweise

Das Repository bewahrt Architektur und Frontend-Umsetzung, entfernt aber private CRM-Integration, produktive Endpunkte und schwere Mediensequenzen.
