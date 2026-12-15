# Taste

## Product & Architecture

- Keep the current local authentication (registration, login, password reset) in place; campus Microsoft SSO is only a future/optional addition, so don't remove working local auth flows to prepare for it. Confidence: 0.85
- Prefers treating unconfirmed future integrations as optional layers ("siapkan sebagai opsi tambahan") rather than rewriting or deleting existing functionality ahead of time. Confidence: 0.8

## Design & UI

- Expects the UI's brand/accent color to be derived from the actual logo asset (not an invented tint) and to stay "nyaman dipandang" — readable, comfortable contrast rather than a harsh shade. Confidence: 0.7
- Wants a modern glassmorphism/"liquid glass" visual direction (translucent, blurred surfaces) and typography chosen so it fits the brand concept, rather than default system fonts. Confidence: 0.55
