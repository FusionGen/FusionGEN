# Databases, realms, and emulators

## Database ownership

The CMS database stores FusionGEN-owned state. Auth, characters, and world
databases belong to the selected emulator and may use different hosts,
credentials, schemas, table names, and columns.

Never assume the world and characters databases share a server. Never derive the
selected emulator from a global constant: the realm record selects it.

## Query rules

- Use CI4 Query Builder or bound query parameters.
- Validate identifiers before selecting a realm or record.
- General record readers should select all available record fields and map only
  keys that actually exist.
- Targeted aggregate and performance queries may select explicit columns, but
  every referenced table and column must come from the emulator definition.
- Do not probe a column by causing a production SQL error on every request.
- Set short connection timeouts for optional or offline realm data.
- Return an unavailable result without taking down unrelated page content.
