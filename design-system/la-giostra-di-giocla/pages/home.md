# Override: home (single page)

Regole che prevalgono su MASTER.md, decise dal brand brief (docs/brand-brief.md):

- **Palette**: quella del volantino ufficiale, non la palette generica del Master.
  fucsia #D41F62 (testo fucsia su crema: #B8164F), blu #0B7FB5 solo testo grande (piccolo: #08679A),
  giallo #F9CF1A solo come fondo CTA con testo prugna, prugna #4A2A44 testo/footer, verde #0F5E0F colline e WhatsApp,
  cielo #DDF8FF, crema #FFF8EC. L'azzurro #0EA8E3 solo decorativo (2.72:1).
- **Font**: Fredoka (titoli) + Nunito (testo), self-hosted, al posto di Baloo 2 + Comic Neue (più leggibile).
- **Stile**: claymorphism leggero (raggi 24-36px, bordo 3px tenue, doppia ombra morbida).
- **Motion**: solo CSS (nessun GSAP); animazioni decorative avviate dopo il load, disattivate con prefers-reduced-motion.
- **Pattern**: Hero > Il castello > Pacchetti e prezzi > Gioco libero > Extra > Dove siamo. Barra Chiama/WhatsApp fissa sotto 960px.
