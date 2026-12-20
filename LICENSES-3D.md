# 3D figure assets

## Human Base Meshes

- **Source:** Blender Studio, "Human Base Meshes" bundle v1.4.1
- **URL:** https://www.blender.org/download/demo-files/ (asset bundles → Human Base Meshes v1.4.1)
- **Licence:** CC0 1.0 Universal (public domain dedication)
- **Used for:** `public/models/volt-athlete-male.glb` and `public/models/volt-athlete-female.glb`

The bundled base meshes (`realistic_body_male`, `realistic_body_emale`) were
exported to glTF with a subdivision-free cage, a skin material, and the Volt kit
(tee and shorts, or crop tank and leggings, plus shoes) generated from the same
surface as a separate shell so it follows the body exactly. No other asset from
the bundle is shipped.

CC0 imposes no attribution requirement; this note exists so the provenance of
every binary in the repo is recorded. Nothing is fetched at runtime: both files
are served from the app's own `public/models` directory.

## Removed

The previous `public/models/volt-male.glb` (Ready Player Me avatar with headwear)
and `public/models/volt-female.glb` (third-party Mixamo-derived character) were
removed because they did not match the product's look and could not be licensed
for redistribution with confidence.
